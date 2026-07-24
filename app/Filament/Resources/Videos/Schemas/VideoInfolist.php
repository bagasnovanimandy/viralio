<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Schemas;

use App\Enums\VideoStatus;
use App\Support\Time;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class VideoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('Video')
                ->columnSpanFull()
                ->tabs([
                    self::metadataTab(),
                    self::transcriptTab(),
                    self::highlightsTab(),
                    self::clipsTab(),
                    self::logTab(),
                ]),
        ]);
    }

    private static function metadataTab(): Tab
    {
        return Tab::make('Metadata')
            ->icon('heroicon-o-information-circle')
            ->schema([
                Section::make()->schema([
                    ImageEntry::make('thumbnail_url')
                        ->label('Thumbnail')
                        ->height(160)
                        ->columnSpanFull(),
                    Grid::make(3)->schema([
                        TextEntry::make('title')->placeholder('—'),
                        TextEntry::make('channel')->placeholder('—'),
                        TextEntry::make('status')
                            ->badge()
                            ->formatStateUsing(fn (VideoStatus $state): string => $state->label())
                            ->color(fn (VideoStatus $state): string => $state->color()),
                        TextEntry::make('duration')
                            ->label('Length')
                            ->formatStateUsing(fn (?int $state): string => Time::humanize($state)),
                        TextEntry::make('youtube_url')
                            ->label('Source')
                            ->url(fn ($record): ?string => $record->youtube_url, true)
                            ->limit(40),
                        TextEntry::make('processing')
                            ->label('Processing time')
                            ->state(fn ($record): string => Time::humanize($record->processingSeconds())),
                    ]),
                    TextEntry::make('description')
                        ->placeholder('—')
                        ->columnSpanFull()
                        ->limit(600),
                    TextEntry::make('error_message')
                        ->label('Error')
                        ->color('danger')
                        ->visible(fn ($record): bool => filled($record->error_message))
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function transcriptTab(): Tab
    {
        return Tab::make('Transcript')
            ->icon('heroicon-o-document-text')
            ->schema([
                Section::make()->schema([
                    TextEntry::make('transcript.language')
                        ->label('Language')
                        ->badge()
                        ->placeholder('—'),
                    TextEntry::make('transcript.text')
                        ->label('')
                        ->placeholder('Transcript not available yet.')
                        ->prose()
                        ->columnSpanFull(),
                ]),
            ]);
    }

    private static function highlightsTab(): Tab
    {
        return Tab::make('Highlights')
            ->icon('heroicon-o-sparkles')
            ->badge(fn ($record): int => $record->highlights()->count())
            ->schema([
                RepeatableEntry::make('highlights')
                    ->label('')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('title')->weight('bold')->columnSpan(3),
                            TextEntry::make('score')->badge()->color('success')->suffix('/100'),
                            TextEntry::make('category')->badge()->color('info')->placeholder('—'),
                            TextEntry::make('confidence')->label('Confidence')->suffix('%')->placeholder('—'),
                            TextEntry::make('start_time')->label('Start'),
                            TextEntry::make('end_time')->label('End'),
                            TextEntry::make('hook_summary')->label('Hook')->columnSpanFull()->placeholder('—'),
                            TextEntry::make('reason')->label('Why')->columnSpanFull(),
                        ]),
                        TextEntry::make('scores')
                            ->label('Score breakdown')
                            ->state(fn ($record): string => sprintf(
                                'Hook %d · Curiosity %d · Emotion %d · Education %d · Entertainment %d · Shareability %d',
                                $record->hook,
                                $record->curiosity,
                                $record->emotion,
                                $record->education,
                                $record->entertainment,
                                $record->shareability,
                            ))
                            ->columnSpanFull(),
                    ])
                    ->columns(1),
            ]);
    }

    private static function clipsTab(): Tab
    {
        return Tab::make('Clips')
            ->icon('heroicon-o-film')
            ->badge(fn ($record): int => $record->clips()->count())
            ->schema([
                ViewEntry::make('clips')
                    ->label('')
                    ->view('filament.video.clips'),
            ]);
    }

    private static function logTab(): Tab
    {
        return Tab::make('Processing Log')
            ->icon('heroicon-o-queue-list')
            ->schema([
                RepeatableEntry::make('logs')
                    ->label('')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('step')
                                ->formatStateUsing(fn ($state): string => $state->label()),
                            TextEntry::make('status')
                                ->badge()
                                ->formatStateUsing(fn ($state): string => $state->label())
                                ->color(fn ($state): string => $state->color()),
                            TextEntry::make('message')->columnSpan(2),
                            TextEntry::make('created_at')->since()->columnSpanFull()->color('gray'),
                        ]),
                    ])
                    ->columns(1),
            ]);
    }
}
