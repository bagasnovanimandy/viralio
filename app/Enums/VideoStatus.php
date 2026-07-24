<?php

declare(strict_types=1);

namespace App\Enums;

enum VideoStatus: string
{
    case Pending = 'pending';
    case Downloading = 'downloading';
    case ExtractingAudio = 'extracting_audio';
    case Transcribing = 'transcribing';
    case Analyzing = 'analyzing';
    case GeneratingClips = 'generating_clips';
    case Completed = 'completed';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Downloading => 'Downloading',
            self::ExtractingAudio => 'Extracting Audio',
            self::Transcribing => 'Transcribing',
            self::Analyzing => 'Analyzing Highlights',
            self::GeneratingClips => 'Generating Clips',
            self::Completed => 'Completed',
            self::Failed => 'Failed',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Completed => 'success',
            self::Failed => 'danger',
            default => 'warning',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Failed], true);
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
