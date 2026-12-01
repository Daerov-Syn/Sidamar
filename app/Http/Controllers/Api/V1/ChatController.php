<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GeminiChat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class ChatController extends Controller
{
    public function __invoke(Request $request, GeminiChat $chat): JsonResponse
    {
        $input = $request->validate([
            'question' => ['required', 'string', 'max:400'],
            'service' => ['sometimes', 'string', 'alpha_dash:ascii', 'max:100'],
            'history' => ['sometimes', 'array', 'list', 'max:2'],
            'history.*' => ['required', 'array:question,answer'],
            'history.*.question' => ['required', 'string', 'max:400'],
            'history.*.answer' => ['required', 'string', 'max:700'],
        ]);

        $history = $input['history'] ?? [];
        $texts = [$input['question'], ...array_column($history, 'question'), ...array_column($history, 'answer')];
        if ($this->containsPrivateData($texts)) {
            return response()->json(['error' => ['code' => 'PRIVATE_DATA', 'message' => 'Silakan tulis ulang pertanyaan tanpa nomor identitas, pelat, rangka, OTP, atau data pembayaran.',
            ]], 422);
        }

        $answer = $chat->answer($input['question'], $history, $input['service'] ?? null);
        if ($answer === null) {
            return response()->json(['error' => ['code' => 'AI_UNAVAILABLE', 'message' => 'Jawaban AI sedang tidak tersedia. Panduan layanan, kalkulator, dan kontak petugas tetap bisa digunakan.',
            ]], 503);
        }

        return response()->json(['data' => $answer]);
    }

    /** @param list<string> $texts */
    private function containsPrivateData(array $texts): bool
    {
        $patterns = File::json(resource_path('chat-private-patterns.json'));
        foreach ($texts as $text) {
            $normalized = preg_replace('/\p{Cf}/u', '', mb_convert_kana($text, 'as', 'UTF-8'));
            foreach ($patterns as $pattern) {
                if (preg_match('~'.$pattern.'~iu', $normalized)) {
                    return true;
                }
            }
        }

        return false;
    }
}
