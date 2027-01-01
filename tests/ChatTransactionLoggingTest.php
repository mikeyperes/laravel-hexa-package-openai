<?php

namespace hexa_package_openai\Tests;

use hexa_core\AI\Models\AiTransaction;
use hexa_core\Services\CredentialService;
use hexa_package_openai\Services\ChatService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/** Each OpenAI call leaves one record of its use and cost, also when it fails. */
final class ChatTransactionLoggingTest extends TestCase
{
    /** Prepares the tables and settings for one test. */
    protected function setUp(): void
    {
        parent::setUp();

        Artisan::call('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
    }

    /**
     * Summary: saves the test's OpenAI key where the package reads it.
     * Issue: the package moved its key to the encrypted credential store. The test still wrote the old plain setting, so
     * the package saw no key, made no call and logged no attempt.
     * Solution: save it through CredentialService, as the settings page does.
     */
    private function storeOpenAiKey(): void
    {
        app(CredentialService::class)->store('openai', 'api_key', 'sk-openai-test');
    }

    /** OpenAI success logs cached and reasoning token details. */
    public function test_openai_success_logs_cached_and_reasoning_token_details(): void
    {
        $this->storeOpenAiKey();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'id' => 'chatcmpl_1',
                'model' => 'gpt-4o-mini-2024-07-18',
                'choices' => [[
                    'message' => ['content' => 'Done.'],
                    'finish_reason' => 'stop',
                ]],
                'usage' => [
                    'prompt_tokens' => 1000,
                    'completion_tokens' => 200,
                    'total_tokens' => 1200,
                    'prompt_tokens_details' => ['cached_tokens' => 600, 'audio_tokens' => 0],
                    'completion_tokens_details' => ['reasoning_tokens' => 50, 'audio_tokens' => 0],
                ],
                'service_tier' => 'default',
            ], 200),
        ]);

        $result = app(ChatService::class)->chat('system', 'user', 'gpt-4o-mini');

        $this->assertTrue($result['success']);
        $this->assertSame(600, data_get($result, 'data.usage.prompt_tokens_details.cached_tokens'));

        $transaction = AiTransaction::query()->sole();
        $this->assertSame('succeeded', $transaction->status);
        $this->assertSame('hexawebsystems/laravel-hexa-package-openai', $transaction->provider_package);
        $this->assertSame(600, $transaction->cache_read_input_tokens);
        $this->assertSame(50, $transaction->reasoning_tokens);
        $this->assertSame('0.0002250000', $transaction->total_cost_usd);
    }

    /** OpenAI HTTP failure logs one failed attempt. */
    public function test_openai_http_failure_logs_one_failed_attempt(): void
    {
        $this->storeOpenAiKey();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => [
                    'type' => 'insufficient_quota',
                    'code' => 'insufficient_quota',
                    'message' => 'Quota exceeded.',
                ],
            ], 429),
        ]);

        $result = app(ChatService::class)->chat('system', 'user', 'gpt-4o-mini');

        $this->assertFalse($result['success']);
        $transaction = AiTransaction::query()->sole();
        $this->assertSame('failed', $transaction->status);
        $this->assertSame(429, $transaction->http_status);
        $this->assertSame('insufficient_quota', $transaction->error_type);
        $this->assertSame('missing_usage', $transaction->cost_status);
    }

    /** Calls go on when the database and fallback logger are unavailable. */
    public function test_calls_go_on_when_the_database_and_fallback_logger_are_unavailable(): void
    {
        $this->storeOpenAiKey();
        Schema::drop('ai_transactions');
        Log::shouldReceive('error')->atLeast()->once()->andThrow(new RuntimeException('Log sink unavailable.'));
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'id' => 'chatcmpl_fail_open',
                'model' => 'gpt-4o-mini',
                'choices' => [[
                    'message' => ['content' => 'Done.'],
                    'finish_reason' => 'stop',
                ]],
                'usage' => [
                    'prompt_tokens' => 10,
                    'completion_tokens' => 5,
                    'total_tokens' => 15,
                ],
            ], 200),
        ]);

        $result = app(ChatService::class)->chat('system', 'user', 'gpt-4o-mini');

        $this->assertTrue($result['success']);
        Http::assertSentCount(1);
    }
}
