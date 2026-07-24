<?php

declare(strict_types=1);

namespace App\Enums;

enum TranscriptionProvider: string
{
    case Gemini = 'gemini';
    case Whisper = 'whisper';

    public function label(): string
    {
        return match ($this) {
            self::Gemini => 'Google Gemini',
            self::Whisper => 'Whisper',
        };
    }
}
