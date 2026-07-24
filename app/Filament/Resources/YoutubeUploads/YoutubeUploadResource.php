<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeUploads;

use App\Filament\Resources\YoutubeUploads\Pages\ListYoutubeUploads;
use App\Filament\Resources\YoutubeUploads\Tables\YoutubeUploadsTable;
use App\Models\YoutubeUpload;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class YoutubeUploadResource extends Resource
{
    protected static ?string $model = YoutubeUpload::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = 'YouTube';

    protected static ?string $navigationLabel = 'Upload History';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return YoutubeUploadsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYoutubeUploads::route('/'),
        ];
    }
}
