<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTO\HighlightData;
use App\DTO\TranscriptSegmentData;
use App\Services\Highlight\HighlightAligner;
use App\Support\Time;
use PHPUnit\Framework\TestCase;

class HighlightAlignerTest extends TestCase
{
    /**
     * @return list<TranscriptSegmentData>
     */
    private function segments(): array
    {
        return [
            new TranscriptSegmentData(0, 3, 'a'),
            new TranscriptSegmentData(3, 7, 'b'),
            new TranscriptSegmentData(7, 12, 'c'),
            new TranscriptSegmentData(15, 20, 'd'),
        ];
    }

    private function highlight(int $start, int $end): HighlightData
    {
        return HighlightData::fromGemini([
            'title' => 'Clip',
            'start' => Time::toTimestamp($start),
            'end' => Time::toTimestamp($end),
            'score' => 90,
        ]);
    }

    public function test_it_snaps_boundaries_to_whole_segments(): void
    {
        // Chosen [4, 9] lands mid-sentence at both ends.
        $result = (new HighlightAligner)->align($this->highlight(4, 9), $this->segments());

        // start snaps back to the sentence being spoken at 4 (segment b -> 3),
        // end snaps forward to finish the sentence spanning 9 (segment c -> 12).
        $this->assertSame(3, $result->startSeconds);
        $this->assertSame(12, $result->endSeconds);
        $this->assertSame('00:00:03', $result->startTime);
        $this->assertSame('00:00:12', $result->endTime);
    }

    public function test_start_in_a_silence_gap_skips_to_next_segment(): void
    {
        $segments = [new TranscriptSegmentData(0, 3, 'a'), new TranscriptSegmentData(10, 15, 'b')];

        $result = (new HighlightAligner)->align($this->highlight(5, 12), $segments);

        $this->assertSame(10, $result->startSeconds); // skip the silence
        $this->assertSame(15, $result->endSeconds);   // finish the sentence
    }

    public function test_it_returns_unchanged_without_segments(): void
    {
        $highlight = $this->highlight(4, 9);

        $result = (new HighlightAligner)->align($highlight, []);

        $this->assertSame(4, $result->startSeconds);
        $this->assertSame(9, $result->endSeconds);
    }
}
