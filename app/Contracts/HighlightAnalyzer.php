<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\HighlightData;
use App\DTO\TranscriptData;

interface HighlightAnalyzer
{
    /**
     * Analyze a transcript and return scored highlight candidates.
     *
     * @return list<HighlightData>
     */
    public function analyze(TranscriptData $transcript, int $maxClips): array;
}
