<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\GeminiClientContract;
use App\Models\ApiKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeminiTokenTrackingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_tokens_and_usage_from_gemini_response(): void
    {
        $key = ApiKey::query()->create([
            'name' => 'Gemini',
            'provider' => 'gemini',
            'key' => 'test-gemini-key',
            'is_active' => true,
        ]);

        Http::fake([
            '*generateContent*' => Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => '{"ok":true}']]],
                ]],
                'usageMetadata' => [
                    'promptTokenCount' => 1200,
                    'candidatesTokenCount' => 300,
                    'thoughtsTokenCount' => 50,
                ],
            ]),
        ]);

        $result = app(GeminiClientContract::class)->generateJson('hello');

        $this->assertSame(['ok' => true], $result);

        $key->refresh();
        $this->assertSame(1, $key->usage_count);
        $this->assertSame(1200, $key->prompt_tokens);
        // candidates (300) + thoughts (50) count as output.
        $this->assertSame(350, $key->completion_tokens);
    }
}
