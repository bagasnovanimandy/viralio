<?php

declare(strict_types=1);

namespace App\Services\Gemini;

use Illuminate\Http\Client\Factory as HttpFactory;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Checks whether a raw Gemini API key is accepted by Google, used to validate
 * keys as they are created/edited before they are stored.
 *
 * A lightweight GET on the models endpoint is enough: Google returns 200 for a
 * valid key and a 4xx (400/403) for a missing/invalid/expired one.
 */
final class GeminiKeyVerifier
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @return bool True when the key is accepted (or cannot be definitively
     *              rejected due to a transient/network error); false only when
     *              Google explicitly rejects the key.
     */
    public function verify(string $apiKey): bool
    {
        if (trim($apiKey) === '') {
            return false;
        }

        $url = rtrim((string) config('viralio.gemini.base_url'), '/').'/models';

        try {
            $response = $this->http
                ->timeout(15)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->get($url);
        } catch (Throwable $e) {
            // Network/timeout: we cannot prove the key is bad, so don't block.
            $this->logger->warning('Gemini key verification could not reach Google.', [
                'error' => $e->getMessage(),
            ]);

            return true;
        }

        // Only a definitive client error (bad/expired key, no access) rejects it.
        return ! $response->clientError();
    }
}
