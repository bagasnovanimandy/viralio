<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * YouTube privacyStatus values accepted by the Data API on upload.
 */
enum YoutubePrivacy: string
{
    case Public = 'public';
    case Unlisted = 'unlisted';
    case Private = 'private';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Public => 'success',
            self::Unlisted => 'warning',
            self::Private => 'gray',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $privacy): array => [$privacy->value => $privacy->label()])
            ->all();
    }
}
