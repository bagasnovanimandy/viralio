<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Contracts\GeminiClientContract;
use App\Exceptions\GeminiException;
use App\Models\GeneratedClip;
use App\Services\Gemini\Prompts;

/**
 * Generates a YouTube Shorts description for a clip using Gemini. Reuses the
 * shared Gemini transport (and its API key / model), so no extra configuration
 * is needed. Called synchronously from the upload modal.
 */
final class YoutubeDescriptionGenerator
{
    private const MAX_LENGTH = 5000;

    public function __construct(private readonly GeminiClientContract $client) {}

    public function generate(GeneratedClip $clip): string
    {
        $response = $this->client->generateJson(
            Prompts::youtubeDescription($this->buildContext($clip)),
        );

        $description = $response['description'] ?? null;

        if (! is_string($description) || trim($description) === '') {
            throw GeminiException::because('Gemini did not return a description.', ['response' => $response]);
        }

        return mb_substr(trim($description), 0, self::MAX_LENGTH);
    }

    /**
     * Assemble the source material the model writes from: the clip's own metadata
     * plus the words actually spoken within its time window.
     */
    private function buildContext(GeneratedClip $clip): string
    {
        $clip->loadMissing(['highlight', 'video.transcript']);

        $highlight = $clip->highlight;
        $video = $clip->video;

        $lines = array_filter([
            'Clip title: '.$clip->title,
            $highlight?->hook_summary !== null ? 'Hook: '.$highlight->hook_summary : null,
            $highlight?->reason !== null ? 'Why it stands out: '.$highlight->reason : null,
            $highlight?->category !== null ? 'Category: '.$highlight->category : null,
            $video?->title !== null ? 'Source video: '.$video->title : null,
            $video?->channel !== null ? 'Channel: '.$video->channel : null,
        ]);

        $transcript = $this->transcriptWindow($clip);

        if ($transcript !== null) {
            $lines[] = "Transcript of the clip:\n".$transcript;
        }

        return implode("\n", $lines);
    }

    /**
     * The transcript text overlapping the highlight's [start, end] window, so the
     * description reflects what is actually said in the clip.
     */
    private function transcriptWindow(GeneratedClip $clip): ?string
    {
        $highlight = $clip->highlight;
        $segments = $clip->video?->transcript?->segments;

        if ($highlight === null || ! is_array($segments) || $segments === []) {
            return null;
        }

        $start = $highlight->start_seconds;
        $end = $highlight->end_seconds;

        $text = collect($segments)
            ->filter(fn (array $s): bool => $s['end'] >= $start && $s['start'] <= $end)
            ->map(fn (array $s): string => trim($s['text']))
            ->filter()
            ->implode(' ');

        return $text !== '' ? $text : null;
    }
}
