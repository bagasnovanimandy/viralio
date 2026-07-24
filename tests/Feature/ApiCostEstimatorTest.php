<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ApiKey;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Services\Cost\ApiCostEstimator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiCostEstimatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Deterministic pricing regardless of env overrides.
        config([
            'viralio.cost.gemini.input_per_million' => 0.30,
            'viralio.cost.gemini.output_per_million' => 2.50,
            'viralio.cost.gemini.avg_input_tokens' => 8000,
            'viralio.cost.gemini.avg_output_tokens' => 1500,
            'viralio.cost.usd_to_idr' => 16000,
        ]);
    }

    public function test_it_costs_tracked_tokens_in_usd_and_idr(): void
    {
        $key = ApiKey::query()->create([
            'name' => 'Gemini',
            'provider' => 'gemini',
            'prompt_tokens' => 1_000_000,
            'completion_tokens' => 1_000_000,
            'usage_count' => 3,
        ]);

        $cost = app(ApiCostEstimator::class)->forKey($key);

        // 1M input * $0.30 + 1M output * $2.50 = $2.80
        $this->assertEqualsWithDelta(2.80, $cost->usd, 0.0001);
        $this->assertEqualsWithDelta(2.80 * 16000, $cost->idr, 0.01);
        $this->assertFalse($cost->estimated);
    }

    public function test_it_falls_back_to_average_tokens_for_legacy_usage(): void
    {
        $key = ApiKey::query()->create([
            'name' => 'Legacy',
            'provider' => 'gemini',
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'usage_count' => 10,
        ]);

        $cost = app(ApiCostEstimator::class)->forKey($key);

        // 10 * 8000 input, 10 * 1500 output → $0.024 + $0.0375 = $0.0615
        $this->assertTrue($cost->estimated);
        $this->assertSame(80_000, $cost->inputTokens);
        $this->assertEqualsWithDelta(0.0615, $cost->usd, 0.0001);
    }

    public function test_total_sums_active_gemini_keys(): void
    {
        ApiKey::query()->create(['name' => 'A', 'provider' => 'gemini', 'prompt_tokens' => 1_000_000, 'completion_tokens' => 0]);
        ApiKey::query()->create(['name' => 'B', 'provider' => 'gemini', 'prompt_tokens' => 1_000_000, 'completion_tokens' => 0]);
        // Non-gemini key must be ignored.
        ApiKey::query()->create(['name' => 'Other', 'provider' => 'openai', 'prompt_tokens' => 5_000_000, 'completion_tokens' => 0]);

        $total = app(ApiCostEstimator::class)->total();

        // 2M input * $0.30 = $0.60
        $this->assertEqualsWithDelta(0.60, $total->usd, 0.0001);
    }

    public function test_settings_override_the_exchange_rate(): void
    {
        app(SettingsRepositoryInterface::class)->set('cost.usd_to_idr', 20000, 'cost');

        $key = ApiKey::query()->create(['name' => 'G', 'provider' => 'gemini', 'prompt_tokens' => 1_000_000, 'completion_tokens' => 0]);

        $cost = app(ApiCostEstimator::class)->forKey($key);

        $this->assertEqualsWithDelta(0.30 * 20000, $cost->idr, 0.01);
    }
}
