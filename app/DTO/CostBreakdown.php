<?php

declare(strict_types=1);

namespace App\DTO;

/**
 * An estimated API cost, in both USD and IDR, with the token counts it was
 * derived from. `estimated` is true when the figure came from the average-tokens
 * fallback (legacy usage) rather than real captured token counts.
 */
final readonly class CostBreakdown
{
    public function __construct(
        public int $inputTokens,
        public int $outputTokens,
        public float $usd,
        public float $idr,
        public bool $estimated,
    ) {}

    public static function zero(): self
    {
        return new self(0, 0, 0.0, 0.0, false);
    }

    public function totalTokens(): int
    {
        return $this->inputTokens + $this->outputTokens;
    }

    public function plus(self $other): self
    {
        return new self(
            inputTokens: $this->inputTokens + $other->inputTokens,
            outputTokens: $this->outputTokens + $other->outputTokens,
            usd: $this->usd + $other->usd,
            idr: $this->idr + $other->idr,
            estimated: $this->estimated || $other->estimated,
        );
    }

    /**
     * "$1.23" — 2 decimals, or more precision when the amount is tiny so small
     * usage doesn't render as "$0.00".
     */
    public function usdLabel(): string
    {
        $decimals = $this->usd > 0 && $this->usd < 0.01 ? 4 : 2;

        return ($this->estimated ? '~$' : '$').number_format($this->usd, $decimals);
    }

    public function idrLabel(): string
    {
        return ($this->estimated ? '~Rp ' : 'Rp ').number_format($this->idr, 0, ',', '.');
    }
}
