<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\YoutubeAccount;

interface YoutubeTokenRefresher
{
    /**
     * Ensure the account has a valid (non-expired) access token, refreshing it
     * via the stored refresh token when necessary. On unrecoverable failure the
     * account is marked ReconnectRequired and a YoutubeApiException is thrown.
     */
    public function ensureFresh(YoutubeAccount $account): YoutubeAccount;
}
