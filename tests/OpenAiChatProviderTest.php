<?php

namespace hexa_package_openai\Tests;

use hexa_core\AI\Services\AiChatGateway;
use hexa_core\AI\Services\AiModelCatalog;
use hexa_core\AI\Services\AiProviderRegistry;
use hexa_package_openai\Services\OpenAiChatProvider;
use hexa_package_openai\Services\ChatService;
use Mockery;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

/** Proves this package is Hexa Core's provider for OpenAI and offers what Core's own older code offered. Nothing is sent. */
final class OpenAiChatProviderTest extends TestCase
{
    /** The service provider signs the package up under the names already saved with models and settings. */
    public function test_the_package_signs_up_with_core(): void
    {
        $provider = app(AiProviderRegistry::class)->find('openai');

        $this->assertInstanceOf(OpenAiChatProvider::class, $provider);
        $this->assertSame(['OpenAI', 'hexawebsystems/laravel-hexa-package-openai'], [$provider->label(), $provider->package()]);
        $this->assertSame(['gpt-5', 'gpt-5-mini', 'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-4', 'gpt-3.5-turbo'], $provider->preferredModels());
    }

    /** The saved list is offered, and a list that cannot be read never makes OpenAI vanish. */
    public function test_models_come_from_the_saved_list_or_the_packaged_one(): void
    {
        $this->service()->shouldReceive('getAvailableModels')->andReturn([['id' => 'gpt-5-mini', 'name' => 'Saved']]);
        $this->assertSame([['id' => 'gpt-5-mini', 'name' => 'Saved']], app(AiModelCatalog::class)->modelsForProvider('openai'));

        $this->service()->shouldReceive('getAvailableModels')->andThrow(new RuntimeException('Damaged list.'));
        $this->assertSame(array_column(config('openai.models'), 'id'), array_column(app(AiModelCatalog::class)->modelsForProvider('openai'), 'id'));
    }

    /** The preferred models are a setting: changing the list changes the choice without a change in code. */
    public function test_the_preferred_models_come_from_the_settings_file(): void
    {
        config(['openai.preferred_models' => ['example-first', 'example-second']]);

        $this->assertSame(['example-first', 'example-second'], app(OpenAiChatProvider::class)->preferredModels());
    }

    /** Offered only with a saved key. */
    public function test_it_is_configured_only_with_a_key(): void
    {
        $this->service()->shouldReceive('hasApiKey')->andReturn(true, false);
        $provider = app(OpenAiChatProvider::class);

        $this->assertTrue($provider->isConfigured());
        $this->assertFalse($provider->isConfigured());
    }

    /** A saved model that is no longer listed is still recognized by its name, the numbered o models included. */
    public function test_it_recognizes_its_own_models(): void
    {
        $provider = app(OpenAiChatProvider::class);
        foreach (['gpt-4o', 'gpt-retired', 'o1', 'o3-mini'] as $model) {
            $this->assertTrue($provider->ownsModel($model), $model);
        }
        foreach (['claude-opus-4-6', 'omni', 'something-new', ''] as $model) {
            $this->assertFalse($provider->ownsModel($model), $model);
        }
    }

    /** A chat reaches the service with exactly the arguments the caller gave. */
    public function test_a_chat_arrives_with_the_callers_arguments(): void
    {
        $this->service()->shouldReceive('chat')->once()->with('system', 'user', 'gpt-4o-mini', 0.4, 2048)->andReturn(['success' => true, 'message' => 'answered']);

        $result = app(AiChatGateway::class)->chatViaProvider('openai', 'system', 'user', 'gpt-4o-mini', 0.4, 2048);
        $this->assertSame('answered', $result['message']);
    }

    /** Puts a stand-in in place of the service, so no request can leave. */
    private function service(): MockInterface
    {
        $service = Mockery::mock(ChatService::class);
        $this->app->instance(ChatService::class, $service);

        return $service;
    }
}
