<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Filament\Resources\Videos\VideoResource;
use App\Services\Storage\StorageCleaner;
use App\Support\Bytes;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListVideos extends ListRecords
{
    protected static string $resource = VideoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pruneStorage')
                ->label('Clean Storage')
                ->icon('heroicon-o-trash')
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading('Clean orphaned storage')
                ->modalDescription('Permanently delete media files whose videos/clips no longer exist in the database. This cannot be undone.')
                ->action(function (): void {
                    $stats = app(StorageCleaner::class)->prune();

                    Notification::make()
                        ->title('Storage cleaned')
                        ->body(sprintf(
                            'Freed %s (%d director%s, %d file%s).',
                            Bytes::human($stats['bytes']),
                            $stats['directories'],
                            $stats['directories'] === 1 ? 'y' : 'ies',
                            $stats['files'],
                            $stats['files'] === 1 ? '' : 's',
                        ))
                        ->success()
                        ->send();
                }),
            CreateAction::make(),
        ];
    }
}
