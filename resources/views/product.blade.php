@extends('layouts.app')

@section('content')
<div class="max-w-6xl mx-auto py-8">
    <nav class="text-xs uppercase tracking-[0.2em] text-gray-400 mb-8 flex items-center gap-2">
        <a href="{{ route('home') }}" class="hover:text-gray-900 dark:hover:text-white">Home</a>
        <span>/</span>
        <a href="{{ route('shop') }}" class="hover:text-gray-900 dark:hover:text-white">Shop</a>
        @if($product->category)
            <span>/</span>
            <a href="{{ route('category.show', $product->category->id) }}" class="hover:text-gray-900 dark:hover:text-white">{{ $product->category->name }}</a>
        @endif
        <span>/</span>
        <span class="text-gray-900 dark:text-white">{{ $product->name }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
        <div class="product-img-wrapper relative aspect-[3/4] rounded-sm overflow-hidden shadow-sm">
            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="w-full h-full object-cover {{ $product->stock <= 0 ? 'grayscale opacity-70' : '' }}" onerror="this.onerror=null;this.src='{{ asset('images/logo.jpg') }}';">
            @if($product->discount_percent > 0)
                <span class="absolute top-4 left-4 bg-red-600 text-white text-xs font-bold uppercase tracking-widest px-3 py-1.5">-{{ $product->discount_percent }}% OFF</span>
            @endif
        </div>

        <div class="glass-card p-8 rounded-sm">
            @if($product->category)
                <p class="text-xs uppercase tracking-[0.25em] text-gray-400 mb-2">{{ $product->category->name }}</p>
            @endif
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-gray-900 dark:text-white mb-4">{{ $product->name }}</h1>

            <div class="flex items-baseline gap-4 mb-6 pb-6 border-b border-gray-100 dark:border-gray-800">
                @if($product->discount_percent > 0)
                    <span class="text-3xl font-bold text-red-600">${{ number_format($product->effectivePrice(), 2) }}</span>
                    <span class="text-lg text-gray-400 line-through">${{ number_format($product->price, 2) }}</span>
                @else
                    <span class="text-3xl font-bold text-gray-900 dark:text-white">${{ number_format($product->price, 2) }}</span>
                @endif

                <span class="ml-auto text-xs font-semibold uppercase tracking-widest px-3 py-1 rounded-full {{ $product->stock > 5 ? 'bg-green-100 text-green-700' : ($product->stock > 0 ? 'bg-yellow-100 text-yellow-700' : 'bg-red-100 text-red-700') }}">
                    {{ $product->stock > 0 ? "In Stock ({$product->stock})" : 'Out of Stock' }}
                </span>
            </div>

            <p class="text-gray-600 dark:text-gray-300 leading-relaxed mb-8">
                {{ $product->description ?: 'Crafted from premium organic cotton for everyday comfort and timeless style.' }}
            </p>

            <div class="flex gap-4">
                <form action="{{ route('cart.add') }}" method="POST" class="flex-1 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-[0.2em] text-gray-500 dark:text-gray-400 mb-2">Size</label>
                            <select name="size" class="w-full bg-white dark:bg-zinc-900 border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white">
                                <option value="S">Small (S)</option>
                                <option value="M" selected>Medium (M)</option>
                                <option value="L">Large (L)</option>
                                <option value="XL">Extra Large (XL)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-[0.2em] text-gray-500 dark:text-gray-400 mb-2">Quantity</label>
                            <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}" {{ $product->stock <= 0 ? 'disabled' : '' }} class="w-full bg-white dark:bg-zinc-900 border border-gray-300 dark:border-gray-700 px-3 py-2.5 text-sm text-gray-900 dark:text-white">
                        </div>
                    </div>

                    @if($product->stock > 0)
                        <button type="submit" class="w-full btn-primary py-4 text-xs font-semibold uppercase tracking-[0.25em] flex items-center justify-center gap-2">
                            <i class="fa-solid fa-cart-shopping"></i> Add to Cart
                        </button>
                    @else
                        <button type="button" disabled class="w-full bg-gray-200 dark:bg-zinc-800 text-gray-500 py-4 text-xs font-semibold uppercase tracking-[0.25em] cursor-not-allowed">
                            Out of Stock
                        </button>
                    @endif
                </form>

                <form action="{{ route('wishlist.toggle') }}" method="POST" class="self-end">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="h-[46px] px-5 border border-gray-300 dark:border-gray-700 hover:border-gray-900 dark:hover:border-white transition flex items-center justify-center" aria-label="Toggle wishlist">
                        <i class="{{ $isWishlisted ? 'fa-solid text-red-500' : 'fa-regular' }} fa-heart text-lg"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    @if($relatedProducts->isNotEmpty())
        <section class="mt-20 pt-14 border-t border-gray-100 dark:border-gray-800">
            <h2 class="font-serif text-3xl font-bold text-gray-900 dark:text-white mb-8">You May Also Like</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    <a href="{{ route('product.show', $rel->id) }}" class="group block">
                        <div class="product-img-wrapper aspect-[3/4] mb-3 overflow-hidden">
                            <img src="{{ $rel->imageUrl() }}" alt="{{ $rel->name }}" class="product-img w-full h-full object-cover" onerror="this.onerror=null;this.src='{{ asset('images/logo.jpg') }}';">
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white group-hover:underline">{{ $rel->name }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">${{ number_format($rel->effectivePrice(), 2) }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
