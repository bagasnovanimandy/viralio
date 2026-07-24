<?php

declare(strict_types=1);

namespace App\Repositories;

use App\DTO\OAuthTokenData;
use App\DTO\YoutubeChannelData;
use App\Enums\YoutubeAccountStatus;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use Illuminate\Support\Collection;

final class YoutubeAccountRepository implements YoutubeAccountRepositoryInterface
{
    public function findByChannel(string $channelId): ?YoutubeAccount
    {
        return YoutubeAccount::query()->where('channel_id', $channelId)->first();
    }

    public function connected(): Collection
    {
        return YoutubeAccount::query()
            ->where('status', YoutubeAccountStatus::Connected->value)
            ->orderBy('channel_name')
            ->get();
    }

    public function upsertFromOAuth(YoutubeChannelData $channel, OAuthTokenData $token, ?int $userId): YoutubeAccount
    {
        $account = $this->findByChannel($channel->channelId) ?? new YoutubeAccount;

        $account->fill([
            'user_id' => $userId,
            'channel_id' => $channel->channelId,
            'channel_name' => $channel->title,
            'channel_thumbnail' => $channel->thumbnail,
            'access_token' => $token->accessToken,
            'expires_at' => $token->expiresAt,
            'scopes' => $token->scopes,
            'status' => YoutubeAccountStatus::Connected,
        ]);

        // Google only returns a refresh token on first consent — keep the existing
        // one when re-connecting so we never lose offline access.
        if ($token->refreshToken !== null) {
            $account->refresh_token = $token->refreshToken;
        }

        $account->save();

        return $account;
    }

    public function updateTokens(YoutubeAccount $account, OAuthTokenData $token): YoutubeAccount
    {
        $account->access_token = $token->accessToken;
        $account->expires_at = $token->expiresAt;

        if ($token->refreshToken !== null) {
            $account->refresh_token = $token->refreshToken;
        }

        if ($account->status !== YoutubeAccountStatus::Connected) {
            $account->status = YoutubeAccountStatus::Connected;
        }

        $account->save();

        return $account;
    }

    public function markStatus(YoutubeAccount $account, YoutubeAccountStatus $status): YoutubeAccount
    {
        $account->status = $status;
        $account->save();

        return $account;
    }
}
