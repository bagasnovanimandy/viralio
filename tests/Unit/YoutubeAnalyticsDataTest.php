<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTO\YoutubeAnalyticsData;
use Google\Service\YouTube\Video;
use Google\Service\YouTube\VideoContentDetails;
use Google\Service\YouTube\VideoSnippet;
use Google\Service\YouTube\VideoStatistics;
use PHPUnit\Framework\TestCase;

class YoutubeAnalyticsDataTest extends TestCase
{
    public function test_it_maps_a_google_video_to_analytics_data(): void
    {
        $stats = new VideoStatistics;
        $stats->setViewCount('1500');
        $stats->setLikeCount('42');
        $stats->setCommentCount('7');
        $stats->setFavoriteCount('0');

        $content = new VideoContentDetails;
        $content->setDuration('PT1M30S');

        $snippet = new VideoSnippet;
        $snippet->setPublishedAt('2026-01-15T10:00:00Z');

        $video = new Video;
        $video->setId('abc123');
        $video->setStatistics($stats);
        $video->setContentDetails($content);
        $video->setSnippet($snippet);

        $data = YoutubeAnalyticsData::fromVideo($video);

        $this->assertSame('abc123', $data->videoId);
        $this->assertSame(1500, $data->views);
        $this->assertSame(42, $data->likes);
        $this->assertSame(7, $data->comments);
        $this->assertSame(90, $data->duration);
        $this->assertNotNull($data->publishedAt);
        $this->assertSame('2026-01-15', $data->publishedAt->toDateString());
    }
}
