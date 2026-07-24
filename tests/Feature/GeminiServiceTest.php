<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\GeminiClientContract;
use App\DTO\TranscriptData;
use App\DTO\TranscriptSegmentData;
use App\Enums\TranscriptionProvider;
use App\Exceptions\GeminiException;
use App\Services\Gemini\GeminiService;
use Mockery;
use Tests\TestCase;

class GeminiServiceTest extends TestCase
{
    private function transcript(): TranscriptData
    {
        return new TranscriptData(
            text: 'hello world this is a test transcript',
            segments: [new TranscriptSegmentData(0, 10, 'hello world')],
            language: 'en',
            provider: TranscriptionProvider::Gemini,
        );
    }

    public function test_it_parses_and_sorts_highlights(): void
    {
        $client = Mockery::mock(GeminiClientContract::class);
        $client->shouldReceive('generateJson')->once()->andReturn([
            'clips' => [
                ['title' => 'Lower', 'start' => '00:00:00', 'end' => '00:00:20', 'score' => 70],
                [
                    'title' => 'Higher', 'start' => '00:00:30', 'end' => '00:00:55', 'score' => 95,
                    'category' => 'Education', 'confidence' => 88, 'hook_summary' => 'a strong hook',
                ],
            ],
        ]);

        $highlights = (new GeminiService($client))->analyze($this->transcript(), 5);

        $this->assertCount(2, $highlights);
        $this->assertSame('Higher', $highlights[0]->title, 'Highest score should sort first');
        $this->assertSame(95, $highlights[0]->score);
        $this->assertSame('Education', $highlights[0]->category);
        $this->assertSame(88, $highlights[0]->confidence);
        $this->assertSame('a strong hook', $highlights[0]->hookSummary);
    }

    public function test_it_drops_clips_that_overlap_too_much(): void
    {
        $client = Mockery::mock(GeminiClientContract::class);
        $client->shouldReceive('generateJson')->once()->andReturn([
            'clips' => [
                ['title' => 'Best', 'start' => '00:00:00', 'end' => '00:00:30', 'score' => 95],
                // Overlaps 'Best' by ~83% -> must be dropped.
                ['title' => 'Dupe', 'start' => '00:00:05', 'end' => '00:00:35', 'score' => 80],
                ['title' => 'Separate', 'start' => '00:01:00', 'end' => '00:01:25', 'score' => 60],
            ],
        ]);

        $highlights = (new GeminiService($client))->analyze($this->transcript(), 5);

        $titles = array_map(fn ($h) => $h->title, $highlights);
        $this->assertSame(['Best', 'Separate'], $titles);
    }

    public function test_it_throws_when_no_clips_returned(): void
    {
        $client = Mockery::mock(GeminiClientContract::class);
        $client->shouldReceive('generateJson')->once()->andReturn(['clips' => []]);

        $this->expectException(GeminiException::class);

        (new GeminiService($client))->analyze($this->transcript(), 5);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
