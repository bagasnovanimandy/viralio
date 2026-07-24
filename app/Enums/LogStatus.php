<?php

declare(strict_types=1);

namespace App\Enums;

enum LogStatus: string
{
    case Started = 'started';
    case Finished = 'finished';
    case Failed = 'failed';
    case Info = 'info';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Started => 'info',
            self::Finished => 'success',
            self::Failed => 'danger',
            self::Info => 'gray',
        };
    }
}
