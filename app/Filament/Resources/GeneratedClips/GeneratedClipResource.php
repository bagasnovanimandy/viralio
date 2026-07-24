<?php

declare(strict_types=1);

namespace App\Filament\Resources\GeneratedClips;

use App\Filament\Resources\GeneratedClips\Pages\ListGeneratedClips;
use App\Filament\Resources\GeneratedClips\Tables\GeneratedClipsTable;
use App\Models\GeneratedClip;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GeneratedClipResource extends Resource
{
    protected static ?string $model = GeneratedClip::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?string $navigationLabel = 'Generated Clips';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return GeneratedClipsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGeneratedClips::route('/'),
        ];
    }
}
