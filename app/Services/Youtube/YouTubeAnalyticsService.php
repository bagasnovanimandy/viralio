<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Contracts\YoutubeAnalyticsProvider;
use App\DTO\YoutubeAnalyticsData;
use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;
use Google\Service\YouTube;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Pulls public statistics for uploaded videos. Video ids are queried in batches
 * of 50 (the Data API limit) to keep quota usage minimal.
 */
final class YouTubeAnalyticsService implements YoutubeAnalyticsProvider
{
    private const BATCH = 50;

    public function __construct(private readonly GoogleClientFactory $clients) {}

    public function fetch(YoutubeAccount $account, array $videoIds): Collection
    {
        /** @var Collection<string, YoutubeAnalyticsData> $results */
        $results = new Collection;

        $ids = array_values(array_filter($videoIds));

        if ($ids === []) {
            return $results;
        }

        $client = $this->clients->forAccount($account);
        $service = new YouTube($client);

        foreach (array_chunk($ids, self::BATCH) as $batch) {
            try {
                $response = $service->videos->listVideos('statistics,contentDetails,snippet', [
                    'id' => implode(',', $batch),
                ]);
            } catch (Throwable $e) {
                throw YoutubeApiException::fromGoogleException($e);
            }

            foreach ($response->getItems() as $video) {
                $data = YoutubeAnalyticsData::fromVideo($video);
                $results->put($data->videoId, $data);
            }
        }

        return $results;
    }
}
