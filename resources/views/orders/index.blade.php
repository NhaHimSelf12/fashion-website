@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto py-8">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
        <div>
            <p class="text-xs font-medium uppercase tracking-[0.35em] text-gray-400 mb-2">Order History</p>
            <h1 class="font-serif text-4xl font-bold text-gray-900 dark:text-white">My Orders.</h1>
        </div>
        <a href="{{ route('shop') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-500 hover:text-gray-900 dark:hover:text-white">Continue Shopping &rarr;</a>
    </div>

    @if($orders->isEmpty())
        <div class="glass-card p-16 text-center rounded-sm">
            <i class="fa-solid fa-box-open text-5xl text-gray-300 dark:text-gray-700 mb-4"></i>
            <h2 class="font-serif text-2xl font-bold text-gray-900 dark:text-white mb-2">No Orders Yet</h2>
            <p class="text-gray-500 dark:text-gray-400 mb-6">When you place an order, you can track its progress here.</p>
            <a href="{{ route('shop') }}" class="inline-block btn-primary px-8 py-3 text-xs font-semibold uppercase tracking-widest">Explore Shop</a>
        </div>
    @else
        <div class="space-y-4">
            @foreach($orders as $order)
                <div class="glass-card p-6 rounded-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3 mb-1">
                            <span class="font-serif text-lg font-bold text-gray-900 dark:text-white">{{ $order->order_number }}</span>
                            <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-full {{ $order->statusBadgeClass() }}">{{ $order->status }}</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ $order->created_at->format('M d, Y H:i') }} &middot; {{ $order->orderItems->sum('quantity') }} item(s) &middot; Payment: {{ strtoupper($order->payment_method ?? 'khqr') }}
                        </p>
                    </div>
                    <div class="flex items-center justify-between sm:justify-end gap-6">
                        <span class="font-serif text-xl font-bold text-gray-900 dark:text-white">${{ number_format($order->total, 2) }}</span>
                        <a href="{{ route('orders.show', $order->order_number) }}" class="border border-gray-900 dark:border-white text-gray-900 dark:text-white hover:bg-gray-900 hover:text-white dark:hover:bg-white dark:hover:text-gray-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest transition">
                            Details
                        </a>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-8">
            {{ $orders->links() }}
        </div>
    @endif
</div>
@endsection
