<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Time;
use PHPUnit\Framework\TestCase;

class TimeTest extends TestCase
{
    public function test_it_converts_timestamps_to_seconds(): void
    {
        $this->assertSame(260, Time::toSeconds('00:04:20'));
        $this->assertSame(90, Time::toSeconds('01:30'));
        $this->assertSame(5, Time::toSeconds('00:00:05.4'));
    }

    public function test_it_converts_seconds_to_timestamp(): void
    {
        $this->assertSame('00:04:20', Time::toTimestamp(260));
        $this->assertSame('01:00:00', Time::toTimestamp(3600));
    }

    public function test_it_humanizes_durations(): void
    {
        $this->assertSame('—', Time::humanize(null));
        $this->assertSame('45s', Time::humanize(45));
        $this->assertSame('2m 5s', Time::humanize(125));
        $this->assertSame('3m', Time::humanize(180));
    }
}
