<?php

declare(strict_types=1);

namespace App\Services\Highlight;

use App\DTO\HighlightData;
use App\DTO\TranscriptSegmentData;

/**
 * Snaps AI-chosen clip boundaries to the transcript's speech segments so a clip
 * always begins and ends on a complete phrase — never cutting a word in half.
 *
 * - start → the start of the first segment still being spoken at (or after) the
 *   chosen start, so the clip opens on a full sentence and skips leading silence.
 * - end   → the end of the last segment that had started by the chosen end, so
 *   the clip finishes the sentence and trims trailing silence.
 */
final class HighlightAligner
{
    /**
     * @param  list<TranscriptSegmentData>  $segments
     */
    public function align(HighlightData $highlight, array $segments): HighlightData
    {
        if ($segments === []) {
            return $highlight;
        }

        // Segments in chronological order.
        usort($segments, fn (TranscriptSegmentData $a, TranscriptSegmentData $b): int => $a->start <=> $b->start);

        $start = $this->snapStart($highlight->startSeconds, $segments);
        $end = $this->snapEnd($highlight->endSeconds, $segments);

        if ($end <= $start) {
            return $highlight; // couldn't produce a sane window; leave as-is
        }

        return $highlight->withTimes($start, $end);
    }

    /**
     * @param  list<TranscriptSegmentData>  $segments
     */
    private function snapStart(int $start, array $segments): int
    {
        foreach ($segments as $segment) {
            // First segment still ongoing at/after the chosen start.
            if ($segment->end > $start) {
                return (int) floor($segment->start);
            }
        }

        return $start;
    }

    /**
     * @param  list<TranscriptSegmentData>  $segments
     */
    private function snapEnd(int $end, array $segments): int
    {
        $snapped = $end;

        foreach ($segments as $segment) {
            // Last segment that had begun before the chosen end.
            if ($segment->start < $end) {
                $snapped = (int) ceil($segment->end);
            } else {
                break;
            }
        }

        return $snapped;
    }
}
