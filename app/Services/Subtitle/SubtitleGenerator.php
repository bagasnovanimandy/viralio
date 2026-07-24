<?php

declare(strict_types=1);

namespace App\Services\Subtitle;

use App\DTO\TranscriptSegmentData;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Builds a styled ASS subtitle file for a single clip by clamping the video's
 * transcript segments to the clip window and rebasing their timestamps to zero.
 *
 * ASS (not SRT) is used so the caption size is defined in predictable pixels
 * (via PlayResX/Y) and the full style — font, colour, outline — travels with the
 * file instead of relying on ffmpeg's force_style.
 */
final class SubtitleGenerator
{
    public function __construct(private readonly SettingsRepositoryInterface $settings) {}

    /**
     * @param  list<TranscriptSegmentData>  $segments
     */
    public function generateForClip(array $segments, int $clipStart, int $clipEnd, string $destination): ?string
    {
        [$width, $height] = $this->resolution();
        $maxChars = $this->maxLineChars($width);
        $events = [];

        foreach ($segments as $segment) {
            if ($segment->end <= $clipStart || $segment->start >= $clipEnd) {
                continue;
            }

            $start = max(0.0, $segment->start - $clipStart);
            $end = min((float) ($clipEnd - $clipStart), $segment->end - $clipStart);
            $text = $this->sanitize($segment->text);

            if ($end <= $start || $text === '') {
                continue;
            }

            // Split long text into short, single-line cues; share the segment's
            // time across them proportional to their length.
            $lines = $this->splitIntoLines($text, $maxChars);
            $totalChars = max(1, array_sum(array_map('mb_strlen', $lines)));
            $duration = $end - $start;
            $consumed = 0;

            foreach ($lines as $line) {
                $lineStart = $start + $duration * ($consumed / $totalChars);
                $consumed += mb_strlen($line);
                $lineEnd = $start + $duration * ($consumed / $totalChars);

                if ($lineEnd <= $lineStart) {
                    continue;
                }

                $events[] = sprintf(
                    'Dialogue: 0,%s,%s,Default,,0,0,0,,%s',
                    $this->assTime($lineStart),
                    $this->assTime($lineEnd),
                    $line,
                );
            }
        }

        if ($events === []) {
            return null;
        }

        $this->disk()->put($destination, $this->header().implode("\n", $events)."\n");

        return $destination;
    }

    /**
     * Break text into single-line chunks of at most $maxChars, on word boundaries.
     *
     * @return list<string>
     */
    private function splitIntoLines(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";

            if ($current !== '' && mb_strlen($candidate) > $maxChars) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    /**
     * Characters that fit on one line, derived from the frame width and font
     * size so captions never wrap to a second line. `max_line_chars` overrides.
     */
    private function maxLineChars(int $width): int
    {
        $override = (int) config('viralio.subtitles.max_line_chars', 0);
        if ($override > 0) {
            return $override;
        }

        $fontSize = (int) $this->settings->get('subtitles.font_size', config('viralio.subtitles.font_size'));
        $usable = $width * 0.88; // side margins (~6% each)
        $charWidth = max(1.0, $fontSize * 0.46); // Bebas Neue is condensed

        return max(8, (int) floor($usable / $charWidth));
    }

    private function header(): string
    {
        [$width, $height] = $this->resolution();

        $style = sprintf(
            'Style: Default,%s,%d,%s,&H000000FF,%s,&H00000000,%d,0,0,0,100,100,0,0,1,%d,%d,%d,%d,%d,%d,1',
            $this->settings->get('subtitles.font', config('viralio.subtitles.font')),
            (int) $this->settings->get('subtitles.font_size', config('viralio.subtitles.font_size')),
            config('viralio.subtitles.primary_color'),
            config('viralio.subtitles.outline_color'),
            (int) config('viralio.subtitles.bold', 1),
            (int) $this->settings->get('subtitles.outline', config('viralio.subtitles.outline')),
            (int) config('viralio.subtitles.shadow', 1),
            (int) config('viralio.subtitles.alignment', 2),
            $this->marginH($width),
            $this->marginH($width),
            (int) $this->settings->get('subtitles.margin_v', config('viralio.subtitles.margin_v', 320)),
        );

        return <<<ASS
        [Script Info]
        ScriptType: v4.00+
        PlayResX: {$width}
        PlayResY: {$height}
        WrapStyle: 0
        ScaledBorderAndShadow: yes

        [V4+ Styles]
        Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding
        {$style}

        [Events]
        Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text

        ASS;
    }

    private function sanitize(string $text): string
    {
        // Collapse newlines/whitespace and strip ASS override braces.
        $text = trim((string) preg_replace('/\s+/', ' ', str_replace(['{', '}'], '', $text)));

        if ((bool) config('viralio.subtitles.uppercase', true)) {
            $text = mb_strtoupper($text);
        }

        return $text;
    }

    private function assTime(float $seconds): string
    {
        $cs = (int) round(max(0.0, $seconds) * 100);

        return sprintf(
            '%d:%02d:%02d.%02d',
            intdiv($cs, 360000),
            intdiv($cs % 360000, 6000),
            intdiv($cs % 6000, 100),
            $cs % 100,
        );
    }

    private function marginH(int $width): int
    {
        // ~6% side padding so long lines wrap within a safe area.
        return (int) round($width * 0.06);
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function resolution(): array
    {
        $parts = explode('x', strtolower((string) config('viralio.clips.resolution', '1080x1920')));
        $width = (int) $parts[0];
        $height = (int) ($parts[1] ?? 1920);

        return [$width > 0 ? $width : 1080, $height > 0 ? $height : 1920];
    }

    private function disk(): Filesystem
    {
        return Storage::disk(config('viralio.disk'));
    }
}
