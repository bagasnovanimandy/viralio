<?php

declare(strict_types=1);

namespace App\Actions\Video;

use App\Jobs\GenerateClipJob;
use App\Jobs\GenerateSubtitleJob;
use App\Jobs\GenerateThumbnailJob;
use App\Models\GeneratedClip;
use App\Models\VideoHighlight;
use App\Repositories\Contracts\ClipRepositoryInterface;
use Illuminate\Support\Facades\Bus;

/**
 * (Re)generates a single clip for a given highlight, running the same per-clip
 * chain the batch uses.
 */
final class GenerateClipAction
{
    public function __construct(private readonly ClipRepositoryInterface $clips) {}

    public function execute(VideoHighlight $highlight): GeneratedClip
    {
        $video = $highlight->video;

        $clip = $this->clips->createPendingFromHighlight($video, $highlight);

        Bus::chain([
            new GenerateClipJob($clip->id),
            new GenerateSubtitleJob($clip->id),
            new GenerateThumbnailJob($clip->id),
        ])->onQueue(config('viralio.queue.name'))->dispatch();

        return $clip;
    }
}
