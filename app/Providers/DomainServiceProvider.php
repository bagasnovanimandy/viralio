<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\GeminiClientContract;
use App\Contracts\HighlightAnalyzer;
use App\Contracts\Reframer;
use App\Contracts\TranscriptionInterface;
use App\Contracts\VideoProcessor;
use App\Contracts\YoutubeAnalyticsProvider;
use App\Contracts\YoutubeDownloader;
use App\Contracts\YoutubeTokenRefresher;
use App\Contracts\YoutubeUploader;
use App\Repositories\AnalyticsRepository;
use App\Repositories\ClipRepository;
use App\Repositories\Contracts\AnalyticsRepositoryInterface;
use App\Repositories\Contracts\ClipRepositoryInterface;
use App\Repositories\Contracts\HighlightRepositoryInterface;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Repositories\Contracts\UploadRepositoryInterface;
use App\Repositories\Contracts\VideoRepositoryInterface;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use App\Repositories\HighlightRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\UploadRepository;
use App\Repositories\VideoRepository;
use App\Repositories\YoutubeAccountRepository;
use App\Services\Ffmpeg\FfmpegService;
use App\Services\Gemini\GeminiClient;
use App\Services\Gemini\GeminiService;
use App\Services\Reframe\SpeakerAwareReframer;
use App\Services\Transcription\TranscriptionManager;
use App\Services\Youtube\TokenRefreshService;
use App\Services\Youtube\YouTubeAnalyticsService;
use App\Services\Youtube\YoutubeDownloaderService;
use App\Services\Youtube\YouTubeUploadService;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Support\DeferrableProvider;
use Illuminate\Support\ServiceProvider;

class DomainServiceProvider extends ServiceProvider implements DeferrableProvider
{
    /**
     * @var array<class-string, class-string>
     */
    private array $map = [
        SettingsRepositoryInterface::class => SettingsRepository::class,
        VideoRepositoryInterface::class => VideoRepository::class,
        HighlightRepositoryInterface::class => HighlightRepository::class,
        ClipRepositoryInterface::class => ClipRepository::class,
        YoutubeDownloader::class => YoutubeDownloaderService::class,
        VideoProcessor::class => FfmpegService::class,
        Reframer::class => SpeakerAwareReframer::class,
        GeminiClientContract::class => GeminiClient::class,
        HighlightAnalyzer::class => GeminiService::class,
        TranscriptionInterface::class => TranscriptionManager::class,
        YoutubeAccountRepositoryInterface::class => YoutubeAccountRepository::class,
        UploadRepositoryInterface::class => UploadRepository::class,
        AnalyticsRepositoryInterface::class => AnalyticsRepository::class,
        YoutubeTokenRefresher::class => TokenRefreshService::class,
        YoutubeUploader::class => YouTubeUploadService::class,
        YoutubeAnalyticsProvider::class => YouTubeAnalyticsService::class,
    ];

    public function register(): void
    {
        $this->app->singleton(SettingsRepositoryInterface::class, SettingsRepository::class);

        foreach ($this->map as $contract => $implementation) {
            if ($contract !== SettingsRepositoryInterface::class) {
                $this->app->bind($contract, $implementation);
            }
        }

        $this->app->bind(ProcessRunner::class, fn (): ProcessRunner => new ProcessRunner(
            (int) config('viralio.queue.timeout', 3600),
        ));
    }

    /**
     * @return list<class-string>
     */
    public function provides(): array
    {
        return [
            ...array_keys($this->map),
            ProcessRunner::class,
        ];
    }
}
