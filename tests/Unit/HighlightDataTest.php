<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\DTO\HighlightData;
use PHPUnit\Framework\TestCase;

class HighlightDataTest extends TestCase
{
    public function test_it_maps_a_gemini_clip_payload(): void
    {
        $highlight = HighlightData::fromGemini([
            'title' => 'Rahasia Omzet Naik',
            'reason' => 'Hook sangat kuat',
            'start' => '00:04:20',
            'end' => '00:04:39',
            'score' => 98,
            'confidence' => 91,
            'category' => 'Motivation',
            'hook_summary' => 'Bold claim about revenue',
            'scores' => [
                'hook' => 30,
                'emotion' => 20,
                'curiosity' => 18,
                'education' => 15,
                'entertainment' => 8,
                'shareability' => 7,
            ],
        ]);

        $this->assertSame('Rahasia Omzet Naik', $highlight->title);
        $this->assertSame(260, $highlight->startSeconds);
        $this->assertSame(279, $highlight->endSeconds);
        $this->assertSame(19, $highlight->durationSeconds());
        $this->assertSame(98, $highlight->score);
        $this->assertSame(30, $highlight->hook);
        $this->assertSame(7, $highlight->shareability);
        $this->assertSame('Motivation', $highlight->category);
        $this->assertSame(91, $highlight->confidence);
        $this->assertSame('Bold claim about revenue', $highlight->hookSummary);
    }

    public function test_it_falls_back_to_defaults_for_missing_fields(): void
    {
        $highlight = HighlightData::fromGemini(['start' => '00:00:00', 'end' => '00:00:10']);

        $this->assertSame('Untitled Clip', $highlight->title);
        $this->assertSame(0, $highlight->score);
        $this->assertSame(10, $highlight->durationSeconds());
    }
}
