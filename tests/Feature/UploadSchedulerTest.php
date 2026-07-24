<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Youtube\CreateUploadJobAction;
use App\DTO\YoutubeUploadRequestData;
use App\Enums\ClipStatus;
use App\Enums\UploadStatus;
use App\Enums\YoutubeAccountStatus;
use App\Exceptions\YoutubeApiException;
use App\Jobs\UploadYoutubeVideoJob;
use App\Models\GeneratedClip;
use App\Models\YoutubeAccount;
use App\Services\Youtube\UploadSchedulerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UploadSchedulerTest extends TestCase
{
    use RefreshDatabase;

    private function request(): YoutubeUploadRequestData
    {
        return new YoutubeUploadRequestData(
            title: 'My Short',
            description: 'desc',
            tags: ['a', 'b'],
            category: '22',
            privacy: 'private',
        );
    }

    public function test_it_creates_a_job_with_a_metadata_draft_and_queues_it(): void
    {
        Queue::fake();

        $clip = GeneratedClip::factory()->create(['status' => ClipStatus::Completed, 'video_path' => 'clips/1/1.mp4']);
        $account = YoutubeAccount::factory()->create();

        $job = app(UploadSchedulerService::class)->schedule($clip, $account, $this->request());

        $this->assertSame(UploadStatus::Waiting, $job->status);
        $this->assertNull($job->scheduled_at);
        $this->assertSame('My Short', $job->upload->title);
        $this->assertSame(['a', 'b'], $job->upload->tags);

        Queue::assertPushed(UploadYoutubeVideoJob::class, fn (UploadYoutubeVideoJob $j): bool => $j->uploadJobId === $job->id);
    }

    public function test_a_future_schedule_delays_the_job(): void
    {
        Queue::fake();

        $clip = GeneratedClip::factory()->create();
        $account = YoutubeAccount::factory()->create();
        $when = now()->addDay();

        $job = app(UploadSchedulerService::class)->schedule($clip, $account, $this->request(), $when);

        $this->assertNotNull($job->scheduled_at);
        Queue::assertPushed(UploadYoutubeVideoJob::class, fn (UploadYoutubeVideoJob $j): bool => $j->delay !== null);
    }

    public function test_action_rejects_a_non_completed_clip(): void
    {
        Queue::fake();

        $clip = GeneratedClip::factory()->create(['status' => ClipStatus::Processing]);
        $account = YoutubeAccount::factory()->create();

        $this->expectException(YoutubeApiException::class);

        app(CreateUploadJobAction::class)->execute($clip, $account, $this->request());
    }

    public function test_action_rejects_a_reconnect_required_account(): void
    {
        Queue::fake();

        $clip = GeneratedClip::factory()->create(['status' => ClipStatus::Completed, 'video_path' => 'clips/1/1.mp4']);
        $account = YoutubeAccount::factory()->create(['status' => YoutubeAccountStatus::ReconnectRequired]);

        $this->expectException(YoutubeApiException::class);

        app(CreateUploadJobAction::class)->execute($clip, $account, $this->request());
    }
}
