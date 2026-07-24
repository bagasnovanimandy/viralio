<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\YoutubeUrl;
use PHPUnit\Framework\TestCase;

class YoutubeUrlTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: ?string}>
     */
    public static function urls(): array
    {
        return [
            'watch' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'shorts' => ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'with params' => ['https://www.youtube.com/watch?list=abc&v=dQw4w9WgXcQ&t=10', 'dQw4w9WgXcQ'],
            'invalid' => ['https://vimeo.com/12345', null],
            'garbage' => ['not a url', null],
        ];
    }

    /**
     * @dataProvider urls
     */
    public function test_it_extracts_the_video_id(string $url, ?string $expected): void
    {
        $this->assertSame($expected, YoutubeUrl::extractId($url));
        $this->assertSame($expected !== null, YoutubeUrl::isValid($url));
    }
}
