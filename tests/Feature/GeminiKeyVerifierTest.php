<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Gemini\GeminiKeyVerifier;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiKeyVerifierTest extends TestCase
{
    private function verifier(): GeminiKeyVerifier
    {
        return app(GeminiKeyVerifier::class);
    }

    public function test_it_accepts_a_key_google_approves(): void
    {
        Http::fake(['*/models' => Http::response(['models' => []], 200)]);

        $this->assertTrue($this->verifier()->verify('valid-key'));
    }

    public function test_it_rejects_a_key_google_denies(): void
    {
        Http::fake(['*/models' => Http::response(['error' => 'invalid'], 400)]);

        $this->assertFalse($this->verifier()->verify('bad-key'));
    }

    public function test_it_rejects_an_empty_key_without_calling_google(): void
    {
        Http::fake();

        $this->assertFalse($this->verifier()->verify('   '));

        Http::assertNothingSent();
    }

    public function test_it_does_not_block_on_a_transient_server_error(): void
    {
        Http::fake(['*/models' => Http::response('oops', 503)]);

        $this->assertTrue($this->verifier()->verify('some-key'));
    }
}
