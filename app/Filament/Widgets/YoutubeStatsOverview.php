<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\UploadStatus;
use App\Enums\YoutubeAccountStatus;
use App\Models\UploadJob;
use App\Models\YoutubeAccount;
use App\Models\YoutubeUpload;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class YoutubeStatsOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $connected = YoutubeAccount::query()
            ->where('status', YoutubeAccountStatus::Connected->value)
            ->count();

        $reconnect = YoutubeAccount::query()
            ->where('status', YoutubeAccountStatus::ReconnectRequired->value)
            ->count();

        $uploadsToday = UploadJob::query()->whereDate('created_at', today())->count();

        $publishedToday = UploadJob::query()
            ->where('status', UploadStatus::Published->value)
            ->whereDate('published_at', today())
            ->count();

        $failed = UploadJob::query()->where('status', UploadStatus::Failed->value)->count();

        $queue = UploadJob::query()
            ->whereIn('status', array_map(fn (UploadStatus $s): string => $s->value, UploadStatus::active()))
            ->count();

        $totalVideos = YoutubeUpload::query()->whereNotNull('youtube_video_id')->count();
        $totalViews = (int) YoutubeUpload::query()->sum('views');

        return [
            Stat::make('Connected Channels', (string) $connected)
                ->description($reconnect > 0 ? "{$reconnect} need reconnect" : 'All healthy')
                ->color($reconnect > 0 ? 'danger' : 'success'),
            Stat::make("Today's Uploads", (string) $uploadsToday)
                ->description('Queued today')
                ->color('primary'),
            Stat::make('Published Today', (string) $publishedToday)
                ->description('Live on YouTube')
                ->color('success'),
            Stat::make('Failed', (string) $failed)
                ->description('Need attention')
                ->color($failed > 0 ? 'danger' : 'gray'),
            Stat::make('In Queue', (string) $queue)
                ->description('Waiting / uploading')
                ->color($queue > 0 ? 'warning' : 'gray'),
            Stat::make('Total Videos', (string) $totalVideos)
                ->description(number_format($totalViews).' total views')
                ->color('info'),
        ];
    }
}
