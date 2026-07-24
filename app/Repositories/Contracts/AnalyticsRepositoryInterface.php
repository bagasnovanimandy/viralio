<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTO\YoutubeAnalyticsData;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use Illuminate\Support\Collection;

interface AnalyticsRepositoryInterface
{
    /**
     * Published uploads (with a YouTube video id) belonging to an account.
     *
     * @return Collection<int, YoutubeUpload>
     */
    public function publishedForAccount(YoutubeAccount $account): Collection;

    public function applyAnalytics(YoutubeUpload $upload, YoutubeAnalyticsData $analytics): YoutubeUpload;
}
