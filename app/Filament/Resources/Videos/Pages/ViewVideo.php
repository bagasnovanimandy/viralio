<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Actions\Video\RegenerateHighlightAction;
use App\Actions\Video\StartProcessingAction;
use App\Enums\VideoStatus;
use App\Filament\Actions\UploadClipToYoutubeAction;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\Video;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewVideo extends ViewRecord
{
    protected static string $resource = VideoResource::class;

    /**
     * "Upload to YouTube" action, mounted per clip from the Clips tab via
     * mountAction('uploadToYoutube', { clip: <id> }).
     */
    public function uploadToYoutubeAction(): Action
    {
        return UploadClipToYoutubeAction::make();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->modalDescription('This permanently deletes the video, its clips, and all files. This cannot be undone.'),
            Action::make('reprocess')
                ->label('Reprocess')
                ->icon('heroicon-o-arrow-path-rounded-square')
                ->color('primary')
                ->requiresConfirmation()
                ->modalDescription('Re-run the full pipeline for this video from the download step.')
                ->visible(fn (Video $record): bool => in_array($record->status, [VideoStatus::Failed, VideoStatus::Completed], true))
                ->action(function (Video $record): void {
                    app(StartProcessingAction::class)->execute($record);

                    Notification::make()
                        ->title('Reprocessing started — download queued.')
                        ->success()
                        ->send();
                }),
            Action::make('regenerateHighlights')
                ->label('Regenerate Highlights')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (Video $record): bool => $record->transcript()->exists())
                ->action(function (Video $record): void {
                    app(RegenerateHighlightAction::class)->execute($record);

                    Notification::make()
                        ->title('Re-analyzing highlights…')
                        ->success()
                        ->send();
                }),
        ];
    }
}
