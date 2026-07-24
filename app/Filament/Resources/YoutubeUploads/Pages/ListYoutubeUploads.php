<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeUploads\Pages;

use App\Filament\Resources\YoutubeUploads\YoutubeUploadResource;
use Filament\Resources\Pages\ListRecords;

class ListYoutubeUploads extends ListRecords
{
    protected static string $resource = YoutubeUploadResource::class;
}
