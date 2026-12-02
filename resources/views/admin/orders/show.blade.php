@extends('layouts.app')

@section('content')
<div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 dark:text-white">Order {{ $order->order_number }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Placed on {{ $order->created_at->format('M d, Y H:i') }}</p>
    </div>
    <a href="{{ route('admin.orders.index') }}" class="text-gray-500 dark:text-gray-400 hover:text-primary"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Orders</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
        <div class="glass-card p-6 rounded-2xl">
            <div class="flex justify-between items-center mb-4 pb-3 border-b border-gray-200 dark:border-gray-700">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white">Order Items</h2>
                <span class="px-3 py-1 text-xs rounded-full font-bold uppercase {{ $order->statusBadgeClass() }}">{{ $order->status }}</span>
            </div>

            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                @foreach($order->orderItems as $item)
                    <div class="py-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            @if($item->product)
                                <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-14 h-16 object-cover rounded shadow-sm" onerror="this.onerror=null;this.src='{{ asset('images/logo.jpg') }}';">
                            @endif
                            <div>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ $item->product ? $item->product->name : 'Deleted Product' }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Size: {{ $item->size ?? $order->size }} &middot; Unit: ${{ number_format($item->price, 2) }} &middot; Qty: {{ $item->quantity }}</p>
                            </div>
                        </div>
                        <p class="font-bold text-gray-900 dark:text-white">${{ number_format($item->price * $item->quantity, 2) }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <span class="font-semibold text-gray-600 dark:text-gray-300">Total Amount</span>
                <span class="text-2xl font-bold text-gray-900 dark:text-white">${{ number_format($order->total, 2) }}</span>
            </div>
        </div>

        <div class="glass-card p-6 rounded-2xl">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4">Customer & Shipping</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs uppercase text-gray-400">Customer Name</p>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $order->name }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-400">Phone</p>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $order->phone }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-400">Payment Method</p>
                    <p class="font-semibold text-gray-900 dark:text-white uppercase">{{ $order->payment_method ?? 'khqr' }}</p>
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-400">Account Email</p>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $order->user?->email ?? 'Guest / N/A' }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs uppercase text-gray-400">Shipping Address</p>
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $order->address }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <div class="glass-card p-6 rounded-2xl">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4">Update Status</h2>
            <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-semibold uppercase text-gray-500 dark:text-gray-400 mb-2">Order Status</label>
                    <select name="status" class="w-full bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg py-2.5 px-3">
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}" {{ $order->status === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Setting status to <strong>Cancelled</strong> automatically restores product stock and notifies Telegram.</p>
                <button type="submit" class="w-full bg-primary hover:bg-indigo-700 text-white font-bold py-3 rounded-lg transition">
                    Save Status
                </button>
            </form>
        </div>

        @if($order->payment_receipt)
            <div class="glass-card p-6 rounded-2xl">
                <h2 class="text-xl font-bold text-gray-800 dark:text-white mb-4">Payment Receipt</h2>
                <a href="{{ route('image.receipt', $order->id) }}" target="_blank" class="block">
                    <img src="{{ route('image.receipt', $order->id) }}" alt="Payment Receipt" class="w-full rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                </a>
                <a href="{{ route('image.receipt', $order->id) }}" target="_blank" class="mt-3 inline-block text-xs font-semibold text-primary hover:underline">
                    Open full receipt &rarr;
                </a>
            </div>
        @endif
    </div>
</div>
@endsection
