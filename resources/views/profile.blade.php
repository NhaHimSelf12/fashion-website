@extends('layouts.app')

@section('content')
<div class="max-w-4xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-8">
    <div class="md:col-span-1">
        <div class="glass-card rounded-3xl overflow-hidden">
            <div class="h-32 bg-gradient-to-r from-primary to-secondary relative">
                <div class="absolute -bottom-16 left-1/2 transform -translate-x-1/2">
                    <div class="w-32 h-32 rounded-full border-4 border-white bg-white overflow-hidden shadow-lg">
                        @if($user->avatar)
                            <img src="{{ str_starts_with($user->avatar, 'data:') || str_starts_with($user->avatar, 'http') ? $user->avatar : asset($user->avatar) }}" alt="Profile" class="w-full h-full object-cover" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random&size=128';">
                        @else
                            <img src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random&size=128" alt="Profile" class="w-full h-full object-cover">
                        @endif
                    </div>
                </div>
            </div>
            
            <div class="pt-20 pb-8 px-8 text-center">
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $user->name }}</h1>
                <p class="text-gray-500 dark:text-gray-400 mt-1">{{ $user->email }}</p>
                <span class="inline-block mt-2 px-3 py-1 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs font-bold rounded-full uppercase">{{ $user->role }}</span>
                
                <form action="{{ route('logout') }}" method="POST" class="mt-6">
                    @csrf
                    <button type="submit" class="w-full bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 font-bold py-2.5 px-4 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors border border-red-100 dark:border-red-800/50">
                        <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="md:col-span-2">
        <div class="glass-card rounded-3xl p-8">
            <h2 class="text-2xl font-bold mb-6">Edit Profile</h2>
            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-200 text-sm font-bold mb-2">Profile Image</label>
                    <input type="file" name="avatar" accept="image/*" class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-primary file:text-white hover:file:bg-indigo-700 transition">
                    @error('avatar')<p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-200 text-sm font-bold mb-2">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    @error('name')<p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-200 text-sm font-bold mb-2">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    @error('email')<p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="mb-4">
                    <label class="block text-gray-700 dark:text-gray-200 text-sm font-bold mb-2">New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                    @error('password')<p class="text-red-500 text-xs italic mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="mb-6">
                    <label class="block text-gray-700 dark:text-gray-200 text-sm font-bold mb-2">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="w-full px-3 py-2 bg-white dark:bg-gray-700 text-gray-900 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent">
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-primary to-secondary hover:from-indigo-700 hover:to-pink-600 text-white font-bold py-3 px-4 rounded-lg focus:outline-none focus:shadow-outline transition-all transform hover:scale-[1.02]">
                    Update Profile
                </button>
            </form>
        </div>

        <div class="glass-card rounded-3xl p-8 mt-8">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Recent Orders</h2>
                <a href="{{ route('orders.index') }}" class="text-xs font-semibold uppercase tracking-widest text-gray-500 hover:text-gray-900 dark:hover:text-white">View All &rarr;</a>
            </div>
            @if(isset($recentOrders) && $recentOrders->isNotEmpty())
                <div class="space-y-4">
                    @foreach($recentOrders as $order)
                        <a href="{{ route('orders.show', $order->order_number) }}" class="flex items-center justify-between p-4 rounded-xl border border-gray-100 dark:border-gray-800 hover:border-gray-300 dark:hover:border-gray-600 transition">
                            <div>
                                <p class="font-bold text-gray-900 dark:text-white">{{ $order->order_number }}</p>
                                <p class="text-xs text-gray-400">{{ $order->created_at->format('M d, Y H:i') }} &middot; {{ $order->orderItems->sum('quantity') }} item(s)</p>
                            </div>
                            <div class="text-right">
                                <span class="inline-block px-2.5 py-0.5 text-[10px] font-bold uppercase rounded-full {{ $order->statusBadgeClass() }}">{{ $order->status }}</span>
                                <p class="font-bold text-gray-900 dark:text-white mt-1">${{ number_format($order->total, 2) }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">You have not placed any orders yet.</p>
            @endif
        </div>
    </div>
</div>
@endsection
