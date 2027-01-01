# laravel-hexa-package-openai

Connects the app to OpenAI: chat answers, article search and rewriting, text vectors, and turning a recording into text. One key and one settings page serve all of them. It gives the model no tools and keeps no questions or answers.

## Identity

- Kind: Laravel package, a connector to an outside service
- Version: `2.3.1`
- Composer name: `hexawebsystems/laravel-hexa-package-openai`
- PHP namespace: `hexa_package_openai`
- Package slug: `openai`
- Installed on: https://code.hexawebsystems.com

## Required packages and tools

- PHP `^8.2`.
- `hexawebsystems/laravel-hexa-core` `^11.22.1`: saved keys and settings, the guarded web client, the rule on which models may run, the record of AI costs, and the page layout.

## Features

### Chat

Sends one system text and one question to a chosen model, and returns or streams the text with the tokens used. Hexa Core's model rule is checked before anything is sent. A refusal comes back as a short code, never as OpenAI's own words, which can repeat a key. Files: `src/Api/ChatClient.php`, `src/Api/ProviderError.php`.

### Whole answers and articles

Sends one chat and returns its answer with the tokens used; finds published articles on a topic; rewrites an article. Each request is recorded in Hexa Core's AI usage log. File: `src/Services/ChatService.php`.

### Models for the whole app

Offers OpenAI's models and chat to Hexa Core, so every model list and AI feature of the app can use them. The list is read from OpenAI on request and saved; until then the packaged list is shown. Files: `src/Services/OpenAiChatProvider.php`, `src/Services/ChatService.php`.

### Text vectors

`embed` turns one text into a vector and returns the tokens used. File: `src/Api/ChatClient.php`.

### Recording to text

Sends an audio file to OpenAI's `whisper-1` and records its length and estimated cost. File: `src/Services/WhisperService.php`.

## How it is used

From PHP:

- `hexa_package_openai\Api\ChatClient`: `chat`, `stream`, `embed`, `models`, `test` and `configured`.
- `hexa_package_openai\Services\ChatService`: `chat`, `searchArticles`, `searchArticlesOptimized`, `spinArticle`, `getAvailableModels`, `syncAvailableModels`, `testApiKey` and `hasApiKey`.
- `hexa_package_openai\Services\ApiKey`: `get`, `exists`, `save` and `masked`.
- `hexa_package_openai\Services\WhisperService`: `transcribe` a file, or `transcribeFromData`.
- `hexa_package_openai\Services\OpenAiApiService`: `listModels` and `testConnection`.

Pages and calls, behind Hexa Core's sign-in and role checks:

- `GET /settings/openai` (`settings.openai`) and `POST /settings/openai` (`settings.openai.save`): the API key.
- `POST /settings/openai/test` (`settings.openai.test`): the Test button, which lists the models.
- `POST /settings/openai/models/sync` and `/purge-sync` (`settings.openai.models.sync`, `.purge-sync`): reads the list of models again.
- `GET /raw-openai` (`openai.index`) and `POST /openai/chat` (`openai.chat`): the playground, where staff try a chat.
- `POST /api/transcribe` (`openai.transcribe`): a recording from the browser, answered with its text.

### Options and answers of the chat client

Resolve hexa_package_openai\Api\ChatClient. Call models() or test() to check access. chat(system, question, model, options) and stream(system, question, model, emit, options) return text, model, request_id, native_usage, input_tokens (including cache reads and writes), cached_input_tokens, cache_write_tokens, output_tokens (including reasoning), and thinking_tokens (null if unavailable). The stream callback receives only visible text. Options include max_tokens, temperature and thinking (off, low, medium, high where supported). A failed or incomplete stream raises an exception. Use Core model policy and encrypted credentials. No changes to existing service methods.

Every feature reads the same key (Settings below).

### Error codes

The chat client raises Api\ProviderError for an HTTP rejection. Its status, providerCode and reason properties distinguish account limits, authorization and transient rate limits. The exception message remains provider_http_ followed by the HTTP status. Raw response bodies stay private.

### Text vectors in detail

Call Api\ChatClient::embed with plain text and a model ID such as text-embedding-3-small. The result includes provider, model, vector, input_tokens and native_usage. The returned token count comes from the embeddings API usage object. The caller controls pricing, budgeting and storage.

## Settings

- The API key, made at https://platform.openai.com/api-keys, is saved encrypted on the settings page as the credential `openai` / `api_key`.
- `openai_available_models_state`: the last list of models read from OpenAI.
- `config/openai.php`: `models` (the packaged list with prices) and `preferred_models` (used when none is chosen, best first).
- `openai_page_<page>`: whether a page of this package is shown.

A key an older version saved still works, and a key the ChatGPT package saved is replaced in its own place, because Code's terminals read it there. It is looked for in this order: the credential above, the setting `openai_api_key`, then the credential `chatgpt` / `api_key`.

## What it calls

OpenAI's API, through Hexa Core's guarded client.

## Code layout

- `src/Api`: chat, streaming and errors. `src/Services`: the key, whole answers, models and recordings.
- `src/Http/Controllers`, `src/Providers`, `resources/views`, `routes`, `config`, `tests`.

## Tests

One key for every feature, the sign-up with Hexa Core, article search, the usage record of a chat, error codes, a streamed answer cut anywhere, and the cost record of a recording that worked or failed. Run in the app's root: `php scripts/test-packages.php --package=laravel-hexa-package-openai`
