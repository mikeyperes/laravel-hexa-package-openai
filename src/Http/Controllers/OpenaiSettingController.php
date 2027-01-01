<?php

namespace hexa_package_openai\Http\Controllers;

use hexa_core\Http\Controllers\Controller;
use hexa_package_openai\Services\ApiKey;
use hexa_package_openai\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The OpenAI settings page: the one key every OpenAI feature uses, its test, and the list of models. */
class OpenaiSettingController extends Controller
{
    /** Shows the page. */
    public function index(ApiKey $key, ChatService $chats): View
    {
        return view('openai::settings.index', [
            'hasApiKey' => $key->exists(),
            'maskedKey' => $key->masked(),
            'modelSync' => $chats->getModelSyncState(),
        ]);
    }

    /** Saves the key. */
    public function save(Request $request, ApiKey $key): JsonResponse
    {
        $validated = $request->validate(['api_key' => 'required|string|min:10|max:512']);
        $key->save((string) $validated['api_key']);

        return response()->json([
            'success' => true,
            'message' => 'API key saved. Run Test API Status to verify provider access.',
            'masked_key' => $key->masked(),
        ]);
    }

    /** Asks OpenAI whether the saved key works, without a paid request. */
    public function test(ChatService $chats): JsonResponse
    {
        return response()->json($chats->testApiKey());
    }

    /** Reads the list of models from OpenAI again. */
    public function syncModels(Request $request, ChatService $chats): JsonResponse
    {
        return $this->syncAnswer($chats->syncAvailableModels($request->boolean('purge_cache')));
    }

    /** Forgets the quick copy of the list first, then reads it again. */
    public function purgeAndSyncModels(ChatService $chats): JsonResponse
    {
        return $this->syncAnswer($chats->syncAvailableModels(true));
    }

    /** Turns the outcome of a sync into the page's answer. */
    private function syncAnswer(array $result): JsonResponse
    {
        return response()->json([
            'success' => $result['success'],
            'message' => $result['message'],
            'data' => $result['state'],
        ], $result['success'] ? 200 : 422);
    }
}
