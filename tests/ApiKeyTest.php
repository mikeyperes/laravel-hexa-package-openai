<?php

namespace hexa_package_openai\Tests;

use hexa_core\Models\Setting;
use hexa_core\Security\Http\OutboundHttpRequest;
use hexa_core\Security\Http\OutboundHttpResponse;
use hexa_core\Security\Http\OutboundUrlGuard;
use hexa_core\Security\Http\SafeOutboundHttpClient;
use hexa_core\Services\CredentialService;
use hexa_package_openai\Api\ChatClient;
use hexa_package_openai\Services\ApiKey;
use hexa_package_openai\Services\ChatService;
use hexa_package_openai\Services\OpenAiApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Every OpenAI feature uses one key, wherever an older version saved it. Nothing is sent. */
final class ApiKeyTest extends TestCase
{
    use RefreshDatabase;

    /** Without a key every feature says so. */
    public function test_no_key_is_the_same_answer_everywhere(): void
    {
        $this->assertSame(['', false, ''], [app(ApiKey::class)->get(), app(ApiKey::class)->exists(), app(ApiKey::class)->masked()]);
        $this->assertFalse(app(ChatClient::class)->configured());
        $this->assertFalse(app(ChatService::class)->hasApiKey());
        $this->assertNull(app(OpenAiApiService::class)->getApiKey());
    }

    /** The key saved by the older ChatGPT package serves every feature: the settings page said "Not set" before. */
    public function test_a_key_saved_by_the_older_package_serves_every_feature(): void
    {
        app(CredentialService::class)->store('chatgpt', 'api_key', 'fixture-older');

        $this->assertTrue(app(ChatClient::class)->configured());
        $this->assertTrue(app(ChatService::class)->hasApiKey());
        $this->assertSame('fixture-older', app(OpenAiApiService::class)->getApiKey());
    }

    /** A key saved on the page wins over both older places. */
    public function test_a_newly_saved_key_is_used_first(): void
    {
        app(CredentialService::class)->store('chatgpt', 'api_key', 'fixture-older');
        Setting::setValue('openai_api_key', 'fixture-setting');
        $this->assertSame('fixture-setting', app(ApiKey::class)->get());

        app(ApiKey::class)->save(' fixture-new ');
        $this->assertSame('fixture-new', app(ApiKey::class)->get());
    }

    /** Replacing a key the older package saved changes that same key, so nothing that reads it there is left behind. */
    public function test_a_replaced_key_stays_in_the_place_it_is_read_from(): void
    {
        $credentials = app(CredentialService::class);
        $credentials->store('chatgpt', 'api_key', 'fixture-older');

        app(ApiKey::class)->save('fixture-new');

        $this->assertSame('fixture-new', $credentials->get('chatgpt', 'api_key'));
        $this->assertSame('', (string) $credentials->get('openai', 'api_key'));
        $this->assertSame('fixture-new', app(ApiKey::class)->get());
    }

    /** The stars never tell how long a key is. */
    public function test_the_shown_key_has_a_fixed_length(): void
    {
        $this->assertSame('', ApiKey::mask(''));
        $this->assertSame('************3456', ApiKey::mask('sk-test-123456'));
        $this->assertSame('************WXYZ', ApiKey::mask('sk-proj-this-is-a-much-longer-secret-WXYZ'));
    }

    /** The Test button asks for the model list through Core's guarded client, and for nothing else. */
    public function test_the_key_test_is_one_guarded_request(): void
    {
        $requests = [];
        $this->app->instance(SafeOutboundHttpClient::class, new SafeOutboundHttpClient(
            new OutboundUrlGuard(static fn (): array => ['93.184.216.34']),
            static function (OutboundHttpRequest $request) use (&$requests): OutboundHttpResponse {
                $requests[] = $request;

                return new OutboundHttpResponse(200, [], '{"data":[]}');
            },
        ));

        $this->assertTrue(app(ChatService::class)->testApiKey('fixture-token')['success']);
        $this->assertCount(1, $requests);
        $this->assertSame(['GET', 'https://api.openai.com/v1/models', 10], [$requests[0]->method, $requests[0]->target->url, $requests[0]->timeoutSeconds]);
        $this->assertSame('Bearer fixture-token', $requests[0]->headers['Authorization']);
    }

    /** The settings page keeps its links to OpenAI, a hidden key box and the Test button. */
    public function test_the_settings_page_has_its_links_and_controls(): void
    {
        $view = (string) file_get_contents(dirname(__DIR__).'/resources/views/settings/index.blade.php');

        foreach (['https://platform.openai.com/api-keys', 'https://platform.openai.com/settings/organization/billing/overview', 'https://platform.openai.com/usage', 'Test API Status', 'type="password"', 'x-text="maskedKey"', 'rel="noopener noreferrer"'] as $part) {
            $this->assertStringContainsString($part, $view);
        }
    }
}
