<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\SystemSetting;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Contracts\Cache\Repository as Cache;

final class SettingsRepository implements SettingsRepositoryInterface
{
    private const CACHE_KEY = 'viralio.settings';

    public function __construct(private readonly Cache $cache) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function set(string $key, mixed $value, string $group = 'general'): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group],
        );

        $this->flushCache();
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->cache->rememberForever(
            self::CACHE_KEY,
            fn (): array => SystemSetting::query()->pluck('value', 'key')->all(),
        );
    }

    public function forget(string $key): void
    {
        SystemSetting::query()->where('key', $key)->delete();
        $this->flushCache();
    }

    public function flushCache(): void
    {
        $this->cache->forget(self::CACHE_KEY);
    }

    public function applyToConfig(): void
    {
        foreach ($this->all() as $key => $value) {
            config([$this->configKey($key) => $value]);
        }
    }

    /**
     * Map a setting key to its config counterpart. Most mirror `viralio.<key>`;
     * `storage.disk` is the one that differs (config is `viralio.disk`).
     */
    private function configKey(string $key): string
    {
        return $key === 'storage.disk' ? 'viralio.disk' : "viralio.{$key}";
    }
}
