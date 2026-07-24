<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Video\RegenerateHighlightAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegenerateHighlightRequest;
use App\Http\Resources\VideoResource;
use App\Models\Video;
use Illuminate\Http\JsonResponse;

class HighlightController extends Controller
{
    public function regenerate(RegenerateHighlightRequest $request, RegenerateHighlightAction $action): JsonResponse
    {
        $video = Video::query()->findOrFail($request->integer('video_id'));

        $action->execute($video);

        return VideoResource::make($video->refresh())
            ->additional(['message' => 'Highlight regeneration queued.'])
            ->response()
            ->setStatusCode(202);
    }
}
