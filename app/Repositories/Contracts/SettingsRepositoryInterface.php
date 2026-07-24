<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface SettingsRepositoryInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, string $group = 'general'): void;

    /**
     * @return array<string, mixed>
     */
    public function all(): array;

    public function forget(string $key): void;

    public function flushCache(): void;

    /**
     * Overlay the stored settings onto the runtime config so code that reads
     * config('viralio.*') respects values changed in the Settings UI.
     */
    public function applyToConfig(): void;
}
