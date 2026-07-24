<?php

declare(strict_types=1);

namespace App\Contracts;

use App\DTO\YoutubeUploadRequestData;
use App\DTO\YoutubeUploadResultData;
use App\Models\GeneratedClip;
use App\Models\YoutubeAccount;

interface YoutubeUploader
{
    /**
     * Upload a clip's rendered video to YouTube as a resumable, chunked upload.
     *
     * @param  callable(int):void|null  $onProgress  Receives 0-100 percent as chunks land.
     */
    public function upload(
        YoutubeAccount $account,
        GeneratedClip $clip,
        YoutubeUploadRequestData $request,
        ?callable $onProgress = null,
    ): YoutubeUploadResultData;

    /**
     * Remove a previously-uploaded video from YouTube.
     */
    public function delete(YoutubeAccount $account, string $youtubeVideoId): void;
}
