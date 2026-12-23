<?php
// Reusable text-only OpenAI client with native usage receipts.
namespace hexa_package_openai\Api;

use hexa_core\AI\Services\AiExecutionModelPolicy;
use hexa_core\Security\Http\SafeOutboundHttpClient;
use hexa_core\Services\CredentialService;
use RuntimeException;

/** Provide chat without exposing provider secrets, tools or internal reasoning. */
final class ChatClient
{
    private const BASE = 'https://api.openai.com/v1';

    /** Read the same credential slot used by the provider's settings. */
    public function configured(): bool
    {
        return $this->key() !== '';
    }

    /** Resolve only this API's encrypted key and supported legacy storage. */
    private function key(): string
    {
        $keys = app(CredentialService::class);
        return trim((string) ($keys->get('openai', 'api_key') ?: app(\hexa_package_openai\Services\OpenAiApiService::class)->getApiKey() ?: $keys->get('chatgpt', 'api_key')));
    }

    /** Build native authentication headers without putting credentials in a URL. */
    private function headers(): array
    {
        $key = $this->key();
        if ($key === '') {
            throw new RuntimeException('missing_api_key');
        }
        return ['Authorization' => 'Bearer '.$key];
    }

    /** Return callable model identifiers as supplied by the provider. */
    public function models(): array
    {
        $r = app(SafeOutboundHttpClient::class)->request('GET', self::BASE.'/models', [
            'headers' => $this->headers(), 'timeout' => 20, 'max_redirects' => 0, 'https_only' => true,
        ]);
        if (!$r->successful()) {
            throw ProviderError::response($r->status,$r->body);
        }
        return array_values(array_filter(array_map(static fn ($row) => preg_replace('~^models/~', '', $row['id'] ?? $row['name'] ?? ''), $r->json()['data'] ?? [])));
    }

    /** Check access without generating a billable answer. */
    public function test(): array
    {
        try {
            $count = count($this->models());
            return ['success' => $count > 0, 'message' => "$count models available."];
        } catch (\Throwable) {
            return ['success' => false, 'message' => $this->configured() ? 'Connection failed.' : 'API key missing.'];
        }
    }

    /** Produce one native text vector and exact input token usage for any consumer. */
    public function embed(string $text, string $model): array
    {
        if (trim($text) === '' || !preg_match('/^[a-zA-Z0-9.-]+$/D',$model)) {
            throw new RuntimeException('invalid_embedding_input');
        }
        $response = app(SafeOutboundHttpClient::class)->request('POST',self::BASE.'/embeddings',[
            'headers'=>$this->headers()+['Content-Type'=>'application/json'],
            'body'=>json_encode(['input'=>$text,'model'=>$model,'encoding_format'=>'float'],JSON_THROW_ON_ERROR),
            'timeout'=>30,'https_only'=>true,'max_redirects'=>0,
        ]);
        if (!$response->successful()) {
            throw ProviderError::response($response->status,$response->body);
        }
        $data = $response->json();
        $vector = $data['data'][0]['embedding'] ?? null;
        if (!is_array($vector) || !$vector || !isset($data['usage']['prompt_tokens'])) {
            throw new RuntimeException('missing_embedding_usage');
        }
        return ['provider'=>'openai','model'=>$data['model'] ?? $model,'vector'=>$vector,
            'input_tokens'=>(int)$data['usage']['prompt_tokens'],'native_usage'=>$data['usage']];
    }

    /** Collect the same response and counters as the streaming API. */
    public function chat(string $system, string $question, string $model, array $options = []): array
    {
        return $this->stream($system, $question, $model, static fn (string $text) => null, $options);
    }

    /** Enforce model policy before sending a bounded text request. */
    public function stream(string $system, string $question, string $model, callable $emit, array $options = []): array
    {
        if (!preg_match('~^[a-zA-Z0-9_./:-]+$~D', $model) || str_contains($model, '..')) {
            throw new RuntimeException('invalid_model');
        }
        app(AiExecutionModelPolicy::class)->assertAllowed('openai', $model, 'chat.completions.create');
        $limit = (int) ($options['max_tokens'] ?? 1024);
        $level = $options['thinking'] ?? 'off';
        $temperature = (float) ($options['temperature'] ?? 0.3);
        if ($limit < 1 || !in_array($level, ['off','low','medium','high'], true)) {
            throw new RuntimeException('invalid_options');
        }
        $url = self::BASE.'/chat/completions';
        $payload = ['model'=>$model, 'messages'=>[['role'=>'system','content'=>$system],['role'=>'user','content'=>$question]],
            'stream'=>true, 'max_completion_tokens'=>$limit, 'temperature'=>$temperature];
        $payload['stream_options'] = ['include_usage'=>true];

        if ($level !== 'off') {
            $payload['reasoning_effort'] = $level;
            unset($payload['temperature']);
        }
        $text = '';
        $usage = [];
        $done = false;
        $id = null;
        $actual = $model;
        (new EventStream())->send($url, $this->headers(), $payload, static function (array $e) use (&$done, &$usage, &$id, &$actual, &$text, $emit) {
            if (isset($e['error'])) {
                throw new RuntimeException('provider_error');
            }
            $id = $e['id'] ?? $id;
            $actual = $e['model'] ?? $actual;
            $usage = $e['usage'] ?? $usage;
            $done = $e['done'] ?? false;
            $part = $e['choices'][0]['delta']['content'] ?? '';
            if (is_array($part)) {
                $part = implode('',array_column(array_filter($part,'is_array'),'text'));
            }
            if ($part !== '') {
                $text .= $part;
                $emit($part);
            }
        });
        if (!$done || $text === '' || !isset($usage['prompt_tokens'], $usage['completion_tokens'])) {
            throw new RuntimeException('incomplete_stream');
        }
        $cached = $usage['prompt_tokens_details']['cached_tokens'] ?? $usage['prompt_cache_hit_tokens'] ?? 0;
        $write = 0;
        $input = $usage['prompt_tokens'];
        $output = $usage['completion_tokens'];
        $thinking = $usage['completion_tokens_details']['reasoning_tokens'] ?? ($level === 'off' ? 0 : null);
        return ['provider' => 'openai', 'model' => $actual, 'request_id' => $id, 'text' => $text,
            'native_usage' => $usage, 'input_tokens' => $input, 'cached_input_tokens' => $cached,
            'cache_write_tokens' => $write, 'thinking_tokens' => $thinking, 'output_tokens' => $output];
    }
}
