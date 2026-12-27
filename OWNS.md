# What this package owns

The connection to OpenAI.

- `namespace hexa_package_openai`: its own code; it keeps no table and is no outside service's only client.

## How to call it

- Call `hexa_package_openai\Api\ChatClient`: `chat`, `stream`, `embed`, `models`, `test` and `configured`.
- Call `hexa_package_openai\Api\ProviderError`: the error a refused request throws, with a short code.
- Call `hexa_package_openai\Services\WhisperService`: turns a recording into text.
- Call `hexa_package_openai\Services\OpenAiApiService`: the saved key, the model list and the connection test.
