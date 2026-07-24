<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Enums\VideoStatus;
use App\Exceptions\VideoValidationException;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;
use App\Support\YoutubeUrl;

/**
 * Validates a YouTube URL, persists a Video, and kicks off the processing chain.
 */
final class CreateVideoAction
{
    public function __construct(
        private readonly VideoRepositoryInterface $videos,
        private readonly StartProcessingAction $startProcessing,
    ) {}

    public function execute(string $youtubeUrl, ?int $userId = null): Video
    {
        $youtubeUrl = trim($youtubeUrl);
        $youtubeId = YoutubeUrl::extractId($youtubeUrl);

        if ($youtubeId === null) {
            throw VideoValidationException::because('The provided URL is not a valid YouTube link.', ['url' => $youtubeUrl]);
        }

        $video = $this->videos->create([
            'user_id' => $userId,
            'youtube_url' => $youtubeUrl,
            'youtube_id' => $youtubeId,
            'status' => VideoStatus::Pending,
        ]);

        return $this->startProcessing->execute($video);
    }
}
