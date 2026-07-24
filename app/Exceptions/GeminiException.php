<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ProcessingStep;

final class GeminiException extends VideoProcessingException
{
    protected static function defaultStep(): ?ProcessingStep
    {
        return ProcessingStep::Analyze;
    }
}
