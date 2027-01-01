<?php

namespace hexa_package_openai\Providers;

use hexa_core\AI\Services\AiProviderRegistry;
use Illuminate\Support\ServiceProvider;
use hexa_package_openai\Services\ChatService;
use hexa_package_openai\Services\OpenAiChatProvider;
use hexa_package_openai\Services\WhisperService;
use hexa_package_openai\Services\OpenAiApiService;

/**
 * OpenaiServiceProvider -- registers OpenAI package services, routes and views.
 */
class OpenaiServiceProvider extends ServiceProvider
{
    /**
     * Register services into the container.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/openai.php', 'openai');

        $this->app->singleton(ChatService::class);

        $this->app->singleton(WhisperService::class, function ($app) {
            return new WhisperService();
        });

        $this->app->singleton(OpenAiApiService::class, function ($app) {
            return new OpenAiApiService();
        });
    }

    /**
     * Loads the pages and lists the package.
     *
     * Summary: loads the folders this package has.
     * Issue: it also loaded database changes from a folder that never existed, so every start named a missing folder
     * (found 2026-12-26).
     * Solution: the line is gone, because the package keeps no table; an empty folder would only hide the mistake.
     * Test: LoadedFoldersTest
     *
     * @return void
     */
    public function boot(): void
    {
        // Core reaches OpenAI's models and chats only through this class, made when a list or a chat needs it. On a site
        // that still has the older ChatGPT package, the one that signs up last answers, so both can be installed.
        app(AiProviderRegistry::class)->register(OpenAiChatProvider::class);

        $this->loadRoutesFrom(__DIR__ . '/../../routes/openai.php');
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'openai');

        // Sidebar links — package-owned and auto-wired into the core registry.
        $registry = app(\hexa_core\Services\PackageRegistryService::class);
            // [L1/L2 sidebar hierarchy — auto-registered]
            $registry->registerDomainGroup('AI', 'M13 10V3L4 14h7v7l9-11h-7z', 50);
            $registry->registerSectionGroup('OpenAI', 'AI', 'M12 14l9-5-9-5-9 5 9 5z', 57);
            // [/L1/L2]
        $registry->registerSidebarLink('settings.openai', 'OpenAI', 'M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z', 'OpenAI', 'openai', 61);
        if (method_exists($registry, 'registerPackage')) {
            $registry->registerPackage('openai', 'hexawebsystems/laravel-hexa-package-openai', [
            'title' => 'OpenAI',
            'color' => 'emerald',
            'icon' => 'M13 10V3L4 14h7v7l9-11h-7z',
            'settingsRoute' => 'settings.openai',
            'settingsShellClass' => 'max-w-4xl',
            'docsSlug' => 'openai',
            'instructions' => [
                'Create or rotate the OpenAI API key from the OpenAI API Keys page.',
                'Add funds or confirm payment details in OpenAI Billing & Credits.',
                'Save the key, then run Test API Status to verify provider access.',
                'Review account consumption on the OpenAI Usage page.',
            ],
            'apiLinks' => [
                ['label' => 'OpenAI API Keys', 'url' => 'https://platform.openai.com/api-keys'],
                ['label' => 'Billing & Credits', 'url' => 'https://platform.openai.com/settings/organization/billing/overview'],
                ['label' => 'Usage', 'url' => 'https://platform.openai.com/usage'],
                ['label' => 'OpenAI Docs', 'url' => 'https://platform.openai.com/docs'],
            ],
            ]);
        }

        // Settings card on /settings page
        $this->registerSettingsCard();
    }

    /**
     * Register settings card on the core settings page.
     *
     * @return void
     */
    private function registerSettingsCard(): void
    {
        // Legacy settings-card push removed — core renders package cards from registry

        // Documentation
        if (class_exists(\hexa_core\Services\DocumentationService::class)) {
            app(\hexa_core\Services\DocumentationService::class)->register('openai', 'OpenAI API', 'hexawebsystems/laravel-hexa-package-openai', [
                ['title' => 'Overview', 'content' => '<p>OpenAI API integration. One key for chat, article writing, text vectors and recordings, with a test, the model list and a playground.</p>'],
            ]);
        }
    }
}
