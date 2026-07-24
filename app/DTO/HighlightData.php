<?php

declare(strict_types=1);

namespace App\DTO;

use App\Support\Time;

/**
 * A single highlight returned by the AI highlight engine.
 */
final readonly class HighlightData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $title,
        public string $reason,
        public string $startTime,
        public string $endTime,
        public int $startSeconds,
        public int $endSeconds,
        public int $score,
        public int $hook,
        public int $emotion,
        public int $curiosity,
        public int $education,
        public int $entertainment,
        public int $shareability,
        public string $category = '',
        public int $confidence = 0,
        public string $hookSummary = '',
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromGemini(array $data): self
    {
        $start = (string) ($data['start'] ?? '00:00:00');
        $end = (string) ($data['end'] ?? '00:00:00');
        $scores = is_array($data['scores'] ?? null) ? $data['scores'] : $data;

        return new self(
            title: trim((string) ($data['title'] ?? 'Untitled Clip')),
            reason: trim((string) ($data['reason'] ?? '')),
            startTime: $start,
            endTime: $end,
            startSeconds: Time::toSeconds($start),
            endSeconds: Time::toSeconds($end),
            score: (int) ($data['score'] ?? 0),
            hook: (int) ($scores['hook'] ?? 0),
            emotion: (int) ($scores['emotion'] ?? 0),
            curiosity: (int) ($scores['curiosity'] ?? 0),
            education: (int) ($scores['education'] ?? 0),
            entertainment: (int) ($scores['entertainment'] ?? 0),
            shareability: (int) ($scores['shareability'] ?? 0),
            category: trim((string) ($data['category'] ?? '')),
            confidence: (int) ($data['confidence'] ?? 0),
            hookSummary: trim((string) ($data['hook_summary'] ?? '')),
            raw: $data,
        );
    }

    /**
     * Return a copy with adjusted boundaries (e.g. snapped to speech segments).
     */
    public function withTimes(int $startSeconds, int $endSeconds): self
    {
        return new self(
            title: $this->title,
            reason: $this->reason,
            startTime: Time::toTimestamp($startSeconds),
            endTime: Time::toTimestamp($endSeconds),
            startSeconds: $startSeconds,
            endSeconds: $endSeconds,
            score: $this->score,
            hook: $this->hook,
            emotion: $this->emotion,
            curiosity: $this->curiosity,
            education: $this->education,
            entertainment: $this->entertainment,
            shareability: $this->shareability,
            category: $this->category,
            confidence: $this->confidence,
            hookSummary: $this->hookSummary,
            raw: $this->raw,
        );
    }

    public function durationSeconds(): int
    {
        return max(0, $this->endSeconds - $this->startSeconds);
    }

    /**
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'title' => $this->title,
            'reason' => $this->reason,
            'start_time' => $this->startTime,
            'end_time' => $this->endTime,
            'start_seconds' => $this->startSeconds,
            'end_seconds' => $this->endSeconds,
            'score' => $this->score,
            'hook' => $this->hook,
            'emotion' => $this->emotion,
            'curiosity' => $this->curiosity,
            'education' => $this->education,
            'entertainment' => $this->entertainment,
            'shareability' => $this->shareability,
            'category' => $this->category,
            'confidence' => $this->confidence,
            'hook_summary' => $this->hookSummary,
            'raw' => $this->raw,
        ];
    }
}
