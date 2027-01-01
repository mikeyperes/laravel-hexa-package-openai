<?php

namespace hexa_package_openai\Services;

use GuzzleHttp\Utils;
use hexa_core\Security\Http\SafeOutboundHttpClient;

/** Lists the models a key may use and tests the connection. */
class OpenAiApiService
{
    private const API_BASE = "https://api.openai.com/v1";

    /** Gives the saved key, or null when there is none. */
    public function getApiKey(): ?string
    {
        return app(ApiKey::class)->get() ?: null;
    }

    public function listModels(?string $token = null): array
    {
        $token = trim((string) ($token ?? $this->getApiKey() ?? ""));
        if ($token === "") {
            return ["success" => false, "message" => "No OpenAI token configured.", "models" => []];
        }

        try {
            // Summary: Check accessible models through Core's pinned connection.
            // Issue: Requests made by the Laravel facade skipped the destination policy.
            // Solution: Send the same headers and deadline through Core and retain the response mapping.
            $response = app(SafeOutboundHttpClient::class)->request('GET', self::API_BASE . '/models', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                    'User-Agent' => Utils::defaultUserAgent(),
                ],
                'timeout' => 20,
                'max_redirects' => 5,
                'max_bytes' => 16 * 1024 * 1024,
            ]);
            $payload = $response->json();

            if (!$response->successful()) {
                return [
                    "success" => false,
                    "message" => "OpenAI returned HTTP " . $response->status . ": " . (string) (data_get($payload, "error.message") ?? "Unknown error"),
                    "models" => [],
                ];
            }

            $models = array_values(array_filter((array) data_get($payload, "data", []), "is_array"));
            return ["success" => true, "message" => count($models) . " model(s) accessible.", "models" => $models];
        } catch (\Throwable $e) {
            return ["success" => false, "message" => "OpenAI connection failed: " . $e->getMessage(), "models" => []];
        }
    }

    public function testConnection(?string $token = null): array
    {
        $models = $this->listModels($token);
        return [
            "success" => (bool) ($models["success"] ?? false),
            "message" => (string) ($models["message"] ?? "OpenAI test failed."),
            "count" => count((array) ($models["models"] ?? [])),
        ];
    }
}
