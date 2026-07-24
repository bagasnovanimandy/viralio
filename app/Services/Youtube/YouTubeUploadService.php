<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Contracts\YoutubeUploader;
use App\DTO\YoutubeUploadRequestData;
use App\DTO\YoutubeUploadResultData;
use App\Exceptions\YoutubeApiException;
use App\Models\GeneratedClip;
use App\Models\YoutubeAccount;
use Google\Http\MediaFileUpload;
use Google\Service\YouTube;
use Google\Service\YouTube\Video;
use Google\Service\YouTube\VideoSnippet;
use Google\Service\YouTube\VideoStatus;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Resumable, chunked upload of a rendered clip to YouTube. Streams the file from
 * the storage disk (works for local and S3) so nothing buffers fully in memory,
 * and reports progress per chunk.
 */
final class YouTubeUploadService implements YoutubeUploader
{
    public function __construct(
        private readonly GoogleClientFactory $clients,
        private readonly YouTubeConfig $config,
    ) {}

    public function upload(
        YoutubeAccount $account,
        GeneratedClip $clip,
        YoutubeUploadRequestData $request,
        ?callable $onProgress = null,
    ): YoutubeUploadResultData {
        $disk = Storage::disk(config('viralio.disk'));
        $path = $clip->video_path;

        if ($path === null || ! $disk->exists($path)) {
            throw YoutubeApiException::missingSource(['clip' => $clip->id, 'path' => $path]);
        }

        $fileSize = (int) $disk->size($path);
        $client = $this->clients->forAccount($account);

        // Defer execution so the insert returns a request object we can chunk.
        $client->setDefer(true);

        try {
            $video = $this->buildVideoResource($request);
            $youtube = new YouTube($client);
            $insertRequest = $youtube->videos->insert('snippet,status', $video);

            $media = new MediaFileUpload(
                $client,
                $insertRequest,
                'video/*',
                '',
                true,
                $this->config->chunkSize(),
            );
            $media->setFileSize($fileSize);

            $completed = $this->streamChunks($media, $disk->readStream($path), $fileSize, $onProgress);
        } catch (YoutubeApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw YoutubeApiException::fromGoogleException($e);
        } finally {
            $client->setDefer(false);
        }

        $videoId = is_array($completed) ? ($completed['id'] ?? null) : $completed->getId();

        if (blank($videoId)) {
            throw YoutubeApiException::uploadFailed('YouTube did not return a video id after upload.', context: ['clip' => $clip->id]);
        }

        return YoutubeUploadResultData::forVideoId((string) $videoId, $request->privacy);
    }

    public function delete(YoutubeAccount $account, string $youtubeVideoId): void
    {
        $client = $this->clients->forAccount($account);

        try {
            (new YouTube($client))->videos->delete($youtubeVideoId);
        } catch (Throwable $e) {
            throw YoutubeApiException::fromGoogleException($e);
        }
    }

    private function buildVideoResource(YoutubeUploadRequestData $request): Video
    {
        $snippet = new VideoSnippet;
        $snippet->setTitle($request->title);
        $snippet->setDescription((string) $request->description);
        $snippet->setTags($request->tags);
        $snippet->setCategoryId($request->category);

        $status = new VideoStatus;
        $status->setPrivacyStatus($request->privacy);

        $video = new Video;
        $video->setSnippet($snippet);
        $video->setStatus($status);

        return $video;
    }

    /**
     * Feed the file to YouTube one chunk at a time, reporting progress.
     *
     * @param  resource|false  $handle
     * @param  callable(int):void|null  $onProgress
     * @return array<string, mixed>|Video The completed video once the last chunk lands.
     */
    private function streamChunks(MediaFileUpload $media, mixed $handle, int $fileSize, ?callable $onProgress): array|Video
    {
        if (! is_resource($handle)) {
            throw YoutubeApiException::missingSource(['reason' => 'unreadable_stream']);
        }

        $chunkSize = $this->config->chunkSize();
        $status = false;

        try {
            while ($status === false && ! feof($handle)) {
                $chunk = $this->readChunk($handle, $chunkSize);
                $status = $media->nextChunk($chunk);

                if ($onProgress !== null && $fileSize > 0) {
                    $onProgress((int) min(99, floor($media->getProgress() / $fileSize * 100)));
                }
            }
        } finally {
            fclose($handle);
        }

        return $status;
    }

    /**
     * @param  resource  $handle
     */
    private function readChunk(mixed $handle, int $chunkSize): string
    {
        $chunk = '';
        $remaining = $chunkSize;

        // fread can return short reads on streams; loop until the chunk is full.
        while ($remaining > 0 && ! feof($handle)) {
            $read = fread($handle, $remaining);

            if ($read === false) {
                break;
            }

            $chunk .= $read;
            $remaining -= strlen($read);
        }

        return $chunk;
    }
}
