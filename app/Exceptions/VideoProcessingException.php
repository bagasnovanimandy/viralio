<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\ProcessingStep;
use RuntimeException;
use Throwable;

/**
 * Base for every failure raised inside the video-processing pipeline.
 * Carries the step it belongs to plus arbitrary context for structured logging.
 *
 * @phpstan-consistent-constructor
 */
abstract class VideoProcessingException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        public readonly ?ProcessingStep $step = null,
        public readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function because(string $message, array $context = [], ?Throwable $previous = null): static
    {
        return new static($message, static::defaultStep(), $context, $previous);
    }

    /**
     * Merged into the log record by Laravel's exception handler.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return ['step' => $this->step?->value, ...$this->context];
    }

    abstract protected static function defaultStep(): ?ProcessingStep;
}
