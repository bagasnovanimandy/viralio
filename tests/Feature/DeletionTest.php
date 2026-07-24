<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ClipStatus;
use App\Models\GeneratedClip;
use App\Models\Video;
use App\Support\StoragePaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeletionTest extends TestCase
{
    use RefreshDatabase;

    private function makeClip(Video $video): GeneratedClip
    {
        return $video->clips()->create([
            'title' => 'Clip',
            'score' => 90,
            'status' => ClipStatus::Completed,
            'video_path' => StoragePaths::clipFinal($video->id, 1),
            'thumbnail_path' => StoragePaths::thumbnail($video->id, 1),
            'subtitle_path' => StoragePaths::subtitle($video->id, 1),
        ]);
    }

    public function test_deleting_a_clip_removes_its_files_and_row(): void
    {
        Storage::fake(config('viralio.disk'));
        $disk = Storage::disk(config('viralio.disk'));

        $video = Video::factory()->create();
        $clip = $this->makeClip($video);
        $disk->put($clip->video_path, 'x');
        $disk->put($clip->thumbnail_path, 'x');
        $disk->put($clip->subtitle_path, 'x');

        $clip->delete();

        $disk->assertMissing($clip->video_path);
        $disk->assertMissing($clip->thumbnail_path);
        $disk->assertMissing($clip->subtitle_path);
        $this->assertDatabaseMissing('generated_clips', ['id' => $clip->id]);
    }

    public function test_deleting_a_video_removes_all_files_and_cascades_to_clips(): void
    {
        Storage::fake(config('viralio.disk'));
        $disk = Storage::disk(config('viralio.disk'));

        $video = Video::factory()->create();
        $clip = $this->makeClip($video);

        $disk->put(StoragePaths::source($video->id), 'x');
        $disk->put(StoragePaths::audio($video->id), 'x');
        $disk->put($clip->video_path, 'x');
        $disk->put($clip->thumbnail_path, 'x');

        $video->delete();

        $disk->assertMissing(StoragePaths::source($video->id));
        $disk->assertMissing(StoragePaths::audio($video->id));
        $disk->assertMissing($clip->video_path);
        $this->assertDatabaseMissing('videos', ['id' => $video->id]);
        $this->assertDatabaseMissing('generated_clips', ['id' => $clip->id]);
    }
}
