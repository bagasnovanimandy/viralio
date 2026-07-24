<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\SettingsRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class YoutubeOAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_connect_requires_configuration(): void
    {
        $user = User::factory()->create();

        // No client id/secret configured → redirect back with a message.
        $this->actingAs($user)
            ->get(route('oauth.youtube.connect'))
            ->assertRedirect();
    }

    public function test_connect_redirects_to_google_when_configured(): void
    {
        $settings = app(SettingsRepositoryInterface::class);
        $settings->set('youtube.client_id', 'client-abc.apps.googleusercontent.com', 'youtube');
        $settings->set('youtube.client_secret', Crypt::encryptString('secret'), 'youtube');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('oauth.youtube.connect'));

        $response->assertRedirect();
        $this->assertStringContainsString('accounts.google.com', $response->headers->get('Location'));
    }

    public function test_callback_rejects_an_invalid_state(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['youtube_oauth_state' => ['value' => 'expected', 'user_id' => $user->id]])
            ->get(route('oauth.youtube.callback', ['state' => 'tampered', 'code' => 'xyz']))
            ->assertRedirect();

        $this->assertSame(0, YoutubeAccount::query()->count());
    }

    public function test_callback_handles_user_denial(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('oauth.youtube.callback', ['error' => 'access_denied']))
            ->assertRedirect();

        $this->assertSame(0, YoutubeAccount::query()->count());
    }
}
