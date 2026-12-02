<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class ReceiptVerificationService
{
    private const MODELS = [
        'gemini-2.5-flash',
        'gemini-2.0-flash',
        'gemini-flash-latest',
    ];

    /**
     * Verify a KHQR payment receipt image using Gemini when configured.
     *
     * @return array{ok: bool, error: ?string, note: ?string}
     */
    public function verify(UploadedFile $receipt, float $expectedTotal): array
    {
        $apiKey = config('services.gemini.api_key');

        if (empty($apiKey)) {
            return ['ok' => true, 'error' => null, 'note' => null];
        }

        $base64 = base64_encode(file_get_contents($receipt->path()));
        $today = Carbon::now('Asia/Phnom_Penh')->toDateString();

        $prompt = "You are a strict financial auditor. Extract the total transfer amount and the transaction date from this receipt image. "
            . "The expected amount is exactly \${$expectedTotal}. Today's date in Cambodia (UTC+7) is {$today}. "
            . "Return ONLY a raw JSON object (no markdown) with this format: {\"status\": \"SUCCESS\" or \"FAIL\", \"reason\": \"Explanation\"}. "
            . "Status MUST be FAIL if the amount transferred is less than {$expectedTotal}, or if the date is completely wrong. "
            . "If the receipt is illegible or not a receipt, return FAIL.";

        $payload = [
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
        ];

        $lastTransientError = null;

        foreach (self::MODELS as $model) {
            try {
                $response = Http::timeout(12)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}",
                    $payload
                );

                if ($response->failed()) {
                    $status = $response->status();
                    if (in_array($status, [404, 429, 500, 502, 503, 504], true)) {
                        $lastTransientError = "HTTP {$status}";
                        continue;
                    }

                    return [
                        'ok' => false,
                        'error' => 'Receipt Verification API Error: ' . $response->body(),
                        'note' => null,
                    ];
                }

                $text = $response->json('candidates.0.content.parts.0.text');
                if (!$text) {
                    $lastTransientError = 'Empty AI response';
                    continue;
                }

                preg_match('/\{.*\}/s', $text, $matches);
                if (!isset($matches[0])) {
                    return [
                        'ok' => false,
                        'error' => 'AI could not read a valid receipt format from this image.',
                        'note' => null,
                    ];
                }

                $result = json_decode($matches[0], true);
                if (!isset($result['status'])) {
                    return [
                        'ok' => false,
                        'error' => 'AI could not determine the receipt status.',
                        'note' => null,
                    ];
                }

                if ($result['status'] === 'FAIL') {
                    return [
                        'ok' => false,
                        'error' => 'Receipt Rejected: ' . ($result['reason'] ?? 'Invalid amount or date.'),
                        'note' => null,
                    ];
                }

                return [
                    'ok' => true,
                    'error' => null,
                    'note' => "AI Verified ({$model})",
                ];
            } catch (\Throwable $e) {
                $lastTransientError = $e->getMessage();
                continue;
            }
        }

        // All AI endpoints had transient unavailability (e.g. 503 high demand).
        // Allow order to proceed as pending so admin can verify receipt manually in Telegram/Admin Panel.
        return [
            'ok' => true,
            'error' => null,
            'note' => 'AI Unavailable (' . ($lastTransientError ?: 'timeout') . ') — Manual Review Required',
        ];
    }
}
