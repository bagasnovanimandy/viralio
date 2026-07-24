<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Videos\VideoResource;
use App\Models\Video;
use App\Support\Time;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class TopVideos extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top Videos')
            ->query(
                Video::query()
                    ->withCount('clips')
                    ->whereHas('clips')
                    ->orderByDesc('clips_count')
                    ->limit(5)
            )
            ->columns([
                TextColumn::make('title')->limit(40)->placeholder('—'),
                TextColumn::make('clips_count')->label('Clips')->badge()->color('success'),
                TextColumn::make('duration')->label('Length')->formatStateUsing(fn (?int $s): string => Time::humanize($s)),
            ])
            ->recordUrl(fn (Video $record): string => VideoResource::getUrl('view', ['record' => $record]))
            ->paginated(false);
    }
}
