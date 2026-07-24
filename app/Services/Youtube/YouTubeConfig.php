<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Single source of truth for YouTube OAuth credentials + upload defaults.
 *
 * Values are resolved from the DB-backed Settings first (group `youtube`, so
 * they're editable in-admin) and fall back to config/youtube.php (env). Nothing
 * else in the integration reads credentials directly.
 */
final class YouTubeConfig
{
    public function __construct(private readonly SettingsRepositoryInterface $settings) {}

    public function clientId(): ?string
    {
        return $this->resolve('youtube.client_id', 'youtube.client_id');
    }

    public function clientSecret(): ?string
    {
        $stored = $this->settings->get('youtube.client_secret');

        if (filled($stored)) {
            try {
                return Crypt::decryptString((string) $stored);
            } catch (DecryptException) {
                // Value predates encryption (or key rotated) — fall through to env.
            }
        }

        $fallback = config('youtube.client_secret');

        return filled($fallback) ? (string) $fallback : null;
    }

    public function redirectUri(): string
    {
        return (string) $this->resolve('youtube.redirect_uri', 'youtube.redirect_uri');
    }

    /**
     * @return list<string>
     */
    public function scopes(): array
    {
        /** @var list<string> $scopes */
        $scopes = config('youtube.scopes', []);

        return $scopes;
    }

    public function defaultCategory(): string
    {
        return (string) $this->resolve('youtube.default_category', 'youtube.defaults.category');
    }

    public function defaultPrivacy(): string
    {
        return (string) $this->resolve('youtube.default_privacy', 'youtube.defaults.privacy');
    }

    public function chunkSize(): int
    {
        return (int) config('youtube.upload.chunk_size', 1024 * 1024 * 5);
    }

    public function isConfigured(): bool
    {
        return filled($this->clientId()) && filled($this->clientSecret());
    }

    /**
     * Setting value first, then the config fallback.
     */
    private function resolve(string $settingKey, string $configKey): mixed
    {
        $value = $this->settings->get($settingKey);

        return filled($value) ? $value : config($configKey);
    }
}
