<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\ReframeException;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use App\Services\Reframe\SpeakerAwareReframer;
use App\Support\ProcessRunner;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class SpeakerAwareReframerTest extends TestCase
{
    use RefreshDatabase;

    private function reframer(ProcessRunner $runner): SpeakerAwareReframer
    {
        return new SpeakerAwareReframer($runner, app(SettingsRepositoryInterface::class));
    }

    public function test_it_invokes_the_python_tool_and_returns_the_vertical_path(): void
    {
        Storage::fake(config('viralio.disk'));
        $out = 'clips/1/5_vertical.mp4';
        $outAbs = Storage::disk(config('viralio.disk'))->path($out);

        $result = Mockery::mock(ProcessResult::class);
        $result->shouldReceive('exitCode')->andReturn(0);
        $result->shouldReceive('output')->andReturn('{"fallback":false}');
        $result->shouldReceive('errorOutput')->andReturn('');

        $captured = null;
        $runner = Mockery::mock(ProcessRunner::class);
        $runner->shouldReceive('run')->once()->andReturnUsing(function (array $cmd) use (&$captured, $outAbs, $result): ProcessResult {
            $captured = $cmd;
            @mkdir(dirname($outAbs), 0775, true);
            touch($outAbs); // simulate the tool producing the file

            return $result;
        });

        $path = $this->reframer($runner)->reframe('clips/1/5_raw.mp4', $out, '1080x1920');

        $this->assertSame($out, $path);
        $this->assertContains('--width', $captured);
        $this->assertContains('1080', $captured);
        $this->assertContains('1920', $captured);
        $this->assertContains($outAbs, $captured);
    }

    public function test_it_throws_when_the_tool_fails(): void
    {
        Storage::fake(config('viralio.disk'));

        $result = Mockery::mock(ProcessResult::class);
        $result->shouldReceive('exitCode')->andReturn(10);
        $result->shouldReceive('output')->andReturn('{"fallback":true,"reason":"no_faces"}');
        $result->shouldReceive('errorOutput')->andReturn('no faces');

        $runner = Mockery::mock(ProcessRunner::class);
        $runner->shouldReceive('run')->once()->andReturn($result);

        $this->expectException(ReframeException::class);

        $this->reframer($runner)->reframe('clips/1/5_raw.mp4', 'clips/1/5_vertical.mp4', '1080x1920');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
