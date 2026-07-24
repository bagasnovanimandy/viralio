<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Filament\Resources\YoutubeAccounts\YoutubeAccountResource;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use App\Services\Youtube\YouTubeChannelService;
use App\Services\Youtube\YouTubeConfig;
use App\Services\Youtube\YouTubeOAuthService;
use Filament\Notifications\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Throwable;

/**
 * Google OAuth2 authorization-code flow for linking a YouTube channel.
 *
 * `connect` builds the consent URL with a signed CSRF `state`; `callback`
 * validates that state, exchanges the code, reads the channel, and persists the
 * account — then returns to the Filament resource with a notification.
 */
final class YouTubeOAuthController extends Controller
{
    private const STATE_KEY = 'youtube_oauth_state';

    public function connect(Request $request, YouTubeConfig $config, YouTubeOAuthService $oauth): RedirectResponse
    {
        if (! $config->isConfigured()) {
            return $this->back('YouTube OAuth is not configured. Set the Client ID and Secret in Settings first.', danger: true);
        }

        // Bind the OAuth state to this session + user to defeat CSRF / mix-ups.
        $state = Str::random(40);
        $request->session()->put(self::STATE_KEY, [
            'value' => $state,
            'user_id' => $request->user()?->getAuthIdentifier(),
        ]);

        return redirect()->away($oauth->buildAuthUrl($state));
    }

    public function callback(
        Request $request,
        YouTubeOAuthService $oauth,
        YouTubeChannelService $channels,
        YoutubeAccountRepositoryInterface $accounts,
    ): RedirectResponse {
        if ($request->filled('error')) {
            return $this->back('YouTube connection was cancelled.', danger: true);
        }

        $stored = (array) $request->session()->pull(self::STATE_KEY, []);

        if (blank($stored) || ! hash_equals((string) ($stored['value'] ?? ''), (string) $request->query('state'))) {
            return $this->back('Invalid OAuth state. Please try connecting again.', danger: true);
        }

        $code = (string) $request->query('code');

        if (blank($code)) {
            return $this->back('No authorization code returned by Google.', danger: true);
        }

        try {
            $token = $oauth->exchangeCode($code);
            $channel = $channels->fetchOwnChannel($token);
            $account = $accounts->upsertFromOAuth($channel, $token, $stored['user_id'] ?? $request->user()?->getAuthIdentifier());
        } catch (Throwable $e) {
            report($e);

            return $this->back('Could not connect the YouTube channel: '.$e->getMessage(), danger: true);
        }

        Notification::make()
            ->title("Connected “{$account->channel_name}”")
            ->success()
            ->send();

        return redirect()->to(YoutubeAccountResource::getUrl('index'));
    }

    private function back(string $message, bool $danger = false): RedirectResponse
    {
        $notification = Notification::make()->title($message);
        $danger ? $notification->danger() : $notification->success();
        $notification->send();

        return redirect()->to(YoutubeAccountResource::getUrl('index'));
    }
}
