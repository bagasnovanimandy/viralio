<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Video\CreateVideoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVideoRequest;
use App\Http\Resources\VideoResource;
use App\Models\Video;
use App\Repositories\Contracts\VideoRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VideoController extends Controller
{
    public function __construct(private readonly VideoRepositoryInterface $videos) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return VideoResource::collection(
            $this->videos->paginateForUser($request->user()?->id, (int) $request->integer('per_page', 15)),
        );
    }

    public function store(StoreVideoRequest $request, CreateVideoAction $action): JsonResponse
    {
        $video = $action->execute($request->string('youtube_url')->toString(), $request->user()?->id);

        return VideoResource::make($video)
            ->response()
            ->setStatusCode(201);
    }

    public function show(Video $video): VideoResource
    {
        return VideoResource::make(
            $video->load(['highlights', 'clips'])->loadCount('clips'),
        );
    }
}
