<?php

declare(strict_types=1);

namespace App\Enums;

enum ProcessingStep: string
{
    case Download = 'download';
    case ExtractAudio = 'extract_audio';
    case Transcribe = 'transcribe';
    case Analyze = 'analyze';
    case GenerateClip = 'generate_clip';
    case GenerateSubtitle = 'generate_subtitle';
    case GenerateThumbnail = 'generate_thumbnail';
    case Finish = 'finish';

    public function label(): string
    {
        return match ($this) {
            self::Download => 'Download Video',
            self::ExtractAudio => 'Extract Audio',
            self::Transcribe => 'Transcribe Audio',
            self::Analyze => 'Analyze Highlights',
            self::GenerateClip => 'Generate Clip',
            self::GenerateSubtitle => 'Generate Subtitle',
            self::GenerateThumbnail => 'Generate Thumbnail',
            self::Finish => 'Finish',
        };
    }
}
