<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\VideoStatus;
use App\Models\ApiKey;
use App\Models\GeneratedClip;
use App\Models\Video;
use App\Services\Cost\ApiCostEstimator;
use App\Support\Time;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Storage;

class StatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '15s';

    protected function getStats(): array
    {
        $videos = Video::query()->count();
        $clips = GeneratedClip::query()->count();

        $activeQueue = Video::query()
            ->whereNotIn('status', [VideoStatus::Completed->value, VideoStatus::Failed->value, VideoStatus::Pending->value])
            ->count();

        $avgProcessing = (int) round((float) Video::query()
            ->whereNotNull('processing_started_at')
            ->whereNotNull('processing_completed_at')
            ->get()
            ->avg(fn (Video $v): ?int => $v->processingSeconds()));

        $apiUsage = (int) ApiKey::query()->sum('usage_count');
        $cost = app(ApiCostEstimator::class)->total();

        return [
            Stat::make('Videos', (string) $videos)
                ->description('Total submitted')
                ->color('primary'),
            Stat::make('Clips', (string) $clips)
                ->description('Generated shorts')
                ->color('success'),
            Stat::make('Active Processing', (string) $activeQueue)
                ->description('In the pipeline now')
                ->color($activeQueue > 0 ? 'warning' : 'gray'),
            Stat::make('Avg Processing', Time::humanize($avgProcessing))
                ->description('Per video')
                ->color('info'),
            Stat::make('Storage Used', $this->humanStorage())
                ->description('On the clips disk')
                ->color('gray'),
            Stat::make('API Usage', (string) $apiUsage)
                ->description('Gemini requests')
                ->color('gray'),
            Stat::make('Est. API Cost', $cost->usdLabel())
                ->description($cost->idrLabel())
                ->color('warning'),
        ];
    }

    private function humanStorage(): string
    {
        try {
            $disk = Storage::disk(config('viralio.disk'));
            $bytes = collect($disk->allFiles(config('viralio.paths.clips')))
                ->sum(fn (string $file): int => $disk->size($file));
        } catch (\Throwable) {
            $bytes = 0;
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $value = (float) $bytes;

        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return sprintf('%.1f %s', $value, $units[$i]);
    }
}
