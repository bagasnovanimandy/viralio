<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTO\HighlightData;
use App\Models\Video;
use App\Models\VideoHighlight;
use Illuminate\Support\Collection;

interface HighlightRepositoryInterface
{
    /**
     * Replace a video's highlights with a fresh set from the analyzer.
     *
     * @param  list<HighlightData>  $highlights
     * @return Collection<int, VideoHighlight>
     */
    public function syncForVideo(Video $video, array $highlights): Collection;
}
