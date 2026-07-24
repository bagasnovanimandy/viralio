<?php

declare(strict_types=1);

namespace App\Filament\Resources\GeneratedClips\Pages;

use App\Filament\Resources\GeneratedClips\GeneratedClipResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGeneratedClips extends ListRecords
{
    protected static string $resource = GeneratedClipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
