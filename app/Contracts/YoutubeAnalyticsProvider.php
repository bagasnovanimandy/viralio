<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\YoutubeAnalyticsData;
use App\Models\YoutubeAccount;
use Illuminate\Support\Collection;

interface YoutubeAnalyticsProvider
{
    /**
     * Fetch statistics + content details for the given YouTube video ids.
     *
     * @param  list<string>  $videoIds
     * @return Collection<string, YoutubeAnalyticsData> Keyed by video id.
     */
    public function fetch(YoutubeAccount $account, array $videoIds): Collection;
}
