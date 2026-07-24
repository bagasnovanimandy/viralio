<?php

declare(strict_types=1);

namespace App\DTO;

use Illuminate\Support\Carbon;

/**
 * Normalized token set returned by Google's OAuth token endpoint (both the
 * initial code exchange and subsequent refreshes).
 */
final readonly class OAuthTokenData
{
    /**
     * @param  list<string>  $scopes
     */
    public function __construct(
        public string $accessToken,
        public ?string $refreshToken,
        public Carbon $expiresAt,
        public array $scopes = [],
    ) {}

    /**
     * @param  array<string, mixed>  $token  Raw array from Google\Client::getAccessToken()
     */
    public static function fromGoogleToken(array $token, ?string $fallbackRefreshToken = null): self
    {
        $expiresIn = (int) ($token['expires_in'] ?? 3600);

        // Google returns `created` (unix ts) when a token is refreshed; fall back
        // to now() for a fresh exchange. Build it in the app timezone so the
        // instant round-trips correctly through Eloquent's datetime storage
        // (which reads/writes in config('app.timezone')).
        $created = isset($token['created'])
            ? Carbon::createFromTimestamp((int) $token['created'], config('app.timezone'))
            : now();

        $scope = (string) ($token['scope'] ?? '');

        return new self(
            accessToken: (string) ($token['access_token'] ?? ''),
            refreshToken: isset($token['refresh_token']) && filled($token['refresh_token'])
                ? (string) $token['refresh_token']
                : $fallbackRefreshToken,
            expiresAt: $created->copy()->addSeconds($expiresIn),
            scopes: $scope === '' ? [] : explode(' ', $scope),
        );
    }
}
