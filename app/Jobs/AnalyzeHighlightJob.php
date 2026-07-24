<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\HighlightAnalyzer;
use App\DTO\TranscriptData;
use App\DTO\TranscriptSegmentData;
use App\Enums\ProcessingStep;
use App\Enums\TranscriptionProvider;
use App\Enums\VideoStatus;
use App\Exceptions\GeminiException;
use App\Models\Video;
use App\Repositories\Contracts\ClipRepositoryInterface;
use App\Repositories\Contracts\HighlightRepositoryInterface;
use App\Services\Highlight\HighlightAligner;
use App\Services\Logging\ProcessingLogger;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Throwable;

final class AnalyzeHighlightJob extends VideoPipelineJob
{
    protected function step(): ProcessingStep
    {
        return ProcessingStep::Analyze;
    }

    protected function runningStatus(): ?VideoStatus
    {
        return VideoStatus::Analyzing;
    }

    public function handle(
        HighlightAnalyzer $analyzer,
        HighlightAligner $aligner,
        HighlightRepositoryInterface $highlights,
        ClipRepositoryInterface $clips,
        ProcessingLogger $logger,
    ): void {
        $this->process($logger, function (Video $video) use ($analyzer, $aligner, $highlights, $clips, $logger): void {
            $transcript = $this->transcriptFor($video);

            $maxClips = (int) config('viralio.clips.max_count');
            $results = $analyzer->analyze($transcript, $maxClips);

            // Snap every clip to whole speech segments so no word is cut mid-sentence.
            $results = array_map(
                fn ($highlight) => $aligner->align($highlight, $transcript->segments),
                $results,
            );

            $logger->info($video, $this->step(), 'Highlights identified', ['count' => count($results)]);

            $saved = $highlights->syncForVideo($video, $results);

            // Fan out clip generation as a batch of per-clip chains, then finish.
            $video->status = VideoStatus::GeneratingClips;
            $video->save();

            $chains = $saved
                ->map(fn ($highlight) => $clips->createPendingFromHighlight($video, $highlight))
                ->map(fn ($clip): array => [
                    new GenerateClipJob($clip->id),
                    new GenerateSubtitleJob($clip->id),
                    new GenerateThumbnailJob($clip->id),
                ])
                ->all();

            $videoId = $video->id;

            Bus::batch($chains)
                ->name("clips:video:{$videoId}")
                ->allowFailures()
                ->then(fn (Batch $batch) => FinishVideoJob::dispatch($videoId))
                ->catch(fn (Batch $batch, Throwable $e) => FinishVideoJob::dispatch($videoId))
                ->onQueue(config('viralio.queue.name'))
                ->dispatch();
        });
    }

    private function transcriptFor(Video $video): TranscriptData
    {
        $transcript = $video->transcript;

        if ($transcript === null || blank($transcript->text)) {
            throw GeminiException::because('Cannot analyze highlights: transcript is missing.', ['video' => $video->id]);
        }

        $segments = array_map(
            static fn (array $segment): TranscriptSegmentData => TranscriptSegmentData::fromArray($segment),
            $transcript->segments ?? [],
        );

        return new TranscriptData(
            text: $transcript->text,
            segments: $segments,
            language: $transcript->language,
            provider: TranscriptionProvider::tryFrom((string) $transcript->provider) ?? TranscriptionProvider::Gemini,
        );
    }
}
