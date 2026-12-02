@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-8">
    <div class="flex justify-between items-center mb-8">
        <div>
            <p class="text-xs font-medium uppercase tracking-[0.35em] text-gray-400 mb-1">Order Details</p>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white">{{ $order->order_number }}</h1>
        </div>
        <a href="{{ route('orders.index') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-500 hover:text-gray-900 dark:hover:text-white">&larr; Back to Orders</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 space-y-6">
            <div class="glass-card p-6 rounded-sm">
                <div class="flex justify-between items-center pb-4 mb-4 border-b border-gray-100 dark:border-gray-800">
                    <h2 class="font-serif text-xl font-bold text-gray-900 dark:text-white">Items</h2>
                    <span class="px-3 py-1 text-xs font-bold uppercase tracking-wider rounded-full {{ $order->statusBadgeClass() }}">{{ $order->status }}</span>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach($order->orderItems as $item)
                        <div class="py-4 flex items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                @if($item->product)
                                    <img src="{{ $item->product->imageUrl() }}" alt="{{ $item->product->name }}" class="w-16 h-20 object-cover bg-gray-100 dark:bg-zinc-800" onerror="this.onerror=null;this.src='{{ asset('images/logo.jpg') }}';">
                                @endif
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ $item->product ? $item->product->name : 'Deleted Product' }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Size: {{ $item->size ?? $order->size }} &middot; Qty: {{ $item->quantity }}</p>
                                </div>
                            </div>
                            <p class="font-serif font-bold text-gray-900 dark:text-white">${{ number_format($item->price * $item->quantity, 2) }}</p>
                        </div>
                    @endforeach
                </div>

                <div class="pt-4 mt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                    <span class="text-sm font-semibold uppercase tracking-widest text-gray-500">Total Paid</span>
                    <span class="font-serif text-2xl font-bold text-gray-900 dark:text-white">${{ number_format($order->total, 2) }}</span>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="glass-card p-6 rounded-sm text-sm space-y-3">
                <h2 class="font-serif text-xl font-bold text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-800">Shipping & Payment</h2>
                <p><span class="text-gray-400 block text-xs uppercase">Recipient</span><strong>{{ $order->name }}</strong></p>
                <p><span class="text-gray-400 block text-xs uppercase">Phone</span>{{ $order->phone }}</p>
                <p><span class="text-gray-400 block text-xs uppercase">Address</span>{{ $order->address }}</p>
                <p><span class="text-gray-400 block text-xs uppercase">Method</span>{{ strtoupper($order->payment_method ?? 'khqr') }}</p>
                <p><span class="text-gray-400 block text-xs uppercase">Placed On</span>{{ $order->created_at->format('M d, Y H:i') }}</p>
            </div>

            @if($order->payment_receipt)
                <div class="glass-card p-6 rounded-sm">
                    <h2 class="font-serif text-lg font-bold text-gray-900 dark:text-white mb-3">Payment Receipt</h2>
                    <a href="{{ route('image.receipt', $order->id) }}" target="_blank">
                        <img src="{{ route('image.receipt', $order->id) }}" alt="Payment Receipt" class="w-full rounded-sm border border-gray-200 dark:border-gray-700">
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
