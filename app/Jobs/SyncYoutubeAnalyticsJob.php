<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\YoutubeAnalyticsProvider;
use App\Contracts\YoutubeTokenRefresher;
use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;

/**
 * Refreshes views/likes/comments/favorites for one account's published uploads.
 * Video ids are fetched in a single batched request per 50 videos to respect the
 * Data API quota.
 */
final class SyncYoutubeAnalyticsJob extends UploadPipelineJob
{
    public function __construct(public readonly int $youtubeAccountId)
    {
        parent::__construct();
    }

    public function handle(
        YoutubeTokenRefresher $tokens,
        YoutubeAnalyticsProvider $analytics,
        AnalyticsRepositoryInterface $repository,
    ): void {
        $account = YoutubeAccount::query()->find($this->youtubeAccountId);

        if ($account === null) {
            return;
        }

        $uploads = $repository->publishedForAccount($account);

        if ($uploads->isEmpty()) {
            return;
        }

        try {
            $account = $tokens->ensureFresh($account);

            /** @var list<string> $videoIds */
            $videoIds = $uploads->pluck('youtube_video_id')->filter()->values()->all();

            $stats = $analytics->fetch($account, $videoIds);
        } catch (YoutubeApiException) {
            // Reconnect required / transient — skip this sweep, try again next tick.
            return;
        }

        foreach ($uploads as $upload) {
            $data = $stats->get($upload->youtube_video_id);

            if ($data !== null) {
                $repository->applyAnalytics($upload, $data);
            }
        }
    }
}
