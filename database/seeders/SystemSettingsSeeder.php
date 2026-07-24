<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->defaults() as $group => $settings) {
            foreach ($settings as $key => $value) {
                SystemSetting::query()->firstOrCreate(
                    ['key' => $key],
                    ['group' => $group, 'value' => $value],
                );
            }
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function defaults(): array
    {
        return [
            'gemini' => [
                'gemini.model' => config('viralio.gemini.model'),
            ],
            'binaries' => [
                'binaries.ffmpeg' => config('viralio.binaries.ffmpeg'),
                'binaries.ffprobe' => config('viralio.binaries.ffprobe'),
                'binaries.yt_dlp' => config('viralio.binaries.yt_dlp'),
            ],
            'storage' => [
                'storage.disk' => config('viralio.disk'),
            ],
            'clips' => [
                'clips.min_duration' => config('viralio.clips.min_duration'),
                'clips.target_duration' => config('viralio.clips.target_duration'),
                'clips.max_duration' => config('viralio.clips.max_duration'),
                'clips.max_count' => config('viralio.clips.max_count'),
                'clips.resolution' => config('viralio.clips.resolution'),
            ],
            'subtitles' => [
                'subtitles.font' => config('viralio.subtitles.font'),
                'subtitles.font_size' => config('viralio.subtitles.font_size'),
                'subtitles.outline' => config('viralio.subtitles.outline'),
            ],
            'queue' => [
                'queue.tries' => config('viralio.queue.tries'),
                'queue.backoff' => config('viralio.queue.backoff'),
                'queue.timeout' => config('viralio.queue.timeout'),
            ],
            'transcription' => [
                'transcription.driver' => config('viralio.transcription.driver'),
            ],
            'reframe' => [
                'reframe.enabled' => config('viralio.reframe.enabled'),
                'reframe.analysis_fps' => config('viralio.reframe.analysis_fps'),
            ],
        ];
    }
}
