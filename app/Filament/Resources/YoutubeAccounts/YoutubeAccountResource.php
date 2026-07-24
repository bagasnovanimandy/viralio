<?php

declare(strict_types=1);

namespace App\Filament\Resources\YoutubeAccounts;

use App\Filament\Resources\YoutubeAccounts\Pages\ListYoutubeAccounts;
use App\Filament\Resources\YoutubeAccounts\Tables\YoutubeAccountsTable;
use App\Models\YoutubeAccount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class YoutubeAccountResource extends Resource
{
    protected static ?string $model = YoutubeAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'YouTube';

    protected static ?string $navigationLabel = 'Connected Accounts';

    protected static ?string $recordTitleAttribute = 'channel_name';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return YoutubeAccountsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        // Accounts are only ever created through the OAuth connect flow.
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListYoutubeAccounts::route('/'),
        ];
    }
}
