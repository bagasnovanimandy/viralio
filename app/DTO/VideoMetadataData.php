<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * Normalized subset of the yt-dlp JSON metadata dump.
 */
final readonly class VideoMetadataData
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $youtubeId,
        public ?string $title,
        public ?string $description,
        public ?string $channel,
        public ?int $duration,
        public ?string $thumbnailUrl,
        public array $raw = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromYtDlp(array $data): self
    {
        return new self(
            youtubeId: (string) ($data['id'] ?? ''),
            title: isset($data['title']) ? (string) $data['title'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            channel: isset($data['channel']) ? (string) $data['channel'] : (isset($data['uploader']) ? (string) $data['uploader'] : null),
            duration: isset($data['duration']) ? (int) $data['duration'] : null,
            thumbnailUrl: isset($data['thumbnail']) ? (string) $data['thumbnail'] : null,
            raw: $data,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'youtube_id' => $this->youtubeId,
            'title' => $this->title,
            'description' => $this->description,
            'channel' => $this->channel,
            'duration' => $this->duration,
            'thumbnail_url' => $this->thumbnailUrl,
        ];
    }
}
