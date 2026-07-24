<?php

declare(strict_types=1);

namespace App\Services\Gemini;

use App\Contracts\GeminiClientContract;
use App\Exceptions\GeminiException;
use App\Models\ApiKey;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Http\Client\Factory as HttpFactory;

/**
 * Low-level Gemini transport: builds requests, calls generateContent, and
 * decodes the JSON body Gemini returns. Knows nothing about highlights.
 */
final class GeminiClient implements GeminiClientContract
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly SettingsRepositoryInterface $settings,
    ) {}

    /**
     * Send a text-only prompt and return the decoded JSON payload.
     *
     * @return array<string, mixed>
     */
    public function generateJson(string $prompt): array
    {
        return $this->request([
            'contents' => [[
                'role' => 'user',
                'parts' => [['text' => $prompt]],
            ]],
        ]);
    }

    /**
     * Send an instruction plus a reference to a file already uploaded via the
     * Files API. Suitable for large media (long audio/video) that cannot be
     * inlined within the ~20 MB request limit.
     *
     * @return array<string, mixed>
     */
    public function generateJsonFromFile(string $instruction, string $fileUri, string $mimeType): array
    {
        return $this->request([
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['text' => $instruction],
                    ['file_data' => ['mime_type' => $mimeType, 'file_uri' => $fileUri]],
                ],
            ]],
        ], (int) config('viralio.gemini.file_timeout', 600));
    }

    /**
     * Upload media via the resumable Files API and return the ACTIVE file URI.
     */
    public function uploadFile(string $contents, string $mimeType, string $displayName): string
    {
        $apiKey = $this->requireApiKey();
        $size = strlen($contents);
        [$filesEndpoint, $filesBase] = $this->filesEndpoints();

        // 1) Start a resumable upload session.
        $start = $this->http
            ->timeout(60)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'X-Goog-Upload-Protocol' => 'resumable',
                'X-Goog-Upload-Command' => 'start',
                'X-Goog-Upload-Header-Content-Length' => (string) $size,
                'X-Goog-Upload-Header-Content-Type' => $mimeType,
            ])
            ->post($filesEndpoint, ['file' => ['display_name' => $displayName]]);

        $uploadUrl = $start->header('X-Goog-Upload-URL');

        if ($start->failed() || $uploadUrl === '') {
            throw GeminiException::because('Failed to start Gemini file upload.', [
                'status' => $start->status(),
                'body' => str($start->body())->limit(500)->toString(),
            ]);
        }

        // 2) Upload the bytes and finalize in one shot.
        $upload = $this->http
            ->timeout((int) config('viralio.gemini.upload_timeout', 900))
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Length' => (string) $size,
                'X-Goog-Upload-Offset' => '0',
                'X-Goog-Upload-Command' => 'upload, finalize',
            ])
            ->withBody($contents, $mimeType)
            ->post($uploadUrl);

        if ($upload->failed()) {
            throw GeminiException::because('Failed to upload audio to Gemini.', [
                'status' => $upload->status(),
                'body' => str($upload->body())->limit(500)->toString(),
            ]);
        }

        $name = (string) $upload->json('file.name');
        $uri = (string) $upload->json('file.uri');
        $state = (string) $upload->json('file.state');

        if ($uri === '' || $name === '') {
            throw GeminiException::because('Gemini upload returned no file reference.', ['body' => $upload->json()]);
        }

        // 3) Wait until Google finishes processing the media.
        $this->awaitActiveFile($apiKey, $filesBase, $name, $state);

        return $uri;
    }

    /**
     * Poll the file until it becomes ACTIVE (media needs server-side processing).
     */
    private function awaitActiveFile(string $apiKey, string $filesBase, string $name, string $state): void
    {
        $deadline = microtime(true) + (int) config('viralio.gemini.upload_timeout', 900);

        while ($state === 'PROCESSING') {
            if (microtime(true) > $deadline) {
                throw GeminiException::because('Timed out waiting for Gemini to process the uploaded audio.', ['file' => $name]);
            }

            usleep(3_000_000);

            $status = $this->http
                ->timeout(30)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->get("{$filesBase}/{$name}");

            $state = (string) $status->json('state');
        }

        if ($state !== 'ACTIVE') {
            throw GeminiException::because('Gemini could not process the uploaded audio.', ['file' => $name, 'state' => $state]);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function request(array $payload, ?int $timeout = null): array
    {
        $apiKey = $this->requireApiKey();

        $payload['generationConfig'] = [
            'responseMimeType' => 'application/json',
            'maxOutputTokens' => (int) config('viralio.gemini.max_output_tokens', 65536),
        ];

        $url = sprintf(
            '%s/models/%s:generateContent',
            rtrim((string) config('viralio.gemini.base_url'), '/'),
            $this->model(),
        );

        $response = $this->http
            ->timeout($timeout ?? (int) config('viralio.gemini.timeout', 120))
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->acceptJson()
            ->post($url, $payload);

        if ($response->failed()) {
            throw GeminiException::because('Gemini API request failed.', [
                'status' => $response->status(),
                'body' => str($response->body())->limit(1000)->toString(),
            ]);
        }

        $body = $response->json();

        // Token accounting for cost estimation. Thinking tokens are billed as
        // output, so fold them into the completion count.
        $inputTokens = (int) data_get($body, 'usageMetadata.promptTokenCount', 0);
        $outputTokens = (int) data_get($body, 'usageMetadata.candidatesTokenCount', 0)
            + (int) data_get($body, 'usageMetadata.thoughtsTokenCount', 0);

        $this->recordUsage($inputTokens, $outputTokens);

        return $this->extractJson($body);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractJson(mixed $body): array
    {
        $finishReason = (string) data_get($body, 'candidates.0.finishReason');
        $text = data_get($body, 'candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            $blockReason = data_get($body, 'promptFeedback.blockReason');

            if ($blockReason !== null) {
                throw GeminiException::because('Gemini blocked the request.', ['block_reason' => $blockReason]);
            }

            throw GeminiException::because('Gemini returned an empty response.', ['finish_reason' => $finishReason]);
        }

        // Strip a possible ```json fence just in case.
        $text = trim(preg_replace('/^```(?:json)?|```$/m', '', $text) ?? $text);

        /** @var array<string, mixed>|null $decoded */
        $decoded = json_decode($text, true);

        if (! is_array($decoded)) {
            if ($finishReason === 'MAX_TOKENS') {
                throw GeminiException::because(
                    'Gemini response was truncated at the output-token limit. Lower TRANSCRIPTION_CHUNK_SECONDS or raise GEMINI_MAX_OUTPUT_TOKENS.',
                    ['finish_reason' => $finishReason, 'raw_tail' => str($text)->substr(-300)->toString()],
                );
            }

            throw GeminiException::because('Gemini returned invalid JSON.', [
                'finish_reason' => $finishReason,
                'raw' => str($text)->limit(1000)->toString(),
            ]);
        }

        return $decoded;
    }

    private function activeKeyRecord(): ?ApiKey
    {
        // Only consider rows that actually hold a key value (skip blank rows).
        return ApiKey::query()
            ->where('provider', 'gemini')
            ->where('is_active', true)
            ->whereNotNull('key')
            ->latest('id')
            ->first();
    }

    private function apiKey(): ?string
    {
        $key = $this->activeKeyRecord()?->key;

        if (is_string($key) && $key !== '') {
            return $key;
        }

        $config = config('viralio.gemini.api_key');

        return is_string($config) && $config !== '' ? $config : null;
    }

    private function requireApiKey(): string
    {
        $apiKey = $this->apiKey();

        if ($apiKey === null || $apiKey === '') {
            throw GeminiException::because('No Gemini API key configured. Set GOOGLE_API_KEY or add one in Settings.');
        }

        return $apiKey;
    }

    /**
     * Build the Files API endpoints from the configured base URL:
     *  - upload endpoint:  {root}/upload/{version}/files
     *  - files base (GET): {root}/{version}
     *
     * @return array{0: string, 1: string}
     */
    private function filesEndpoints(): array
    {
        $base = rtrim((string) config('viralio.gemini.base_url'), '/');
        $parts = parse_url($base);

        $root = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? 'generativelanguage.googleapis.com');
        $version = trim($parts['path'] ?? '/v1beta', '/');

        return ["{$root}/upload/{$version}/files", "{$root}/{$version}"];
    }

    private function model(): string
    {
        return (string) $this->settings->get('gemini.model', config('viralio.gemini.model'));
    }

    private function recordUsage(int $inputTokens = 0, int $outputTokens = 0): void
    {
        $record = $this->activeKeyRecord();

        if ($record === null) {
            return;
        }

        $record->forceFill(['last_used_at' => now()])->save();
        $record->increment('usage_count');

        if ($inputTokens > 0) {
            $record->increment('prompt_tokens', $inputTokens);
        }

        if ($outputTokens > 0) {
            $record->increment('completion_tokens', $outputTokens);
        }
    }
}
