<?php

declare(strict_types=1);

namespace App\DTO;

use Google\Service\YouTube\Video;
use Illuminate\Support\Carbon;

/**
 * Statistics + content details pulled back for a published video.
 */
final readonly class YoutubeAnalyticsData
{
    public function __construct(
        public string $videoId,
        public int $views,
        public int $likes,
        public int $comments,
        public int $favorites,
        public ?int $duration,
        public ?Carbon $publishedAt,
    ) {}

    public static function fromVideo(Video $video): self
    {
        // All three parts are requested explicitly on the list call, so they're
        // present on the returned resource.
        $stats = $video->getStatistics();
        $content = $video->getContentDetails();
        $snippet = $video->getSnippet();

        $duration = $content->getDuration();
        $publishedAt = $snippet->getPublishedAt();

        return new self(
            videoId: (string) $video->getId(),
            views: (int) $stats->getViewCount(),
            likes: (int) $stats->getLikeCount(),
            comments: (int) $stats->getCommentCount(),
            favorites: (int) $stats->getFavoriteCount(),
            duration: filled($duration) ? self::parseIso8601Duration((string) $duration) : null,
            publishedAt: filled($publishedAt) ? Carbon::parse((string) $publishedAt) : null,
        );
    }

    /**
     * Convert an ISO-8601 duration (e.g. "PT1M30S") to whole seconds.
     */
    private static function parseIso8601Duration(string $duration): ?int
    {
        try {
            $interval = new \DateInterval($duration);
        } catch (\Throwable) {
            return null;
        }

        return ($interval->d * 86400)
            + ($interval->h * 3600)
            + ($interval->i * 60)
            + $interval->s;
    }
}
