<?php

declare(strict_types=1);

namespace App\DTO;

use Google\Service\YouTube\Channel;
use Google\Service\YouTube\ThumbnailDetails;

/**
 * The subset of a YouTube channel resource we persist on connect.
 */
final readonly class YoutubeChannelData
{
    public function __construct(
        public string $channelId,
        public string $title,
        public ?string $thumbnail,
    ) {}

    public static function fromChannel(Channel $channel): self
    {
        // The `snippet` part is always present because we request it explicitly.
        $snippet = $channel->getSnippet();
        $title = (string) $snippet->getTitle();

        return new self(
            channelId: (string) $channel->getId(),
            title: $title !== '' ? $title : 'YouTube Channel',
            thumbnail: self::pickThumbnail($snippet->getThumbnails()),
        );
    }

    private static function pickThumbnail(ThumbnailDetails $thumbnails): ?string
    {
        $url = $thumbnails->getMedium()->getUrl() ?: $thumbnails->getDefault()->getUrl();

        return filled($url) ? (string) $url : null;
    }
}
