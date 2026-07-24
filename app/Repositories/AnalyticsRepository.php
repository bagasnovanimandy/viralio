<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\YoutubeAnalyticsData;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;
use Illuminate\Support\Collection;

final class AnalyticsRepository implements AnalyticsRepositoryInterface
{
    public function publishedForAccount(YoutubeAccount $account): Collection
    {
        return YoutubeUpload::query()
            ->whereNotNull('youtube_video_id')
            ->whereHas('uploadJob', fn ($query) => $query->where('youtube_account_id', $account->id))
            ->get();
    }

    public function applyAnalytics(YoutubeUpload $upload, YoutubeAnalyticsData $analytics): YoutubeUpload
    {
        $upload->fill([
            'views' => $analytics->views,
            'likes' => $analytics->likes,
            'comments' => $analytics->comments,
            'favorites' => $analytics->favorites,
            'synced_at' => now(),
        ]);

        if ($analytics->duration !== null) {
            $upload->duration = $analytics->duration;
        }

        if ($analytics->publishedAt !== null) {
            $upload->published_at = $analytics->publishedAt;
        }

        $upload->save();

        return $upload;
    }
}
