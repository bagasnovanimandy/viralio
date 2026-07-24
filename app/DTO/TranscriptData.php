<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enums\TranscriptionProvider;

final readonly class TranscriptData
{
    /**
     * @param  list<TranscriptSegmentData>  $segments
     */
    public function __construct(
        public string $text,
        public array $segments,
        public ?string $language,
        public TranscriptionProvider $provider,
    ) {}

    /**
     * Render the transcript as timestamped lines, ideal for feeding to an LLM.
     */
    public function toTimestampedText(): string
    {
        if ($this->segments === []) {
            return $this->text;
        }

        return collect($this->segments)
            ->map(fn (TranscriptSegmentData $s): string => sprintf(
                '[%s - %s] %s',
                self::formatTimestamp($s->start),
                self::formatTimestamp($s->end),
                $s->text,
            ))
            ->implode("\n");
    }

    /**
     * @return list<array{start: float, end: float, text: string}>
     */
    public function segmentsToArray(): array
    {
        return array_map(fn (TranscriptSegmentData $s): array => $s->toArray(), $this->segments);
    }

    public static function formatTimestamp(float $seconds): string
    {
        $seconds = max(0, (int) round($seconds));

        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }
}
