<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

/**
 * Thin, injectable wrapper around the Process facade so services never touch
 * global shell state directly and are trivially mockable in tests.
 */
class ProcessRunner
{
    public function __construct(private int $defaultTimeout = 3600) {}

    /**
     * @param  list<string>  $command
     */
    public function run(array $command, ?int $timeout = null): ProcessResult
    {
        return Process::timeout($timeout ?? $this->defaultTimeout)->run($command);
    }
}
