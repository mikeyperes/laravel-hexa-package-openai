<?php

namespace hexa_package_openai\Http\Controllers;

use hexa_core\Http\Controllers\Controller;
use hexa_package_openai\Services\ApiKey;
use hexa_package_openai\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The page where staff try a chat by hand, and the call behind its Send button. */
class PlaygroundController extends Controller
{
    /** Shows the page. */
    public function index(ApiKey $key): View
    {
        return view('openai::raw.index', ['hasApiKey' => $key->exists(), 'maskedKey' => $key->masked()]);
    }

    /** Sends one chat and gives back its answer with the tokens used. */
    public function chat(Request $request, ChatService $chats): JsonResponse
    {
        $request->validate([
            'system_prompt' => 'required|string',
            'user_message' => 'required|string',
            'model' => 'required|string',
        ]);

        return response()->json($chats->chat(
            $request->input('system_prompt'),
            $request->input('user_message'),
            $request->input('model'),
            (float) $request->input('temperature', 0.7),
            (int) $request->input('max_tokens', 4096)
        ));
    }
}
