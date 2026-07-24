<?php

declare(strict_types=1);

namespace App\Filament\Resources\GeneratedClips\Tables;

use App\Enums\ClipStatus;
use App\Filament\Actions\UploadClipToYoutubeAction;
use App\Models\GeneratedClip;
use App\Support\Time;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GeneratedClipsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('thumbnail')
                    ->label('')
                    ->height(64)
                    ->width(36)
                    ->getStateUsing(fn (GeneratedClip $record): ?string => $record->thumbnailUrl()),
                TextColumn::make('title')
                    ->searchable()
                    ->description(fn (GeneratedClip $record): ?string => $record->video?->title)
                    ->limit(40),
                TextColumn::make('score')
                    ->badge()
                    ->color('success')
                    ->suffix('/100')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ClipStatus $state): string => $state->label())
                    ->color(fn (ClipStatus $state): string => $state->color()),
                TextColumn::make('duration')
                    ->formatStateUsing(fn (?int $state): string => Time::humanize($state)),
                TextColumn::make('resolution')
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ClipStatus::options()),
            ])
            ->recordActions([
                Action::make('preview')
                    ->icon('heroicon-o-play')
                    ->modalHeading(fn (GeneratedClip $record): string => $record->title)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->visible(fn (GeneratedClip $record): bool => $record->previewUrl() !== null)
                    ->modalContent(fn (GeneratedClip $record) => view('filament.clip-player', ['clip' => $record])),
                Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->url(fn (GeneratedClip $record): ?string => $record->downloadUrl())
                    ->visible(fn (GeneratedClip $record): bool => $record->downloadUrl() !== null)
                    ->openUrlInNewTab(),
                UploadClipToYoutubeAction::make(),
                DeleteAction::make()
                    ->modalDescription('This permanently deletes the clip and its files. This cannot be undone.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('score', 'desc')
            ->poll('15s');
    }
}
