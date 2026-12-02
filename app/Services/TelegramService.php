<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\Http;

class TelegramService
{
    private ?string $token;
    private ?string $chatId;

    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');
        $this->chatId = config('services.telegram.chat_id');
    }

    public function isConfigured(): bool
    {
        return !empty($this->token) && !empty($this->chatId);
    }

    /**
     * Send a new order alert (with optional receipt photo) and inline action buttons.
     */
    public function sendOrderAlert(Order $order, string $itemsText, ?string $receiptPath = null, string $header = '🛍️ *New Order Received!*', ?string $aiNote = null): void
    {
        if (!$this->isConfigured()) {
            return;
        }

        $message = "{$header}\n\n"
            . "🛒 *Order ID:* {$order->order_number}\n"
            . "👤 *Customer:* {$order->name}\n"
            . "📞 *Phone:* {$order->phone}\n"
            . "📍 *Address:* {$order->address}\n"
            . "💳 *Payment:* " . strtoupper($order->payment_method ?? 'khqr') . "\n"
            . ($aiNote ? "🤖 *Receipt Check:* {$aiNote}\n" : '')
            . "\n"
            . "📝 *Order Items:*\n{$itemsText}\n"
            . "💰 *Total Amount:* $" . number_format((float) $order->total, 2);

        $replyMarkup = json_encode([
            'inline_keyboard' => [
                [
                    ['text' => '✅ Confirm Order', 'callback_data' => "confirm_order:{$order->id}"],
                    ['text' => '❌ Cancel Order', 'callback_data' => "cancel_order:{$order->id}"],
                ],
            ],
        ]);

        try {
            if ($receiptPath && is_file($receiptPath)) {
                Http::timeout(10)->attach(
                    'photo',
                    file_get_contents($receiptPath),
                    'receipt.jpg'
                )->post("https://api.telegram.org/bot{$this->token}/sendPhoto", [
                    'chat_id' => $this->chatId,
                    'caption' => $message,
                    'parse_mode' => 'Markdown',
                    'reply_markup' => $replyMarkup,
                ]);
                return;
            }

            Http::timeout(10)->post("https://api.telegram.org/bot{$this->token}/sendMessage", [
                'chat_id' => $this->chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
                'reply_markup' => $replyMarkup,
            ]);
        } catch (\Throwable $e) {
            // Do not block checkout if Telegram is unreachable
        }
    }

    public function sendStatusUpdate(Order $order): void
    {
        if (!$this->isConfigured()) {
            return;
        }

        $message = "📦 *Order Status Updated*\n\n"
            . "🛒 *Order ID:* {$order->order_number}\n"
            . "👤 *Customer:* {$order->name}\n"
            . "📌 *New Status:* " . strtoupper($order->status) . "\n"
            . "💰 *Total:* $" . number_format((float) $order->total, 2);

        try {
            Http::timeout(10)->post("https://api.telegram.org/bot{$this->token}/sendMessage", [
                'chat_id' => $this->chatId,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ]);
        } catch (\Throwable $e) {
            // Ignore Telegram network errors
        }
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text): void
    {
        if (empty($this->token)) {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$this->token}/answerCallbackQuery", [
                'callback_query_id' => $callbackQueryId,
                'text' => $text,
                'show_alert' => false,
            ]);
        } catch (\Throwable $e) {
            // Ignore
        }
    }

    public function clearInlineButtons(int|string $chatId, int $messageId): void
    {
        if (empty($this->token)) {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$this->token}/editMessageReplyMarkup", [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'reply_markup' => json_encode(['inline_keyboard' => []]),
            ]);
        } catch (\Throwable $e) {
            // Ignore
        }
    }
}
