<?php

namespace Tests\Feature;

use hexa_core\AI\Models\AiTransaction;
use hexa_core\Models\Setting;
use hexa_package_openai\Services\WhisperService;
use Illuminate\Support\Facades\Artisan;
use hexa_core\Security\Http\OutboundHttpRequest;
use hexa_core\Security\Http\OutboundHttpResponse;
use hexa_core\Security\Http\OutboundUrlGuard;
use hexa_core\Security\Http\SafeOutboundHttpClient;
use Tests\TestCase;

class WhisperTransactionLoggingTest extends TestCase
{
    /** @var list<OutboundHttpRequest> */
    private array $requests = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->requireInstalledPackage('hexawebsystems/laravel-hexa-package-openai', WhisperService::class);
        Artisan::call('migrate:fresh', ['--database' => 'sqlite', '--force' => true]);
        Setting::setValue('openai_api_key', 'openai-test-key');
    }

    public function test_transcription_logs_duration_and_provider_estimated_cost(): void
    {
        $this->fixture([
            'task' => 'transcribe',
            'language' => 'english',
            'duration' => 30.0,
            'text' => 'A short test transcript.',
            'usage' => ['type' => 'duration', 'seconds' => 30],
        ], 200, ['x-request-id' => 'openai-transcription-1']);

        $result = app(WhisperService::class)->transcribeFromData('test audio bytes', 'recording.webm');

        $this->assertTrue($result['success']);
        $this->assertCount(1, $this->requests);
        $request = $this->requests[0];
        $this->assertSame('https://api.openai.com/v1/audio/transcriptions', $request->target->url);
        $this->assertSame('Bearer openai-test-key', $request->headers['Authorization']);
        $this->assertStringStartsWith('multipart/form-data; boundary=', $request->headers['Content-Type']);
        $this->assertStringContainsString('name="model"', $request->body);
        $this->assertStringContainsString('name="response_format"', $request->body);
        $this->assertStringContainsString('name="file"; filename="recording.webm"', $request->body);
        $this->assertStringContainsString('test audio bytes', $request->body);
        $this->assertSame(30, $request->timeoutSeconds);
        $transaction = AiTransaction::query()->sole();
        $this->assertSame('succeeded', $transaction->status);
        $this->assertSame('openai-transcription-1', $transaction->provider_request_id);
        $this->assertSame('whisper-1', $transaction->model);
        $this->assertSame('provider_estimated', $transaction->cost_status);
        $this->assertSame('0.0030000000', $transaction->total_cost_usd);
        $this->assertSame(30, $transaction->usage['audio_duration_seconds']);
        $this->assertSame(16, $transaction->request_metadata['audio_bytes']);
    }

    public function test_failed_transcription_logs_provider_error(): void
    {
        $this->fixture([
            'error' => [
                'type' => 'invalid_request_error',
                'code' => 'invalid_audio',
                'message' => 'Invalid audio file.',
            ],
        ], 400, ['x-request-id' => 'openai-transcription-2']);

        $result = app(WhisperService::class)->transcribeFromData('invalid audio', 'recording.webm');

        $this->assertFalse($result['success']);
        $transaction = AiTransaction::query()->sole();
        $this->assertSame('failed', $transaction->status);
        $this->assertSame(400, $transaction->http_status);
        $this->assertSame('invalid_request_error', $transaction->error_type);
        $this->assertSame('invalid_audio', $transaction->error_code);
    }

    /** Supplies offline provider responses while retaining the guarded request for assertions. */
    private function fixture(array $payload, int $status, array $headers): void
    {
        $this->app->instance(SafeOutboundHttpClient::class, new SafeOutboundHttpClient(
            new OutboundUrlGuard(static fn (): array => ['93.184.216.34']),
            function (OutboundHttpRequest $request) use ($payload, $status, $headers): OutboundHttpResponse {
                $this->requests[] = $request;

                return new OutboundHttpResponse($status, $headers, json_encode($payload, JSON_THROW_ON_ERROR));
            },
        ));
    }
}
