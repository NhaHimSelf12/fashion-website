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
                        $affected = Product::where('id', $item->product_id)
                            ->where('stock', '>=', $item->quantity)
                            ->decrement('stock', $item->quantity);

                        if ($affected === 0) {
                            $product = Product::find($item->product_id);
                            $name = $product ? $product->name : "#{$item->product_id}";
                            throw new \DomainException("Insufficient stock to reopen order for {$name}.");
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
