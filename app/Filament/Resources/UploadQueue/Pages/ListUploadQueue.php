<?php

declare(strict_types=1);

namespace App\Filament\Resources\UploadQueue\Pages;

use App\Filament\Resources\UploadQueue\UploadQueueResource;
use Filament\Resources\Pages\ListRecords;

class ListUploadQueue extends ListRecords
{
    protected static string $resource = UploadQueueResource::class;
}
