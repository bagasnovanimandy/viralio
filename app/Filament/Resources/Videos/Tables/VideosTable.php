<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Tables;

use App\Enums\VideoStatus;
use App\Support\Time;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class VideosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail_url')
                    ->label('')
                    ->height(48)
                    ->width(84),
                TextColumn::make('title')
                    ->label('Title')
                    ->description(fn ($record): ?string => $record->channel)
                    ->searchable()
                    ->limit(50)
                    ->placeholder('Pending metadata…'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (VideoStatus $state): string => $state->label())
                    ->color(fn (VideoStatus $state): string => $state->color()),
                TextColumn::make('clips_count')
                    ->label('Clips')
                    ->counts('clips')
                    ->badge()
                    ->color('info'),
                TextColumn::make('duration')
                    ->label('Length')
                    ->formatStateUsing(fn (?int $state): string => Time::humanize($state)),
                TextColumn::make('created_at')
                    ->label('Added')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(VideoStatus::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make()
                    ->modalDescription('This permanently deletes the video, its clips, and all files. This cannot be undone.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('10s');
    }
}
