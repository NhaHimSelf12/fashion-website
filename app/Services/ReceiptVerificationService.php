<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ReceiptVerificationService
{
    /**
     * Verify a KHQR payment receipt image using Gemini when configured.
     *
     * @return array{ok: bool, error: ?string}
     */
    public function verify(UploadedFile $receipt, float $expectedTotal): array
    {
        $apiKey = config('services.gemini.api_key');

        if (empty($apiKey)) {
            return ['ok' => true, 'error' => null];
        }

        try {
            $base64 = base64_encode(file_get_contents($receipt->path()));
            $today = Carbon::now('Asia/Phnom_Penh')->toDateString();

            $prompt = "You are a strict financial auditor. Extract the total transfer amount and the transaction date from this receipt image. "
                . "The expected amount is exactly \${$expectedTotal}. Today's date in Cambodia (UTC+7) is {$today}. "
                . "Return ONLY a raw JSON object (no markdown) with this format: {\"status\": \"SUCCESS\" or \"FAIL\", \"reason\": \"Explanation\"}. "
                . "Status MUST be FAIL if the amount transferred is less than {$expectedTotal}, or if the date is completely wrong. "
                . "If the receipt is illegible or not a receipt, return FAIL.";

            $response = Http::timeout(20)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-latest:generateContent?key={$apiKey}",
                [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inline_data' => [
                                        'mime_type' => $receipt->getClientMimeType(),
                                        'data' => $base64,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ]
            );

            if ($response->failed()) {
                return ['ok' => false, 'error' => 'Receipt Verification API Error: ' . $response->body()];
            }

            $text = $response->json('candidates.0.content.parts.0.text');
            if (!$text) {
                return ['ok' => false, 'error' => 'AI failed to read the receipt image.'];
            }

            preg_match('/\{.*\}/s', $text, $matches);
            if (!isset($matches[0])) {
                return ['ok' => false, 'error' => 'AI returned an invalid format: ' . $text];
            }

            $result = json_decode($matches[0], true);
            if (!isset($result['status'])) {
                return ['ok' => false, 'error' => 'AI could not determine the receipt status.'];
            }

            if ($result['status'] === 'FAIL') {
                return ['ok' => false, 'error' => 'Receipt Rejected: ' . ($result['reason'] ?? 'Invalid amount or date.')];
            }

            return ['ok' => true, 'error' => null];
        } catch (\Throwable $e) {
            return ['ok' => false, 'error' => 'Receipt verification service error: ' . $e->getMessage()];
        }
    }
}
