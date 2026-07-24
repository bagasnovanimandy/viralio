<?php

declare(strict_types=1);

namespace App\Services\Cost;

use App\DTO\CostBreakdown;
use App\Models\ApiKey;
use App\Repositories\Contracts\SettingsRepositoryInterface;

/**
 * Estimates Gemini API cost from tracked token usage. Pricing is resolved
 * settings-first (so edits on the Settings page apply immediately in the web UI,
 * where the job-only ApplySettings middleware never runs) then config fallback.
 */
final class ApiCostEstimator
{
    public function __construct(private readonly SettingsRepositoryInterface $settings) {}

    public function forKey(ApiKey $key): CostBreakdown
    {
        $input = (int) $key->prompt_tokens;
        $output = (int) $key->completion_tokens;
        $estimated = false;

        // Legacy usage recorded before token tracking: approximate from the
        // request count and configured average tokens per request.
        if ($input === 0 && $output === 0 && $key->usage_count > 0) {
            $input = $key->usage_count * $this->avgInputTokens();
            $output = $key->usage_count * $this->avgOutputTokens();
            $estimated = true;
        }

        $usd = $input / 1_000_000 * $this->inputPrice()
            + $output / 1_000_000 * $this->outputPrice();

        return new CostBreakdown(
            inputTokens: $input,
            outputTokens: $output,
            usd: $usd,
            idr: $usd * $this->usdToIdr(),
            estimated: $estimated,
        );
    }

    /**
     * Total estimated cost across every active Gemini key.
     */
    public function total(): CostBreakdown
    {
        return ApiKey::query()
            ->where('provider', 'gemini')
            ->get()
            ->reduce(
                fn (CostBreakdown $carry, ApiKey $key): CostBreakdown => $carry->plus($this->forKey($key)),
                CostBreakdown::zero(),
            );
    }

    private function inputPrice(): float
    {
        return (float) $this->resolve('cost.gemini.input_per_million');
    }

    private function outputPrice(): float
    {
        return (float) $this->resolve('cost.gemini.output_per_million');
    }

    private function avgInputTokens(): int
    {
        return (int) $this->resolve('cost.gemini.avg_input_tokens');
    }

    private function avgOutputTokens(): int
    {
        return (int) $this->resolve('cost.gemini.avg_output_tokens');
    }

    private function usdToIdr(): float
    {
        return (float) $this->resolve('cost.usd_to_idr');
    }

    private function resolve(string $key): mixed
    {
        $value = $this->settings->get($key);

        return filled($value) ? $value : config("viralio.{$key}");
    }
}
