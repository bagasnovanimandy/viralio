<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClipResource;
use App\Models\GeneratedClip;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GeneratedClipController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $clips = GeneratedClip::query()
            ->when($request->filled('video_id'), fn ($q) => $q->where('video_id', $request->integer('video_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return ClipResource::collection($clips);
    }
}
