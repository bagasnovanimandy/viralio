<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\YoutubeTokenRefresher;
use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;

/**
 * Proactively refreshes a single account's access token. A refresh failure is
 * swallowed here (the account is already flagged ReconnectRequired inside the
 * refresher) so the scheduled sweep doesn't spam the failed-job table.
 */
final class RefreshYoutubeTokenJob extends UploadPipelineJob
{
    public function __construct(public readonly int $youtubeAccountId)
    {
        parent::__construct();
    }

    public function handle(YoutubeTokenRefresher $tokens): void
    {
        $account = YoutubeAccount::query()->find($this->youtubeAccountId);

        if ($account === null) {
            return;
        }

        try {
            $tokens->ensureFresh($account);
        } catch (YoutubeApiException) {
            // Already handled: status set to ReconnectRequired by the refresher.
        }
    }
}
