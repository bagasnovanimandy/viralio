<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class VideoProcessingCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly int $videoId,
        public readonly int $clipsCompleted,
        public readonly int $clipsTotal,
    ) {}
}
