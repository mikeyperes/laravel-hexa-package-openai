<?php

namespace hexa_package_openai\Services;

use hexa_core\AI\Contracts\AiChatProvider;
use hexa_core\AI\Support\AiChatRequest;
use Throwable;

/** Offers OpenAI's models and chat to Hexa Core, which knows them only through this class. */
final class OpenAiChatProvider implements AiChatProvider
{
    /** Uses the package's own service for every call. */
    public function __construct(private readonly ChatService $chats) {}

    /** Name saved with models, costs and settings; it never changes. */
    public function key(): string
    {
        return 'openai';
    }

    /** Company name shown before a model's name. */
    public function label(): string
    {
        return 'OpenAI';
    }

    /** Package whose switch also hides these models. */
    public function package(): string
    {
        return 'hexawebsystems/laravel-hexa-package-openai';
    }

    /** Tells whether a key is saved, without calling the service. */
    public function isConfigured(): bool
    {
        return $this->chats->hasApiKey();
    }

    /** Lists the models a user may pick: the saved list, or the packaged one when that cannot be read. */
    public function models(): array
    {
        try {
            return $this->chats->getAvailableModels();
        } catch (Throwable) {
            return array_map(
                static fn (array $model): array => ['id' => (string) $model['id'], 'name' => (string) ($model['name'] ?? $model['id'])],
                array_values((array) config('openai.models', []))
            );
        }
    }

    /** Models to prefer when none is chosen, best first, as listed in the package's own settings file. */
    public function preferredModels(): array
    {
        return array_values((array) config('openai.preferred_models', []));
    }

    /** Recognizes OpenAI's models by name: the GPT family and the numbered o models, such as o3-mini. */
    public function ownsModel(string $model): bool
    {
        return str_starts_with($model, 'gpt-') || preg_match('/^o[1-9]/', $model) === 1;
    }

    /** Sends one chat. */
    public function chat(AiChatRequest $request): array
    {
        return $this->chats->chat($request->systemPrompt, $request->userMessage, $request->model, $request->temperature, $request->maxTokens);
    }
}
