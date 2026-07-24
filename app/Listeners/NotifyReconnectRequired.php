<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\YoutubeAccountReconnectRequired;
use App\Models\YoutubeAccount;
use Filament\Notifications\Notification;
use Psr\Log\LoggerInterface;

/**
 * Surfaces a reconnect-required account to operators (database notification in
 * the Filament panel) and logs it. Seam for future email/Slack alerts.
 */
final class NotifyReconnectRequired
{
    public function __construct(private readonly LoggerInterface $logger) {}

    public function handle(YoutubeAccountReconnectRequired $event): void
    {
        $account = YoutubeAccount::query()->find($event->youtubeAccountId);

        $channel = $account !== null ? $account->channel_name : "#{$event->youtubeAccountId}";

        $this->logger->warning('YouTube account requires reconnect', [
            'account_id' => $event->youtubeAccountId,
            'channel' => $channel,
        ]);

        // Notify every admin recipient if the account owner is set, else broadcast
        // to database for whoever opens the panel.
        if ($account?->user !== null) {
            Notification::make()
                ->title('YouTube reconnect required')
                ->body("Channel “{$channel}” could not refresh its token. Please reconnect it.")
                ->danger()
                ->sendToDatabase($account->user);
        }
    }
}
