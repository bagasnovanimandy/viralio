<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClipStatus;
use App\Models\Video;
use App\Services\Storage\StorageCleaner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageCleanerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_removes_orphaned_directories_and_files_but_keeps_valid_ones(): void
    {
        Storage::fake(config('viralio.disk'));
        $disk = Storage::disk(config('viralio.disk'));

        $video = Video::factory()->create();
        $clip = $video->clips()->create(['title' => 'Clip', 'score' => 90, 'status' => ClipStatus::Completed]);

        // Valid files (must survive).
        $disk->put("videos/{$video->id}/source.mp4", 'keep');
        $disk->put("clips/{$video->id}/{$clip->id}.mp4", 'keep');

        // Orphan: no video with id 999.
        $disk->put('videos/999/source.mp4', 'orphan');
        $disk->put('audio/999/audio.mp3', 'orphan');

        // Orphan clip file (clip 777 does not exist) inside a surviving video.
        $disk->put("clips/{$video->id}/777_raw.mp4", 'orphan');

        $stats = app(StorageCleaner::class)->prune();

        $disk->assertMissing('videos/999/source.mp4');
        $disk->assertMissing('audio/999/audio.mp3');
        $disk->assertMissing("clips/{$video->id}/777_raw.mp4");

        $disk->assertExists("videos/{$video->id}/source.mp4");
        $disk->assertExists("clips/{$video->id}/{$clip->id}.mp4");

        $this->assertSame(2, $stats['directories']);
        $this->assertSame(3, $stats['files']);
        $this->assertGreaterThan(0, $stats['bytes']);
    }

    public function test_dry_run_reports_without_deleting(): void
    {
        Storage::fake(config('viralio.disk'));
        $disk = Storage::disk(config('viralio.disk'));

        $disk->put('videos/999/source.mp4', 'orphan');

        $stats = app(StorageCleaner::class)->prune(dryRun: true);

        $disk->assertExists('videos/999/source.mp4');
        $this->assertSame(1, $stats['directories']);
    }
}
