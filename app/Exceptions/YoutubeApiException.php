<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Failure raised anywhere in the YouTube integration (OAuth, upload, analytics).
 *
 * Carries a `retryable` flag so the queue layer knows whether re-attempting the
 * job could succeed (transient network / quota) or whether it's pointless
 * (invalid category, video too large, reconnect required).
 */
final class YoutubeApiException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        public readonly bool $retryable = false,
        public readonly array $context = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function tokenRefreshFailed(array $context = [], ?Throwable $previous = null): self
    {
        return new self('YouTube token refresh failed — reconnect the account.', false, $context, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function quotaExceeded(array $context = [], ?Throwable $previous = null): self
    {
        return new self('YouTube API quota exceeded — the upload will be retried later.', true, $context, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function networkError(string $message, array $context = [], ?Throwable $previous = null): self
    {
        return new self($message, true, $context, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function uploadFailed(string $message, bool $retryable = false, array $context = [], ?Throwable $previous = null): self
    {
        return new self($message, $retryable, $context, $previous);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function missingSource(array $context = []): self
    {
        return new self('The clip video file is missing on the storage disk.', false, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public static function notConfigured(array $context = []): self
    {
        return new self('YouTube OAuth is not configured — set the Client ID and Secret in Settings.', false, $context);
    }

    /**
     * Classify a Google API exception into a domain exception.
     */
    public static function fromGoogleException(Throwable $e): self
    {
        $message = $e->getMessage();
        $lower = strtolower($message);

        return match (true) {
            str_contains($lower, 'quota') => self::quotaExceeded(['google' => $message], $e),
            str_contains($lower, 'invalidcategoryid') || str_contains($lower, 'invalid_category') => new self('Invalid YouTube category id.', false, ['google' => $message], $e),
            str_contains($lower, 'videotoolarge') || str_contains($lower, 'too large') => new self('The video exceeds YouTube\'s size limit.', false, ['google' => $message], $e),
            str_contains($lower, 'invalid_grant') || str_contains($lower, 'unauthorized') => self::tokenRefreshFailed(['google' => $message], $e),
            str_contains($lower, 'timeout') || str_contains($lower, 'timed out') || str_contains($lower, 'connection') => self::networkError('Network error talking to YouTube.', ['google' => $message], $e),
            default => self::uploadFailed($message, retryable: false, context: ['google' => $message], previous: $e),
        };
    }
}
