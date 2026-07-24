<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTO\OAuthTokenData;
use App\DTO\YoutubeChannelData;
use App\Enums\YoutubeAccountStatus;
use App\Models\YoutubeAccount;
use Illuminate\Support\Collection;

interface YoutubeAccountRepositoryInterface
{
    public function findByChannel(string $channelId): ?YoutubeAccount;

    /**
     * @return Collection<int, YoutubeAccount>
     */
    public function connected(): Collection;

    /**
     * Create or update an account from a completed OAuth exchange.
     */
    public function upsertFromOAuth(YoutubeChannelData $channel, OAuthTokenData $token, ?int $userId): YoutubeAccount;

    /**
     * Persist a refreshed access token.
     */
    public function updateTokens(YoutubeAccount $account, OAuthTokenData $token): YoutubeAccount;

    public function markStatus(YoutubeAccount $account, YoutubeAccountStatus $status): YoutubeAccount;
}
