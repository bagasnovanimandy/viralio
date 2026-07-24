<?php

declare(strict_types=1);

namespace App\Filament\Resources\UploadQueue\Tables;

use App\Actions\Youtube\RetryUploadAction;
use App\Enums\UploadStatus;
use App\Models\UploadJob;
use App\Repositories\Contracts\UploadRepositoryInterface;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UploadQueueTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('clip.title')
                    ->label('Clip')
                    ->limit(36)
                    ->searchable(),
                TextColumn::make('account.channel_name')
                    ->label('Channel')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (UploadStatus $state): string => $state->label())
                    ->color(fn (UploadStatus $state): string => $state->color()),
                TextColumn::make('progress')
                    ->label('Progress')
                    ->formatStateUsing(fn (int $state): string => "{$state}%"),
                TextColumn::make('scheduled_at')
                    ->label('Scheduled')
                    ->dateTime()
                    ->placeholder('Immediate')
                    ->sortable(),
                TextColumn::make('attempts')
                    ->label('Tries')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(UploadStatus::options()),
                SelectFilter::make('youtube_account_id')
                    ->label('Channel')
                    ->relationship('account', 'channel_name'),
            ])
            ->recordActions([
                Action::make('error')
                    ->label('View Error')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->modalHeading('Upload Error')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close')
                    ->visible(fn (UploadJob $record): bool => filled($record->error_message))
                    ->modalContent(fn (UploadJob $record) => view('filament.upload-error', ['job' => $record])),
                Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (UploadJob $record): bool => in_array($record->status, [UploadStatus::Failed, UploadStatus::Cancelled], true))
                    ->action(function (UploadJob $record): void {
                        app(RetryUploadAction::class)->execute($record);

                        Notification::make()->title('Upload re-queued.')->success()->send();
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-mark')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->visible(fn (UploadJob $record): bool => in_array($record->status, UploadStatus::active(), true))
                    ->action(function (UploadJob $record): void {
                        app(UploadRepositoryInterface::class)->markStatus($record, UploadStatus::Cancelled);

                        Notification::make()->title('Upload cancelled.')->success()->send();
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('10s');
    }
}
