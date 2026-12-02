@extends('layouts.app')

@section('content')
<div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-800 dark:text-white">Manage Orders</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Review customer orders, inspect receipts, and update fulfillment status</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="text-gray-500 dark:text-gray-400 hover:text-primary"><i class="fa-solid fa-arrow-left mr-1"></i> Back to Dashboard</a>
</div>

<div class="glass-card p-6 rounded-2xl mb-6">
    <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-col sm:flex-row gap-4 items-end">
        <div class="w-full sm:flex-1">
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Order ID, customer name, or phone..." class="w-full bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg py-2 px-3">
        </div>
        <div class="w-full sm:w-56">
            <label class="block text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">Status</label>
            <select name="status" onchange="this.form.submit()" class="w-full bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg py-2 px-3">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2">
            <button type="submit" class="bg-primary hover:bg-indigo-700 text-white font-medium py-2 px-4 rounded-lg transition">Filter</button>
            @if(request()->hasAny(['search', 'status']))
                <a href="{{ route('admin.orders.index') }}" class="bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 font-medium py-2 px-4 rounded-lg transition">Reset</a>
            @endif
        </div>
    </form>
</div>

<div class="glass-card p-6 rounded-2xl">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300">Order ID</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300">Customer</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300">Items</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300">Payment</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300">Status</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300 text-right">Total</th>
                    <th class="py-3 px-4 font-semibold text-gray-600 dark:text-gray-300 text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                    <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                        <a href="{{ route('admin.orders.show', $order->id) }}" class="hover:underline">{{ $order->order_number }}</a>
                        <div class="text-xs text-gray-400">{{ $order->created_at->format('M d, Y H:i') }}</div>
                    </td>
                    <td class="py-3 px-4">
                        <div class="font-medium text-gray-800 dark:text-gray-200">{{ $order->name }}</div>
                        <div class="text-xs text-gray-400">{{ $order->phone }}</div>
                    </td>
                    <td class="py-3 px-4 text-sm">{{ $order->orderItems->sum('quantity') }} pcs</td>
                    <td class="py-3 px-4 text-xs uppercase font-semibold">{{ $order->payment_method ?? 'khqr' }}</td>
                    <td class="py-3 px-4">
                        <span class="px-2.5 py-1 text-xs rounded-full font-semibold {{ $order->statusBadgeClass() }}">
                            {{ ucfirst($order->status) }}
                        </span>
                    </td>
                    <td class="py-3 px-4 font-bold text-right">${{ number_format($order->total, 2) }}</td>
                    <td class="py-3 px-4 text-right">
                        <a href="{{ route('admin.orders.show', $order->id) }}" class="inline-flex items-center gap-1 bg-gray-900 dark:bg-white text-white dark:text-gray-900 px-3 py-1.5 rounded-lg text-xs font-semibold">
                            <i class="fa-solid fa-eye"></i> View
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="py-8 text-center text-gray-500 dark:text-gray-400">No orders found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        {{ $orders->links() }}
    </div>
</div>
@endsection
