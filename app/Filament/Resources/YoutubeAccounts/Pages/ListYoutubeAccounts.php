<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeAccounts\Pages;

use App\Filament\Resources\YoutubeAccounts\YoutubeAccountResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListYoutubeAccounts extends ListRecords
{
    protected static string $resource = YoutubeAccountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('connect')
                ->label('Connect Account')
                ->icon('heroicon-o-plus')
                ->url(route('oauth.youtube.connect')),
        ];
    }
}
