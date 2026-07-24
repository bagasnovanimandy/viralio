<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired once a clip has been successfully published to YouTube.
 */
final class VideoUploadedToYoutube
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly int $uploadJobId) {}
}
