<?php

declare(strict_types=1);

namespace App\DTO;

use App\Models\YoutubeUpload;

/**
 * The metadata an operator supplies when publishing a clip to YouTube.
 */
final readonly class YoutubeUploadRequestData
{
    /**
     * @param  list<string>  $tags
     */
    public function __construct(
        public string $title,
        public ?string $description,
        public array $tags,
        public string $category,
        public string $privacy,
    ) {}

    /**
     * @param  array<string, mixed>  $data  Filament form state.
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $tags */
        $tags = array_values(array_filter((array) ($data['tags'] ?? [])));

        return new self(
            title: (string) ($data['title'] ?? ''),
            description: isset($data['description']) ? (string) $data['description'] : null,
            tags: $tags,
            category: (string) ($data['category'] ?? config('youtube.defaults.category')),
            privacy: (string) ($data['privacy'] ?? config('youtube.defaults.privacy')),
        );
    }

    /**
     * Rebuild the request from a persisted draft (used by the queued job / retries).
     */
    public static function fromUpload(YoutubeUpload $upload): self
    {
        return new self(
            title: $upload->title,
            description: $upload->description,
            tags: array_values($upload->tags ?? []),
            category: (string) ($upload->category ?? config('youtube.defaults.category')),
            privacy: $upload->privacy_status,
        );
    }
}
