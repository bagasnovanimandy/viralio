<?php

declare(strict_types=1);

namespace App\Filament\Resources\UploadQueue;

use App\Filament\Resources\UploadQueue\Pages\ListUploadQueue;
use App\Filament\Resources\UploadQueue\Tables\UploadQueueTable;
use App\Models\UploadJob;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class UploadQueueResource extends Resource
{
    protected static ?string $model = UploadJob::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'YouTube';

    protected static ?string $navigationLabel = 'Upload Queue';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return UploadQueueTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUploadQueue::route('/'),
        ];
    }
}
