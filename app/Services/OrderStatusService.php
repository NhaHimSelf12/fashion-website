<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class OrderStatusService
{
    public function __construct(private TelegramService $telegramService) {}

    /**
     * Update an order's status and adjust product stock when cancelling or uncancelling.
     */
    public function updateStatus(Order $order, string $newStatus, bool $notifyTelegram = true): Order
    {
        if (!array_key_exists($newStatus, Order::STATUSES)) {
            throw new \InvalidArgumentException("Invalid status: {$newStatus}");
        }

        $previousStatus = $order->status;
        if ($previousStatus === $newStatus) {
            return $order;
        }

        DB::transaction(function () use ($order, $previousStatus, $newStatus) {
            $order->load('orderItems');

            if ($previousStatus !== 'cancelled' && $newStatus === 'cancelled') {
                foreach ($order->orderItems as $item) {
                    if ($item->product_id) {
                        Product::where('id', $item->product_id)->increment('stock', $item->quantity);
                    }
                }
            } elseif ($previousStatus === 'cancelled' && $newStatus !== 'cancelled') {
                foreach ($order->orderItems as $item) {
                    if ($item->product_id) {
                        $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                        if ($product && $product->stock < $item->quantity) {
                            throw new \RuntimeException("Insufficient stock to reopen order for {$product->name}.");
                        }
                        if ($product) {
                            $product->decrement('stock', $item->quantity);
                        }
                    }
                }
            }

            $order->update(['status' => $newStatus]);
        });

        if ($notifyTelegram) {
            $this->telegramService->sendStatusUpdate($order->fresh());
        }

        return $order->fresh();
    }
}
