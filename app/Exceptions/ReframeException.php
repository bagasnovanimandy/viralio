<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ProcessingStep;

final class ReframeException extends VideoProcessingException
{
    protected static function defaultStep(): ?ProcessingStep
    {
        return ProcessingStep::GenerateClip;
    }
}
