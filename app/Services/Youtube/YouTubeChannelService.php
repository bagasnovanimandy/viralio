<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\DTO\OAuthTokenData;
use App\DTO\YoutubeChannelData;
use App\Exceptions\YoutubeApiException;
use Google\Service\YouTube;
use Throwable;

/**
 * Reads the authenticated user's own channel (id, title, thumbnail) so we can
 * label the connected account. Uses a freshly-issued access token from the
 * OAuth exchange rather than a stored account.
 */
final class YouTubeChannelService
{
    public function __construct(private readonly GoogleClientFactory $clients) {}

    public function fetchOwnChannel(OAuthTokenData $token): YoutubeChannelData
    {
        $client = $this->clients->forOAuth();
        $client->setAccessToken([
            'access_token' => $token->accessToken,
            'refresh_token' => $token->refreshToken,
            'expires_in' => max(1, now()->diffInSeconds($token->expiresAt, false)),
            'created' => now()->timestamp,
        ]);

        try {
            $service = new YouTube($client);
            $response = $service->channels->listChannels('snippet', ['mine' => true]);
        } catch (Throwable $e) {
            throw YoutubeApiException::fromGoogleException($e);
        }

        $channel = $response->getItems()[0] ?? null;

        if ($channel === null) {
            throw YoutubeApiException::uploadFailed('No YouTube channel is associated with this Google account.');
        }

        return YoutubeChannelData::fromChannel($channel);
    }
}
