<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Schemas;

use App\Support\YoutubeUrl;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class VideoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('YouTube Source')
                    ->description('Paste a YouTube URL and Viralio will download, transcribe, and clip it automatically.')
                    ->schema([
                        TextInput::make('youtube_url')
                            ->label('YouTube URL')
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->required()
                            ->url()
                            ->rule(fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                                if (! YoutubeUrl::isValid((string) $value)) {
                                    $fail('Enter a valid YouTube video URL.');
                                }
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
