# OpenAI

OpenAI Integration — Whisper audio transcription and OpenAI API services for Hexa Web Systems.

## Identity

- Kind: Laravel support package
- Version: `2.2.0`
- Composer name: `hexawebsystems/laravel-hexa-package-openai`
- PHP namespace: `hexa_package_openai`
- Requires: `php` ^8.2, `hexawebsystems/laravel-hexa-core` *
- Installed: in a Hexa Core app, `packages/hexawebsystems/laravel-hexa-package-openai`

## Features

- **OpenaiSettingController** (`src/Http/Controllers/OpenaiSettingController.php`): manages OpenAI integration settings.
- **TranscriptionController** (`src/Http/Controllers/TranscriptionController.php`): receives audio from browser and returns transcribed text.
- **OpenaiServiceProvider** (`src/Providers/OpenaiServiceProvider.php`): registers OpenAI package services, routes, views, and migrations.
- **WhisperService** (`src/Services/WhisperService.php`): handles audio transcription via OpenAI Whisper API.

## How it is used

Pages and endpoints:

- `GET /openai` (`openai`)
- `POST /openai` (`openai.save`)
- `POST /openai/test` (`openai.test`)
- `POST /api/transcribe` (`openai.transcribe`)

## Settings

Hexa Core settings read or written by the package: `openai_api_key`.

Config `config/openai.php`: `version`, `pages`.

## What it calls

- Outside services: `api.openai.com`, `platform.openai.com`.

## Code layout

- Service provider: `hexa_package_openai\Providers\OpenaiServiceProvider`.
- Folders: `src/Http/Controllers/`, `src/Providers/`, `src/Services/`.
- Views: `resources/views/` (2 entries).

## Tests

`tests/` holds 2 test file(s). Run them from the host app with `php artisan test packages/hexawebsystems/./tests`.

## Streaming library

Resolve hexa_package_openai\Api\ChatClient. Call models() or test() to check access. chat(system, question, model, options) and stream(system, question, model, emit, options) return text, model, request_id, native_usage, input_tokens (including cache reads and writes), cached_input_tokens, cache_write_tokens, output_tokens (including reasoning), and thinking_tokens (null if unavailable). The stream callback receives only visible text. Options include max_tokens, temperature and thinking (off, low, medium, high where supported). A failed or incomplete stream raises an exception. Use Core model policy and encrypted credentials. No changes to existing service methods.

The new client supports the existing ChatGPT API key when no OpenAI key is configured. Whisper keeps its original credential lookup.

## API diagnostics

The chat client raises Api\ProviderError for an HTTP rejection. Its status, providerCode and reason properties distinguish account limits, authorization and transient rate limits. The exception message remains provider_http_ followed by the HTTP status. Raw response bodies stay private.

## Text embeddings

Call Api\ChatClient::embed with plain text and a model ID such as text-embedding-3-small. The result includes provider, model, vector, input_tokens and native_usage. The returned token count comes from the embeddings API usage object. The caller controls pricing, budgeting and storage.
