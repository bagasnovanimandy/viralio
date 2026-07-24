<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApiKey;
use Illuminate\Database\Seeder;

class ApiKeySeeder extends Seeder
{
    public function run(): void
    {
        $key = config('viralio.gemini.api_key');

        // Don't create a blank placeholder row: only seed a default key when one
        // is provided via env and no Gemini key exists yet (e.g. added in the UI).
        if (! is_string($key) || $key === '' || ApiKey::query()->where('provider', 'gemini')->exists()) {
            return;
        }

        ApiKey::query()->create([
            'provider' => 'gemini',
            'name' => 'Default Gemini Key',
            'key' => $key,
            'is_active' => true,
            'meta' => ['model' => config('viralio.gemini.model')],
        ]);
    }
}
