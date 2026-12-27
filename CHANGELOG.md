# Changelog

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
