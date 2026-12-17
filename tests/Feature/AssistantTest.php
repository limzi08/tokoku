<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesShopData;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase, MakesShopData;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.key' => 'test-key']);
        Http::preventStrayRequests();   // tes gagal bila ada panggilan nyasar ke internet sungguhan
    }

    public function test_assistant_runs_tool_and_returns_final_answer(): void
    {
        $this->makeProduct(['name' => 'Mouse Gaming Tes', 'price' => 189000, 'stock' => 5]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                // Putaran 1: model meminta tool
                ->push([
                    'candidates' => [['content' => ['role' => 'model', 'parts' => [
                        ['functionCall' => ['name' => 'search_products', 'args' => ['query' => 'mouse']]],
                    ]]]],
                    'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
                ])
                // Putaran 2: model menjawab berdasarkan hasil tool
                ->push([
                    'candidates' => [['content' => ['role' => 'model', 'parts' => [
                        ['text' => 'Ada Mouse Gaming Tes seharga Rp 189.000.'],
                    ]]]],
                    'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 5],
                ]),
        ]);

        $this->postJson(route('assistant.chat'), ['message' => 'cari mouse'])
            ->assertOk()
            ->assertJson(['reply' => 'Ada Mouse Gaming Tes seharga Rp 189.000.']);

        Http::assertSentCount(2);

        // Permintaan kedua harus membawa hasil tool dari database kita
        Http::assertSent(fn ($request) =>
            str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), 'functionResponse')
            && str_contains(json_encode($request->data(), JSON_UNESCAPED_UNICODE), 'Mouse Gaming Tes'));

        $this->assertDatabaseHas('ai_chat_logs', [
            'role' => 'assistant', 'input_tokens' => 20, 'output_tokens' => 10,
        ]);
    }

    public function test_api_failure_returns_friendly_message(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => 'boom'], 500)]);

        $this->postJson(route('assistant.chat'), ['message' => 'halo'])
            ->assertStatus(503)
            ->assertJsonFragment(['reply' => 'Maaf, asisten sedang tidak tersedia. Kamu tetap bisa belanja lewat katalog ya.']);
    }

    public function test_too_long_message_is_rejected(): void
    {
        $this->postJson(route('assistant.chat'), ['message' => str_repeat('a', 501)])
            ->assertStatus(422);
    }
}