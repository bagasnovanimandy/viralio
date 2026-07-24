<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Video;
use App\Repositories\Contracts\HighlightRepositoryInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class HighlightRepository implements HighlightRepositoryInterface
{
    public function syncForVideo(Video $video, array $highlights): Collection
    {
        return DB::transaction(function () use ($video, $highlights): Collection {
            $video->highlights()->delete();

            $created = new Collection;

            foreach ($highlights as $index => $highlight) {
                $created->push(
                    $video->highlights()->create([
                        ...$highlight->toAttributes(),
                        'sort_order' => $index,
                    ]),
                );
            }

            return $created;
        });
    }
}
