<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Video\GenerateClipAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateClipRequest;
use App\Http\Resources\ClipResource;
use App\Models\VideoHighlight;
use Illuminate\Http\JsonResponse;

class ClipController extends Controller
{
    public function generate(GenerateClipRequest $request, GenerateClipAction $action): JsonResponse
    {
        $highlight = VideoHighlight::query()->findOrFail($request->integer('highlight_id'));

        $clip = $action->execute($highlight);

        return ClipResource::make($clip)
            ->additional(['message' => 'Clip generation queued.'])
            ->response()
            ->setStatusCode(202);
    }
}
