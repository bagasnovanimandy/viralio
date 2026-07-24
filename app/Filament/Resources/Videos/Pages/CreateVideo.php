<?php

declare(strict_types=1);

namespace App\Filament\Resources\Videos\Pages;

use App\Actions\Video\CreateVideoAction;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\Video;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateVideo extends CreateRecord
{
    protected static string $resource = VideoResource::class;

    /**
     * Delegate creation to the domain action so the processing pipeline is
     * dispatched exactly as it is from the API.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(CreateVideoAction::class)->execute(
            (string) $data['youtube_url'],
            auth()->id(),
        );
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Video queued — processing has started.';
    }

    protected function getRedirectUrl(): string
    {
        /** @var Video $record */
        $record = $this->record;

        return VideoResource::getUrl('view', ['record' => $record]);
    }
}
