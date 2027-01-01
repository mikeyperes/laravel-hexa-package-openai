# What this package owns

The connection to OpenAI from a staff portal: chat, article writing, text vectors, recordings and the list of models.

- `namespace hexa_package_openai`: its own code.
- `class ChatService`: the one place OpenAI's chat models are asked for a whole answer.
- `openai_available_models_state`: the setting with OpenAI's models.

## How to call it

- Call `hexa_package_openai\Services\ChatService`: one chat answer, article search, rewriting and the list of models.
- Call `hexa_package_openai\Services\OpenAiChatProvider`: how Hexa Core reaches it, through Core's `AiProviderRegistry`.
- Call `hexa_package_openai\Services\ApiKey`: whether a key is saved, and the key for a call to OpenAI.
- Call `hexa_package_openai\Api\ChatClient`: `chat`, `stream`, `embed`, `models`, `test` and `configured`.
- Call `hexa_package_openai\Api\ProviderError`: the error a refused request throws, with a short code.
- Call `hexa_package_openai\Services\WhisperService`: turns a recording into text.
- Call `hexa_package_openai\Services\OpenAiApiService`: the model list and the connection test for a given key.
