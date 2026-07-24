<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Contracts\YoutubeTokenRefresher;
use App\DTO\OAuthTokenData;
use App\Enums\YoutubeAccountStatus;
use App\Events\YoutubeAccountReconnectRequired;
use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use Throwable;

/**
 * Keeps an account's access token valid. Refreshes silently via the refresh
 * token; if that fails the account is flagged for reconnect so uploads stop
 * rather than looping on a dead credential.
 */
final class TokenRefreshService implements YoutubeTokenRefresher
{
    public function __construct(
        private readonly GoogleClientFactory $clients,
        private readonly YoutubeAccountRepositoryInterface $accounts,
    ) {}

    public function ensureFresh(YoutubeAccount $account): YoutubeAccount
    {
        if (! $account->isExpired()) {
            return $account;
        }

        if (blank($account->refresh_token)) {
            $this->flagReconnect($account);

            throw YoutubeApiException::tokenRefreshFailed(['account' => $account->id, 'reason' => 'no_refresh_token']);
        }

        try {
            $client = $this->clients->forAccount($account);
            $token = $client->fetchAccessTokenWithRefreshToken($account->refresh_token);
        } catch (Throwable $e) {
            $this->flagReconnect($account);

            throw YoutubeApiException::tokenRefreshFailed(['account' => $account->id], $e);
        }

        if (isset($token['error'])) {
            $this->flagReconnect($account);

            throw YoutubeApiException::tokenRefreshFailed([
                'account' => $account->id,
                'error' => $token['error'],
            ]);
        }

        return $this->accounts->updateTokens(
            $account,
            OAuthTokenData::fromGoogleToken($token, $account->refresh_token),
        );
    }

    private function flagReconnect(YoutubeAccount $account): void
    {
        $this->accounts->markStatus($account, YoutubeAccountStatus::ReconnectRequired);

        YoutubeAccountReconnectRequired::dispatch($account->id);
    }
}
