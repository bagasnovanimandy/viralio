<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTO\TranscriptSegmentData;
use App\Services\Subtitle\SubtitleGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubtitleGeneratorTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_a_styled_ass_clamped_to_the_clip_window(): void
    {
        Storage::fake(config('viralio.disk'));

        $segments = [
            new TranscriptSegmentData(0, 5, 'intro before the clip'),
            new TranscriptSegmentData(20, 24, 'inside the clip window'),
            new TranscriptSegmentData(40, 45, 'after the clip'),
        ];

        $path = app(SubtitleGenerator::class)->generateForClip($segments, 18, 30, 'subtitles/1/1.ass');

        $this->assertSame('subtitles/1/1.ass', $path);
        Storage::disk(config('viralio.disk'))->assertExists($path);

        $contents = Storage::disk(config('viralio.disk'))->get($path);
        $this->assertStringContainsString('[V4+ Styles]', $contents);
        $this->assertStringContainsString('Style: Default', $contents);
        $this->assertStringContainsString('Dialogue:', $contents);

        // Uppercased and clamped to the window.
        $this->assertStringContainsString('INSIDE THE CLIP WINDOW', $contents);
        $this->assertStringNotContainsString('INTRO BEFORE', $contents);

        // Rebased to clip start (20 - 18 = 2s) in ASS time.
        $this->assertStringContainsString('0:00:02.00,0:00:06.00', $contents);
    }

    public function test_it_returns_null_when_no_segments_overlap(): void
    {
        Storage::fake(config('viralio.disk'));

        $segments = [new TranscriptSegmentData(0, 5, 'far away')];

        $path = app(SubtitleGenerator::class)->generateForClip($segments, 100, 120, 'subtitles/1/2.ass');

        $this->assertNull($path);
    }

    public function test_it_splits_long_text_into_short_single_line_cues(): void
    {
        Storage::fake(config('viralio.disk'));

        $long = 'this is a fairly long spoken sentence that would definitely wrap onto two lines if left whole';
        $segments = [new TranscriptSegmentData(0, 8, $long)];

        $path = app(SubtitleGenerator::class)->generateForClip($segments, 0, 10, 'subtitles/1/3.ass');
        $contents = Storage::disk(config('viralio.disk'))->get($path);

        $dialogues = collect(explode("\n", $contents))
            ->filter(fn (string $l): bool => str_starts_with($l, 'Dialogue:'))
            ->values();

        // The long sentence must become more than one cue…
        $this->assertGreaterThan(1, $dialogues->count());

        // …and every cue must be short enough to stay on a single line.
        foreach ($dialogues as $line) {
            $text = substr($line, strpos($line, ',,0,0,0,,') + strlen(',,0,0,0,,'));
            $this->assertLessThanOrEqual(30, mb_strlen($text), "Cue too long: {$text}");
        }
    }
}
