<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;
use Google\Client;

/**
 * Builds configured Google\Client instances. The only place that knows how to
 * wire credentials, scopes and offline access — OAuth, upload and analytics all
 * go through here. Intentionally non-final so it can be doubled in tests.
 */
class GoogleClientFactory
{
    public function __construct(private readonly YouTubeConfig $config) {}

    /**
     * A client ready to drive the OAuth consent + code exchange.
     */
    public function forOAuth(): Client
    {
        return $this->base();
    }

    /**
     * A client pre-loaded with an account's access token, ready for API calls.
     * The caller is expected to have ensured the token is fresh.
     */
    public function forAccount(YoutubeAccount $account): Client
    {
        $client = $this->base();

        $client->setAccessToken([
            'access_token' => $account->access_token,
            'refresh_token' => $account->refresh_token,
            'expires_in' => max(1, now()->diffInSeconds($account->expires_at, false)),
            'created' => now()->timestamp,
        ]);

        return $client;
    }

    private function base(): Client
    {
        if (! $this->config->isConfigured()) {
            throw YoutubeApiException::notConfigured();
        }

        $client = new Client;
        $client->setClientId((string) $this->config->clientId());
        $client->setClientSecret((string) $this->config->clientSecret());
        $client->setRedirectUri($this->config->redirectUri());
        $client->setScopes($this->config->scopes());
        // Offline + consent guarantees a refresh token so we never force re-login.
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }
}
