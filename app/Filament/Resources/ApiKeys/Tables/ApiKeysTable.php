<?php

declare(strict_types=1);

namespace App\Filament\Resources\ApiKeys\Tables;

use App\Models\ApiKey;
use App\Services\Cost\ApiCostEstimator;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class ApiKeysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('provider')->badge(),
                TextColumn::make('masked')
                    ->label('Key')
                    ->getStateUsing(fn (ApiKey $record): string => $record->masked()),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('usage_count')->label('Requests')->badge()->color('info'),
                TextColumn::make('tokens')
                    ->label('Tokens (in / out)')
                    ->state(fn (ApiKey $record): string => Number::abbreviate($record->prompt_tokens, maxPrecision: 1)
                        .' / '.Number::abbreviate($record->completion_tokens, maxPrecision: 1)),
                TextColumn::make('est_cost')
                    ->label('Est. Cost')
                    ->state(fn (ApiKey $record): string => app(ApiCostEstimator::class)->forKey($record)->usdLabel())
                    ->description(fn (ApiKey $record): string => app(ApiCostEstimator::class)->forKey($record)->idrLabel())
                    ->weight('bold')
                    ->color('warning'),
                TextColumn::make('last_used_at')->since()->placeholder('Never'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
