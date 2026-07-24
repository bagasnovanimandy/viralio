<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Connection state of a linked YouTube account. `ReconnectRequired` is set when
 * a refresh-token exchange fails and the operator must re-run the OAuth consent.
 */
enum YoutubeAccountStatus: string
{
    case Connected = 'connected';
    case Expired = 'expired';
    case ReconnectRequired = 'reconnect_required';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Connected => 'Connected',
            self::Expired => 'Expired',
            self::ReconnectRequired => 'Reconnect Required',
            self::Revoked => 'Revoked',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Connected => 'success',
            self::Expired => 'warning',
            self::ReconnectRequired => 'danger',
            self::Revoked => 'gray',
        };
    }

    public function canUpload(): bool
    {
        return $this === self::Connected || $this === self::Expired;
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
