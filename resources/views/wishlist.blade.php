@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-8">
    <div class="mb-10 text-center">
        <p class="text-xs font-medium uppercase tracking-[0.35em] text-gray-400 mb-2">Saved Items</p>
        <h1 class="font-serif text-4xl sm:text-5xl font-bold text-gray-900 dark:text-white">Your Wishlist.</h1>
    </div>

    @if($wishlists->isEmpty())
        <div class="max-w-xl mx-auto text-center py-20">
            <i class="fa-regular fa-heart text-6xl text-gray-200 dark:text-gray-800 mb-6"></i>
            <h2 class="font-serif text-2xl font-bold text-gray-900 dark:text-white mb-3">Your Wishlist is Empty</h2>
            <p class="text-gray-500 dark:text-gray-400 font-light mb-8">Save pieces you love while browsing the shop.</p>
            <a href="{{ route('shop') }}" class="inline-block btn-primary px-10 py-4 rounded-sm text-sm font-semibold uppercase tracking-widest">Explore Shop</a>
        </div>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($wishlists as $wish)
                @if($wish->product)
                    @php $product = $wish->product; @endphp
                    <div class="glass-card rounded-sm overflow-hidden flex flex-col">
                        <a href="{{ route('product.show', $product->id) }}" class="product-img-wrapper aspect-[3/4] block">
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/logo.jpg') }}';">
                        </a>
                        <div class="p-4 flex-1 flex flex-col justify-between gap-4">
                            <div>
                                <a href="{{ route('product.show', $product->id) }}" class="font-semibold text-sm text-gray-900 dark:text-white hover:underline block">{{ $product->name }}</a>
                                <p class="text-sm font-bold text-gray-700 dark:text-gray-300 mt-1">${{ number_format($product->effectivePrice(), 2) }}</p>
                            </div>
                            <div class="flex gap-2">
                                <form action="{{ route('cart.add') }}" method="POST" class="flex-1">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button type="submit" {{ $product->stock <= 0 ? 'disabled' : '' }} class="w-full btn-primary py-2 text-[10px] font-semibold uppercase tracking-widest disabled:opacity-50">
                                        {{ $product->stock > 0 ? 'Add to Cart' : 'Out of Stock' }}
                                    </button>
                                </form>
                                <form action="{{ route('wishlist.toggle') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button type="submit" class="px-3 py-2 border border-gray-200 dark:border-gray-700 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 text-xs" title="Remove">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
