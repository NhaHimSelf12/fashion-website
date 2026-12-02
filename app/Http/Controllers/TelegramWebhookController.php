<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderStatusService;
use App\Services\TelegramService;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __construct(
        private OrderStatusService $orderStatusService,
        private TelegramService $telegramService
    ) {}

    public function handle(Request $request)
    {
        $expectedSecret = config('services.telegram.webhook_secret');
        if (!empty($expectedSecret)) {
            $providedSecret = $request->header('X-Telegram-Bot-Api-Secret-Token');
            if (!hash_equals($expectedSecret, (string) $providedSecret)) {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $callback = $request->input('callback_query');
        if (!$callback) {
            return response()->json(['ok' => true]);
        }

        $callbackId = (string) ($callback['id'] ?? '');
        $data = (string) ($callback['data'] ?? '');
        $chatId = $callback['message']['chat']['id'] ?? null;
        $messageId = $callback['message']['message_id'] ?? null;

        if (!preg_match('/^(confirm_order|cancel_order):(\d+)$/', $data, $matches)) {
            $this->telegramService->answerCallbackQuery($callbackId, 'Unsupported action.');
            return response()->json(['ok' => true]);
        }

        $action = $matches[1];
        $orderId = (int) $matches[2];
        $order = Order::find($orderId);

        if (!$order) {
            $this->telegramService->answerCallbackQuery($callbackId, 'Order not found.');
            return response()->json(['ok' => true]);
        }

        $newStatus = $action === 'confirm_order' ? 'confirmed' : 'cancelled';

        try {
            $this->orderStatusService->updateStatus($order, $newStatus, notifyTelegram: true);
            $label = $newStatus === 'confirmed' ? 'Order Confirmed' : 'Order Cancelled';
            $this->telegramService->answerCallbackQuery($callbackId, "{$label}: {$order->order_number}");

            if ($chatId !== null && $messageId !== null) {
                $this->telegramService->clearInlineButtons($chatId, (int) $messageId);
            }
        } catch (\Throwable $e) {
            $this->telegramService->answerCallbackQuery($callbackId, 'Error: ' . $e->getMessage());
        }

        return response()->json(['ok' => true]);
    }
}
