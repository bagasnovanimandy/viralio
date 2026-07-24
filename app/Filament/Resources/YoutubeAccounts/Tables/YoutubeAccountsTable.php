<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeAccounts\Tables;

use App\Enums\YoutubeAccountStatus;
use App\Jobs\RefreshYoutubeTokenJob;
use App\Models\YoutubeAccount;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class YoutubeAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('channel_thumbnail')
                    ->label('')
                    ->circular()
                    ->size(44),
                TextColumn::make('channel_name')
                    ->label('Channel')
                    ->searchable()
                    ->description(fn (YoutubeAccount $record): string => $record->channel_id),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (YoutubeAccountStatus $state): string => $state->label())
                    ->color(fn (YoutubeAccountStatus $state): string => $state->color()),
                TextColumn::make('expires_at')
                    ->label('Token Expires')
                    ->since()
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Connected')
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(YoutubeAccountStatus::options()),
            ])
            ->headerActions([
                Action::make('connect')
                    ->label('Connect Account')
                    ->icon('heroicon-o-plus')
                    ->color('primary')
                    ->url(route('oauth.youtube.connect')),
            ])
            ->recordActions([
                Action::make('reconnect')
                    ->label('Reconnect')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->url(route('oauth.youtube.connect'))
                    ->visible(fn (YoutubeAccount $record): bool => $record->needsReconnect()),
                Action::make('refreshToken')
                    ->label('Refresh Token')
                    ->icon('heroicon-o-key')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->action(function (YoutubeAccount $record): void {
                        RefreshYoutubeTokenJob::dispatch($record->id);

                        Notification::make()->title('Token refresh queued.')->success()->send();
                    }),
                DeleteAction::make()
                    ->label('Disconnect')
                    ->modalDescription('This removes the stored tokens. Published videos stay on YouTube.'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
