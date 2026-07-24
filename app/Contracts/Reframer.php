<?php

declare(strict_types=1);

namespace App\Contracts;

interface Reframer
{
    /**
     * Reframe a horizontal clip into a vertical one that follows the active
     * speaker. Returns the output path on the storage disk.
     */
    public function reframe(string $inputPath, string $outputPath, string $resolution): string;

    public function isEnabled(): bool;
}
