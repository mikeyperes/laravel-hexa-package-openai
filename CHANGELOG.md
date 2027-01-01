# Changelog

## 2.3.1 - 2027-01-01
- Fixed: a key replaced on the settings page is saved in the place it is read from. On a site whose key was saved by the ChatGPT package, a second key would have been stored and Code's terminals would have stayed on the old one.

## 2.3.0 - 2027-01-01
- Added: everything the older ChatGPT package did: it offers OpenAI's models and chat to Hexa Core, searches for articles, rewrites an article, keeps the list of models, and has a playground page. `hexa_package_chatgpt\Services\ChatGptService` is now `hexa_package_openai\Services\ChatService`, with the same methods and answers.
- Changed: one settings page and one key for chat, text vectors and recordings. A new key is saved encrypted.
- Fixed: the settings page said "Not set" and recordings failed on a site whose key was saved by the ChatGPT package, while chat worked with it. All of them read the key through `ApiKey` now, and a key saved in an older place still works.
- Changed: needs Hexa Core 11.22.1, whose AI usage log knows this package as a provider.

## 2.2.2 - 2026-12-26
- Fixed: the package no longer loads database changes from a folder it never had. It keeps no table, so nothing changes for users.

## 2.2.1 - 2026-12-26
- Changed: Every package it needs now names a minimum version: Hexa Core.
- Added: `OWNS.md` lists what only this package may contain.

## 2.2.0 - 2026-12-23
- Changed: Return safe provider rejection codes and reasons, and add metered text embeddings.

## 2.1.0 - 2026-12-23
- Added: Add an independent text client with model discovery, streaming, usage and connection checks.

## 2.0.9 - 2026-11-28
- Changed: Send model lookups and Whisper multipart requests through Hexa Core’s guarded outbound client.

## 2.0.8 - 2026-11-21
- Added: This changelog starts here; earlier history is in Git.
