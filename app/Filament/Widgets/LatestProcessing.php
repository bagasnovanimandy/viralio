<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\VideoStatus;
use App\Filament\Resources\Videos\VideoResource;
use App\Models\Video;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestProcessing extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected ?string $pollingInterval = '10s';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Latest Processing')
            ->query(Video::query()->latest()->limit(8))
            ->columns([
                TextColumn::make('title')->limit(35)->placeholder('Pending…'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (VideoStatus $state): string => $state->label())
                    ->color(fn (VideoStatus $state): string => $state->color()),
                TextColumn::make('created_at')->since(),
            ])
            ->recordUrl(fn (Video $record): string => VideoResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
