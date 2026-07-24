<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ProcessingStep;

final class FfmpegException extends VideoProcessingException
{
    protected static function defaultStep(): ?ProcessingStep
    {
        return ProcessingStep::GenerateClip;
    }
}
