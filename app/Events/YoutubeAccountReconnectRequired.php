<?php

declare(strict_types=1);

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Fired when an account's token refresh fails and manual reconnect is needed.
 */
final class YoutubeAccountReconnectRequired
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly int $youtubeAccountId) {}
}
