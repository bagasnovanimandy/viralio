<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\DTO\OAuthTokenData;
use App\Exceptions\YoutubeApiException;
use Throwable;

/**
 * Drives the Google OAuth2 authorization-code flow: build the consent URL and
 * exchange the returned code for tokens. Persistence lives in the repository.
 */
final class YouTubeOAuthService
{
    public function __construct(private readonly GoogleClientFactory $clients) {}

    /**
     * @param  string  $state  Opaque CSRF/identity token echoed back on callback.
     */
    public function buildAuthUrl(string $state): string
    {
        $client = $this->clients->forOAuth();
        $client->setState($state);

        return $client->createAuthUrl();
    }

    public function exchangeCode(string $code): OAuthTokenData
    {
        $client = $this->clients->forOAuth();

        try {
            $token = $client->fetchAccessTokenWithAuthCode($code);
        } catch (Throwable $e) {
            throw YoutubeApiException::fromGoogleException($e);
        }

        if (isset($token['error'])) {
            throw YoutubeApiException::uploadFailed(
                'OAuth code exchange failed: '.(string) ($token['error_description'] ?? $token['error']),
                context: ['error' => $token['error']],
            );
        }

        return OAuthTokenData::fromGoogleToken($token);
    }
}
