<?php

declare(strict_types=1);

namespace App\Services\Gemini;

use App\Contracts\GeminiClientContract;
use App\Contracts\HighlightAnalyzer;
use App\DTO\HighlightData;
use App\DTO\TranscriptData;
use App\Exceptions\GeminiException;

/**
 * High-level Gemini use cases. Turns a transcript into validated, scored
 * highlight DTOs. Prompt text lives in {@see Prompts}; transport in {@see GeminiClient}.
 */
final class GeminiService implements HighlightAnalyzer
{
    public function __construct(private readonly GeminiClientContract $client) {}

    /**
     * @return list<HighlightData>
     */
    public function analyze(TranscriptData $transcript, int $maxClips): array
    {
        $min = (int) config('viralio.clips.min_duration');
        $max = (int) config('viralio.clips.max_duration');
        $target = (int) config('viralio.clips.target_duration', 30);

        $response = $this->client->generateJson(
            Prompts::highlightUser($transcript->toTimestampedText(), $maxClips, $min, $max, $target),
        );

        $clips = $response['clips'] ?? null;

        if (! is_array($clips) || $clips === []) {
            throw GeminiException::because('Gemini did not return any clips.', ['response' => $response]);
        }

        $highlights = [];

        foreach ($clips as $clip) {
            if (! is_array($clip)) {
                continue;
            }

            $highlight = HighlightData::fromGemini($clip);

            // Drop degenerate ranges the model may hallucinate.
            if ($highlight->durationSeconds() <= 0) {
                continue;
            }

            $highlights[] = $highlight;
        }

        if ($highlights === []) {
            throw GeminiException::because('Gemini clips failed validation (no usable time ranges).', ['response' => $response]);
        }

        // Best first, then drop near-duplicates, then cap.
        usort($highlights, fn (HighlightData $a, HighlightData $b): int => $b->score <=> $a->score);

        return array_slice($this->removeOverlaps($highlights), 0, $maxClips);
    }

    /**
     * Keep clips (already sorted best-first) that don't overlap an accepted clip
     * by more than 20% — enforcing the "no duplicates" rule regardless of the model.
     *
     * @param  list<HighlightData>  $highlights
     * @return list<HighlightData>
     */
    private function removeOverlaps(array $highlights): array
    {
        $accepted = [];

        foreach ($highlights as $highlight) {
            foreach ($accepted as $existing) {
                if ($this->overlapRatio($highlight, $existing) > 0.20) {
                    continue 2;
                }
            }

            $accepted[] = $highlight;
        }

        return $accepted;
    }

    private function overlapRatio(HighlightData $a, HighlightData $b): float
    {
        $overlap = min($a->endSeconds, $b->endSeconds) - max($a->startSeconds, $b->startSeconds);

        if ($overlap <= 0) {
            return 0.0;
        }

        $shorter = max(1, min($a->durationSeconds(), $b->durationSeconds()));

        return $overlap / $shorter;
    }
}
