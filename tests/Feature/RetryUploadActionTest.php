<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Youtube\RetryUploadAction;
use App\Enums\UploadStatus;
use App\Jobs\UploadYoutubeVideoJob;
use App\Models\UploadJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RetryUploadActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_requeues_the_same_job_without_creating_a_new_one(): void
    {
        Queue::fake();

        $job = UploadJob::factory()->failed()->create(['progress' => 40]);

        $result = app(RetryUploadAction::class)->execute($job);

        $this->assertSame(1, UploadJob::query()->count());
        $this->assertSame(UploadStatus::Waiting, $result->status);
        $this->assertSame(0, $result->progress);
        $this->assertNull($result->error_message);

        Queue::assertPushed(UploadYoutubeVideoJob::class, fn (UploadYoutubeVideoJob $j): bool => $j->uploadJobId === $job->id);
    }
}
