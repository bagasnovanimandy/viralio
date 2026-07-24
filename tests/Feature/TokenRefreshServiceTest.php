<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\YoutubeTokenRefresher;
use App\Enums\YoutubeAccountStatus;
use App\Events\YoutubeAccountReconnectRequired;
use App\Exceptions\YoutubeApiException;
use App\Models\YoutubeAccount;
use App\Repositories\Contracts\YoutubeAccountRepositoryInterface;
use App\Services\Youtube\GoogleClientFactory;
use App\Services\Youtube\TokenRefreshService;
use Google\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Mockery;
use Tests\TestCase;

class TokenRefreshServiceTest extends TestCase
{
    use RefreshDatabase;

    private function service(GoogleClientFactory $factory): TokenRefreshService
    {
        return new TokenRefreshService($factory, app(YoutubeAccountRepositoryInterface::class));
    }

    public function test_it_leaves_a_valid_token_untouched(): void
    {
        $account = YoutubeAccount::factory()->create(['expires_at' => now()->addHour()]);

        $factory = Mockery::mock(GoogleClientFactory::class);
        $factory->shouldNotReceive('forAccount');

        $result = $this->service($factory)->ensureFresh($account);

        $this->assertSame($account->id, $result->id);
    }

    public function test_it_refreshes_an_expired_token(): void
    {
        $account = YoutubeAccount::factory()->expired()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andReturn([
                'access_token' => 'fresh-token',
                'expires_in' => 3600,
                'created' => now()->timestamp,
            ]);

        $factory = Mockery::mock(GoogleClientFactory::class);
        $factory->shouldReceive('forAccount')->once()->andReturn($client);

        $result = $this->service($factory)->ensureFresh($account->fresh());

        $this->assertFalse($result->isExpired());
        $this->assertSame('fresh-token', $result->access_token);
    }

    public function test_it_flags_reconnect_when_refresh_fails(): void
    {
        Event::fake([YoutubeAccountReconnectRequired::class]);

        $account = YoutubeAccount::factory()->expired()->create();

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('fetchAccessTokenWithRefreshToken')
            ->once()
            ->andReturn(['error' => 'invalid_grant']);

        $factory = Mockery::mock(GoogleClientFactory::class);
        $factory->shouldReceive('forAccount')->once()->andReturn($client);

        $this->expectException(YoutubeApiException::class);

        try {
            $this->service($factory)->ensureFresh($account->fresh());
        } finally {
            $this->assertSame(YoutubeAccountStatus::ReconnectRequired, $account->fresh()->status);
            Event::assertDispatched(YoutubeAccountReconnectRequired::class);
        }
    }

    public function test_the_bound_implementation_is_the_service(): void
    {
        $this->assertInstanceOf(TokenRefreshService::class, app(YoutubeTokenRefresher::class));
    }
}
