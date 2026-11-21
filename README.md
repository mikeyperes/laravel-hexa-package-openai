# .

OpenAI Integration — Whisper audio transcription and OpenAI API services for Hexa Web Systems.

## Identity

- Kind: Laravel support package
- Version: `2.0.8`
- Composer name: `hexawebsystems/laravel-hexa-package-openai`
- PHP namespace: `hexa_package_openai`
- Requires: `php` ^8.2, `hexawebsystems/laravel-hexa-core` *
- Installed: in a Hexa Core app, `packages/hexawebsystems/.`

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
