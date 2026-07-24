<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\YoutubeTokenRefresher;
use App\Contracts\YoutubeUploader;
use App\Models\YoutubeAccount;

/**
 * Deletes a video from YouTube (takedown). Decoupled from the DB row so the
 * caller decides whether to also remove the local upload record.
 */
final class DeleteYoutubeVideoJob extends UploadPipelineJob
{
    public function __construct(
        public readonly int $youtubeAccountId,
        public readonly string $youtubeVideoId,
    ) {
        parent::__construct();
    }

    public function handle(YoutubeTokenRefresher $tokens, YoutubeUploader $uploader): void
    {
        $account = YoutubeAccount::query()->find($this->youtubeAccountId);

        if ($account === null) {
            return;
        }

        $account = $tokens->ensureFresh($account);
        $uploader->delete($account, $this->youtubeVideoId);
    }
}
