<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\TranscriptionInterface;
use App\Contracts\VideoProcessor;
use App\Models\ApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class GeminiFilesTranscriptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApiKey::query()->create([
            'name' => 'Test',
            'provider' => 'gemini',
            'key' => 'test-key',
            'is_active' => true,
        ]);

        Storage::fake(config('viralio.disk'));
    }

    /**
     * Fake the Files API happy path: start → upload(PROCESSING) → poll(ACTIVE) →
     * generateContent returns the given transcript JSON payloads in sequence.
     *
     * @param  list<array<string, mixed>>  $transcripts
     */
    private function fakeGemini(array $transcripts): void
    {
        $generate = array_map(
            fn (array $t) => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => json_encode($t)]]],
                ]],
            ], 200),
            $transcripts,
        );

        Http::fake([
            '*/upload/v1beta/files' => Http::response('', 200, ['X-Goog-Upload-URL' => 'https://upload.example/s']),
            'https://upload.example/s' => Http::response([
                'file' => ['name' => 'files/x', 'uri' => 'https://files.example/x', 'state' => 'ACTIVE'],
            ], 200),
            '*generateContent*' => Http::sequence($generate),
        ]);
    }

    public function test_it_transcribes_a_short_clip_in_one_request(): void
    {
        Storage::disk(config('viralio.disk'))->put('audio/1/audio.mp3', 'AUDIO');

        $processor = Mockery::mock(VideoProcessor::class);
        $processor->shouldReceive('durationOf')->andReturn(120.0); // shorter than chunk size
        $processor->shouldNotReceive('splitAudio');
        $this->app->instance(VideoProcessor::class, $processor);

        $this->fakeGemini([[
            'language' => 'id',
            'text' => 'halo dunia',
            'segments' => [['start' => 0, 'end' => 2, 'text' => 'halo dunia']],
        ]]);

        $transcript = app(TranscriptionInterface::class)->transcribe('audio/1/audio.mp3');

        $this->assertSame('halo dunia', $transcript->text);
        $this->assertSame('id', $transcript->language);
        $this->assertCount(1, $transcript->segments);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generateContent')
            && data_get($request->data(), 'contents.0.parts.1.file_data.file_uri') === 'https://files.example/x');
    }

    public function test_it_chunks_long_audio_and_merges_with_time_offsets(): void
    {
        $disk = Storage::disk(config('viralio.disk'));
        $disk->put('audio/1/audio.mp3', 'LONGAUDIO');
        $disk->put('audio/1/chunks/chunk_000.mp3', 'A');
        $disk->put('audio/1/chunks/chunk_001.mp3', 'B');

        $chunkSeconds = (int) config('viralio.transcription.chunk_seconds', 600);

        $processor = Mockery::mock(VideoProcessor::class);
        // Whole audio is longer than one chunk (triggers split); each chunk is one chunk long.
        $processor->shouldReceive('durationOf')->with('audio/1/audio.mp3')->andReturn((float) ($chunkSeconds * 2));
        $processor->shouldReceive('durationOf')->with('audio/1/chunks/chunk_000.mp3')->andReturn((float) $chunkSeconds);
        $processor->shouldReceive('durationOf')->with('audio/1/chunks/chunk_001.mp3')->andReturn((float) $chunkSeconds);
        $processor->shouldReceive('splitAudio')->once()
            ->andReturn(['audio/1/chunks/chunk_000.mp3', 'audio/1/chunks/chunk_001.mp3']);
        $this->app->instance(VideoProcessor::class, $processor);

        $this->fakeGemini([
            ['language' => 'id', 'text' => 'bagian satu', 'segments' => [['start' => 5, 'end' => 8, 'text' => 'bagian satu']]],
            ['language' => 'id', 'text' => 'bagian dua', 'segments' => [['start' => 3, 'end' => 6, 'text' => 'bagian dua']]],
        ]);

        $transcript = app(TranscriptionInterface::class)->transcribe('audio/1/audio.mp3');

        $this->assertSame('bagian satu bagian dua', $transcript->text);
        $this->assertCount(2, $transcript->segments);

        // Second chunk's segment must be shifted by one chunk length.
        $this->assertSame(5.0, $transcript->segments[0]->start);
        $this->assertSame((float) ($chunkSeconds + 3), $transcript->segments[1]->start);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
