<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Enums\VideoStatus;
use App\Exceptions\VideoValidationException;
use App\Jobs\AnalyzeHighlightJob;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;

/**
 * Re-runs the AI highlight analysis (and downstream clip generation) for a
 * video that already has a transcript.
 */
final class RegenerateHighlightAction
{
    public function __construct(private readonly VideoRepositoryInterface $videos) {}

    public function execute(Video $video): Video
    {
        if ($video->transcript === null) {
            throw VideoValidationException::because('Cannot regenerate highlights before a transcript exists.', ['video' => $video->id]);
        }

        $this->videos->markStatus($video, VideoStatus::Analyzing);

        AnalyzeHighlightJob::dispatch($video->id)->onQueue(config('viralio.queue.name'));

        return $video;
    }
}
