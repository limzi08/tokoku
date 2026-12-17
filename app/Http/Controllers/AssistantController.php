<?php

namespace App\Http\Controllers;

use App\Models\AiChatLog;
use App\Services\AssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AssistantController extends Controller
{
    public function chat(Request $request, AssistantService $assistant): JsonResponse
    {
        $data = $request->validate([
            'message'           => ['required', 'string', 'max:500'],
            'history'           => ['nullable', 'array', 'max:20'],
            'history.*.role'    => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:2000'],
        ]);

        $base = [
            'user_id'    => $request->user()?->id,
            'session_id' => $request->session()->getId(),
        ];

        AiChatLog::create($base + ['role' => 'user', 'message' => $data['message']]);

        try {
            $result = $assistant->reply($data['history'] ?? [], $data['message']);
        } catch (\Throwable $e) {
            Log::error('Asisten AI gagal', ['error' => $e->getMessage()]);

            return response()->json([
                'reply' => 'Maaf, asisten sedang tidak tersedia. Kamu tetap bisa belanja lewat katalog ya.',
            ], 503);
        }

        AiChatLog::create($base + [
            'role'          => 'assistant',
            'message'       => $result['text'],
            'input_tokens'  => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ]);

        return response()->json(['reply' => $result['text']]);
    }
}