<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Lifecycle of a single YouTube upload job. Drives Filament badge colours and
 * decides which jobs are still "in flight" for the queue view / widget.
 */
enum UploadStatus: string
{
    case Waiting = 'waiting';
    case Uploading = 'uploading';
    case Processing = 'processing';
    case Published = 'published';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Waiting => 'gray',
            self::Uploading => 'warning',
            self::Processing => 'info',
            self::Published => 'success',
            self::Failed => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /**
     * Statuses that still occupy the queue (not yet in a terminal state).
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Waiting, self::Uploading, self::Processing];
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Published, self::Failed, self::Cancelled], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
