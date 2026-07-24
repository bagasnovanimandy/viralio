<?php

declare(strict_types=1);

namespace App\DTO;

final readonly class TranscriptSegmentData
{
    public function __construct(
        public float $start,
        public float $end,
        public string $text,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            start: (float) ($data['start'] ?? 0),
            end: (float) ($data['end'] ?? 0),
            text: trim((string) ($data['text'] ?? '')),
        );
    }

    /**
     * @return array{start: float, end: float, text: string}
     */
    public function toArray(): array
    {
        return [
            'start' => $this->start,
            'end' => $this->end,
            'text' => $this->text,
        ];
    }
}
