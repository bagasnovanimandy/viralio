<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\TranscriptionProvider;
use App\Exceptions\TranscriptionException;
use App\Services\Transcription\WhisperTranscription;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class WhisperTranscriptionTest extends TestCase
{
    private function fakeAudio(): string
    {
        Storage::fake(config('viralio.disk'));
        Storage::disk(config('viralio.disk'))->put('audio/1/audio.mp3', 'AUDIO');

        return 'audio/1/audio.mp3';
    }

    public function test_it_parses_whisper_json_into_transcript_data(): void
    {
        $path = $this->fakeAudio();

        $json = json_encode([
            'language' => 'id',
            'text' => 'halo dunia apa kabar',
            'segments' => [
                ['start' => 0.0, 'end' => 1.2, 'text' => 'halo dunia'],
                ['start' => 1.2, 'end' => 2.5, 'text' => 'apa kabar'],
            ],
        ]);

        $result = Mockery::mock(ProcessResult::class);
        $result->shouldReceive('exitCode')->andReturn(0);
        $result->shouldReceive('output')->andReturn("some log\n{$json}");
        $result->shouldReceive('errorOutput')->andReturn('');

        $runner = Mockery::mock(ProcessRunner::class);
        $captured = null;
        $runner->shouldReceive('run')->once()->andReturnUsing(function (array $cmd) use (&$captured, $result): ProcessResult {
            $captured = $cmd;

            return $result;
        });

        $transcript = (new WhisperTranscription($runner))->transcribe($path);

        $this->assertSame('halo dunia apa kabar', $transcript->text);
        $this->assertSame('id', $transcript->language);
        $this->assertCount(2, $transcript->segments);
        $this->assertSame(1.2, $transcript->segments[1]->start);
        $this->assertSame(TranscriptionProvider::Whisper, $transcript->provider);
        $this->assertContains('--model', $captured);
    }

    public function test_it_throws_when_the_tool_fails(): void
    {
        $path = $this->fakeAudio();

        $result = Mockery::mock(ProcessResult::class);
        $result->shouldReceive('exitCode')->andReturn(1);
        $result->shouldReceive('output')->andReturn('');
        $result->shouldReceive('errorOutput')->andReturn('boom');

        $runner = Mockery::mock(ProcessRunner::class);
        $runner->shouldReceive('run')->once()->andReturn($result);

        $this->expectException(TranscriptionException::class);

        (new WhisperTranscription($runner))->transcribe($path);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
