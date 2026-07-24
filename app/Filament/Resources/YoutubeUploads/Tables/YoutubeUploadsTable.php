<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeUploads\Tables;

use App\Enums\YoutubePrivacy;
use App\Jobs\SyncYoutubeAnalyticsJob;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class YoutubeUploadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->limit(36)
                    ->description(fn (YoutubeUpload $record): ?string => $record->uploadJob?->account?->channel_name),
                TextColumn::make('privacy_status')
                    ->label('Privacy')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => ucfirst($state))
                    ->color(fn (string $state): string => YoutubePrivacy::tryFrom($state)?->color() ?? 'gray'),
                TextColumn::make('views')->badge()->color('info')->sortable(),
                TextColumn::make('likes')->badge()->color('success')->sortable(),
                TextColumn::make('comments')->badge()->color('gray')->sortable(),
                TextColumn::make('published_at')
                    ->label('Published')
                    ->since()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('synced_at')
                    ->label('Analytics')
                    ->since()
                    ->placeholder('Never synced'),
            ])
            ->filters([
                SelectFilter::make('privacy_status')->options(YoutubePrivacy::options()),
            ])
            ->headerActions([
                Action::make('syncAnalytics')
                    ->label('Sync Analytics')
                    ->icon('heroicon-o-chart-bar')
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(function (): void {
                        YoutubeAccount::query()
                            ->get()
                            ->each(fn (YoutubeAccount $account) => SyncYoutubeAnalyticsJob::dispatch($account->id));

                        Notification::make()->title('Analytics sync queued for all channels.')->success()->send();
                    }),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Watch')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('gray')
                    ->url(fn (YoutubeUpload $record): ?string => $record->youtube_url)
                    ->visible(fn (YoutubeUpload $record): bool => filled($record->youtube_url))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('published_at', 'desc');
    }
}
