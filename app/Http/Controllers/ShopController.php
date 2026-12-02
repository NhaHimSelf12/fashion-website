<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Wishlist;
use App\Services\ReceiptVerificationService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ShopController extends Controller
{
    public function __construct(
        private TelegramService $telegramService,
        private ReceiptVerificationService $receiptVerifier
    ) {}

    public function index()
    {
        $newArrivals = Product::latest()->take(4)->get();
        $wishlistIds = Auth::check() ? Auth::user()->wishlistedProductIds() : [];
        return view('home', compact('newArrivals', 'wishlistIds'));
    }

    public function shop(Request $request)
    {
        $categories = Category::orderBy('name')->get();
        $products = $this->filteredProductsQuery($request)->paginate(12)->withQueryString();
        $wishlistIds = Auth::check() ? Auth::user()->wishlistedProductIds() : [];

        return view('shop', [
            'products' => $products,
            'categories' => $categories,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function category()
    {
        $categories = Category::with('products')->get();
        return view('category', ['categories' => $categories]);
    }

    public function showCategory(Request $request, $id)
    {
        $category = Category::findOrFail($id);
        $categories = Category::orderBy('name')->get();
        $products = $this->filteredProductsQuery($request, (int) $id)->paginate(12)->withQueryString();
        $wishlistIds = Auth::check() ? Auth::user()->wishlistedProductIds() : [];

        return view('shop', [
            'products' => $products,
            'categories' => $categories,
            'categoryName' => $category->name,
            'activeCategoryId' => (int) $id,
            'wishlistIds' => $wishlistIds,
        ]);
    }

    public function showProduct($id)
    {
        $product = Product::with('category')->findOrFail($id);
        $relatedProducts = Product::where('id', '!=', $product->id)
            ->when($product->category_id, fn ($q) => $q->where('category_id', $product->category_id))
            ->latest()
            ->take(4)
            ->get();
        $isWishlisted = Auth::check()
            ? Wishlist::where('user_id', Auth::id())->where('product_id', $product->id)->exists()
            : false;

        return view('product', compact('product', 'relatedProducts', 'isWishlisted'));
    }

    private function filteredProductsQuery(Request $request, ?int $fixedCategoryId = null)
    {
        $query = Product::query();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categoryId = $fixedCategoryId ?? ($request->filled('category') ? (int) $request->input('category') : null);
        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($request->boolean('on_sale')) {
            $query->where('discount_percent', '>', 0);
        }

        if ($request->filled('min_price') && is_numeric($request->input('min_price'))) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price') && is_numeric($request->input('max_price'))) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        return match ($request->input('sort', 'latest')) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };
    }

    public function profile()
    {
        $user = Auth::user();
        $recentOrders = Order::where('user_id', $user->id)
            ->with('orderItems.product')
            ->latest()
            ->take(5)
            ->get();

        return view('profile', compact('user', 'recentOrders'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user->name = $request->name;
        $user->email = $request->email;

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        if ($request->hasFile('avatar')) {
            $image = $request->file('avatar');
            $base64 = base64_encode(file_get_contents($image->path()));
            $mime = $image->getClientMimeType();
            $user->avatar = 'data:' . $mime . ';base64,' . $base64;
        }

        $user->save();

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    public function orders()
    {
        $orders = Order::where('user_id', Auth::id())
            ->with('orderItems.product')
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function showOrder(string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)
            ->where('user_id', Auth::id())
            ->with('orderItems.product')
            ->firstOrFail();

        return view('orders.show', compact('order'));
    }

    public function wishlist()
    {
        $wishlists = Wishlist::where('user_id', Auth::id())
            ->with('product')
            ->latest()
            ->get();

        return view('wishlist', compact('wishlists'));
    }

    public function toggleWishlist(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
        ]);

        $productId = (int) $request->input('product_id');
        $existing = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $productId)
            ->first();

        if ($existing) {
            $existing->delete();
            $wishlisted = false;
            $message = 'Removed from wishlist.';
        } else {
            Wishlist::create([
                'user_id' => Auth::id(),
                'product_id' => $productId,
            ]);
            $wishlisted = true;
            $message = 'Added to wishlist.';
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'wishlisted' => $wishlisted,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    public function cart()
    {
        $cart = session()->get('cart', []);
        $total = $this->calculateCartTotal($cart);

        return view('cart', ['cart' => $cart, 'total' => $total]);
    }

    public function addToCart(Request $request)
    {
        $id = (int) $request->input('product_id');
        $size = strtoupper((string) $request->input('size', 'M'));
        if (!in_array($size, ['S', 'M', 'L', 'XL'], true)) {
            $size = 'M';
        }
        $qtyToAdd = max(1, min(20, (int) $request->input('quantity', 1)));

        $product = Product::find($id);
        if (!$product) {
            return $this->cartErrorResponse($request, 'Product not found.');
        }

        if ($product->stock <= 0) {
            return $this->cartErrorResponse($request, 'This product is currently out of stock.');
        }

        $cart = session()->get('cart', []);
        $cartKey = "{$product->id}_{$size}";

        $existingProductQty = $this->totalQuantityInCartForProduct($cart, $product->id);
        if ($existingProductQty + $qtyToAdd > $product->stock) {
            return $this->cartErrorResponse($request, "Only {$product->stock} item(s) available in stock.");
        }

        if (isset($cart[$cartKey])) {
            $cart[$cartKey]['quantity'] += $qtyToAdd;
            $cart[$cartKey]['price'] = $product->effectivePrice();
        } else {
            $cart[$cartKey] = [
                'product_id' => $product->id,
                'size' => $size,
                'name' => $product->name,
                'price' => $product->effectivePrice(),
                'image' => $product->imageUrl(),
                'quantity' => $qtyToAdd,
            ];
        }

        session()->put('cart', $cart);

        if ($request->ajax() || $request->wantsJson()) {
            $cartQty = array_sum(array_column($cart, 'quantity'));
            return response()->json([
                'success' => true,
                'message' => 'Product added to cart successfully!',
                'cart_count' => $cartQty,
            ]);
        }

        return redirect()->route('cart')->with('success', 'Product added to cart successfully!');
    }

    public function updateCart(Request $request)
    {
        $request->validate([
            'cart_key' => 'required|string',
            'quantity' => 'required|integer|min:1|max:99',
            'size' => 'nullable|string|in:S,M,L,XL',
        ]);

        $cart = session()->get('cart', []);
        $oldKey = $request->input('cart_key');

        if (!isset($cart[$oldKey])) {
            return back()->with('error', 'Cart item not found.');
        }

        $item = $cart[$oldKey];
        $productId = (int) ($item['product_id'] ?? $oldKey);
        $product = Product::find($productId);

        if (!$product || $product->stock <= 0) {
            unset($cart[$oldKey]);
            session()->put('cart', $cart);
            return back()->with('error', 'Product is no longer available and was removed.');
        }

        $requestedQty = (int) $request->input('quantity');
        $otherQty = $this->totalQuantityInCartForProduct($cart, $productId, $oldKey);

        if ($otherQty + $requestedQty > $product->stock) {
            return back()->with('error', "Only {$product->stock} item(s) available for {$product->name}.");
        }

        $newSize = strtoupper((string) ($request->input('size') ?? ($item['size'] ?? 'M')));
        $newKey = "{$productId}_{$newSize}";

        $item['quantity'] = $requestedQty;
        $item['size'] = $newSize;
        $item['price'] = $product->effectivePrice();

        unset($cart[$oldKey]);
        if ($newKey !== $oldKey && isset($cart[$newKey])) {
            $cart[$newKey]['quantity'] += $requestedQty;
        } else {
            $cart[$newKey] = $item;
        }

        session()->put('cart', $cart);

        return back()->with('success', 'Cart updated.');
    }

    public function removeFromCart(Request $request)
    {
        $cart = session()->get('cart', []);
        $cartKey = $request->input('cart_key');
        $productId = $request->input('product_id');

        if ($cartKey && isset($cart[$cartKey])) {
            unset($cart[$cartKey]);
        } elseif ($productId) {
            if (isset($cart[$productId])) {
                unset($cart[$productId]);
            } else {
                foreach ($cart as $key => $item) {
                    if ((string) ($item['product_id'] ?? '') === (string) $productId) {
                        unset($cart[$key]);
                    }
                }
            }
        }

        session()->put('cart', $cart);

        return back()->with('success', 'Product removed from cart.');
    }

    public function checkout(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'size' => 'nullable|string|in:S,M,L,XL',
            'address' => 'required|string',
            'receipt' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('shop')->with('error', 'Your cart is empty.');
        }

        // Compute expected total and pre-check stock before running external AI OCR
        $stockError = $this->validateCartStock($cart);
        if ($stockError) {
            return back()->with('error', $stockError);
        }

        $total = $this->calculateLiveCartTotal($cart);
        $receiptFile = $request->file('receipt');
        $receiptHash = hash_file('sha256', $receiptFile->path());

        $duplicateReceipt = Order::where('receipt_hash', $receiptHash)
            ->where('status', '!=', 'cancelled')
            ->exists();
        if ($duplicateReceipt) {
            return back()->with('error', 'This payment receipt has already been used for another order.');
        }

        // AI Receipt Verification (only runs when GEMINI_API_KEY is configured)
        $verification = $this->receiptVerifier->verify($receiptFile, $total);
        if (!$verification['ok']) {
            return back()->with('error', $verification['error']);
        }

        $receiptStoredValue = $this->persistReceipt($receiptFile);

        try {
            [$order, $itemsText] = DB::transaction(function () use ($request, $cart, $receiptStoredValue, $receiptHash) {
                return $this->createOrderWithItems(
                    $cart,
                    [
                        'name' => $request->name,
                        'phone' => $request->phone,
                        'size' => $request->input('size'),
                        'address' => $request->address,
                    ],
                    'khqr',
                    'pending',
                    null,
                    $receiptStoredValue,
                    $receiptHash
                );
            });
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $this->telegramService->sendOrderAlert(
            $order,
            $itemsText,
            $receiptFile->path(),
            '🛍️ *New Order Received!*',
            $verification['note'] ?? null
        );

        session()->forget('cart');
        $this->storeLastOrderInSession($order);

        return redirect()->route('success');
    }

    public function checkoutStripe(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'size' => 'nullable|string|in:S,M,L,XL',
            'address' => 'required|string',
        ]);

        $cart = session()->get('cart', []);
        if (empty($cart)) {
            return redirect()->route('shop')->with('error', 'Your cart is empty.');
        }

        $stockError = $this->validateCartStock($cart);
        if ($stockError) {
            return back()->with('error', $stockError);
        }

        $stripeSecret = config('services.stripe.secret');
        if (empty($stripeSecret)) {
            return back()->with('error', 'Stripe is not configured yet.');
        }

        \Stripe\Stripe::setApiKey($stripeSecret);

        $lineItems = [];
        foreach ($cart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? $key);
            $product = Product::find($productId);
            $unitPrice = $product ? $product->effectivePrice() : (float) $item['price'];
            $sizeLabel = $item['size'] ?? ($request->input('size') ?? 'M');

            $lineItems[] = [
                'price_data' => [
                    'currency' => 'usd',
                    'product_data' => [
                        'name' => "{$item['name']} (Size: {$sizeLabel})",
                    ],
                    'unit_amount' => (int) round($unitPrice * 100),
                ],
                'quantity' => (int) $item['quantity'],
            ];
        }

        session()->put('stripe_checkout_data', $request->only(['name', 'phone', 'size', 'address']));

        try {
            $session = \Stripe\Checkout\Session::create([
                'payment_method_types' => ['card'],
                'line_items' => $lineItems,
                'mode' => 'payment',
                'success_url' => route('checkout.stripe.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('checkout.stripe.cancel'),
            ]);

            return redirect($session->url);
        } catch (\Exception $e) {
            return back()->with('error', 'Stripe error: ' . $e->getMessage());
        }
    }

    public function stripeSuccess(Request $request)
    {
        $sessionId = $request->query('session_id');
        if (empty($sessionId) || !is_string($sessionId)) {
            return redirect()->route('cart')->with('error', 'Missing payment verification session.');
        }

        // Idempotency check if user refreshes the success callback URL
        $existingOrder = Order::where('stripe_session_id', $sessionId)->first();
        if ($existingOrder) {
            if ($existingOrder->user_id === Auth::id()) {
                $this->storeLastOrderInSession($existingOrder);
                return redirect()->route('success');
            }
            return redirect()->route('shop')->with('error', 'Invalid checkout session.');
        }

        $cart = session()->get('cart', []);
        $checkoutData = session()->get('stripe_checkout_data');

        if (empty($cart) || empty($checkoutData)) {
            return redirect()->route('shop')->with('error', 'Invalid checkout session.');
        }

        $stripeSecret = config('services.stripe.secret');
        if (empty($stripeSecret)) {
            return redirect()->route('cart')->with('error', 'Stripe is not configured yet.');
        }

        try {
            \Stripe\Stripe::setApiKey($stripeSecret);
            $stripeSession = \Stripe\Checkout\Session::retrieve($sessionId);
        } catch (\Exception $e) {
            return redirect()->route('cart')->with('error', 'Unable to verify Stripe payment: ' . $e->getMessage());
        }

        if (($stripeSession->payment_status ?? null) !== 'paid') {
            return redirect()->route('cart')->with('error', 'Payment has not been completed.');
        }

        try {
            [$order, $itemsText] = DB::transaction(function () use ($cart, $checkoutData, $sessionId) {
                return $this->createOrderWithItems(
                    $cart,
                    $checkoutData,
                    'stripe',
                    'paid via card',
                    $sessionId
                );
            });
        } catch (\DomainException $e) {
            return redirect()->route('cart')->with('error', $e->getMessage());
        }

        $this->telegramService->sendOrderAlert($order, $itemsText, null, '💳 *New Credit Card Order!*');

        session()->forget(['cart', 'stripe_checkout_data']);
        $this->storeLastOrderInSession($order);

        return redirect()->route('success');
    }

    public function stripeCancel()
    {
        return redirect()->route('cart')->with('error', 'Payment was cancelled.');
    }

    public function success()
    {
        $order = session()->get('last_order');

        if (!$order) {
            return redirect()->route('home');
        }

        return view('success', ['order' => $order]);
    }

    private function cartErrorResponse(Request $request, string $message)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }

    private function totalQuantityInCartForProduct(array $cart, int $productId, ?string $excludeKey = null): int
    {
        $sum = 0;
        foreach ($cart as $key => $item) {
            if ($excludeKey !== null && (string) $key === (string) $excludeKey) {
                continue;
            }
            $itemProductId = (int) ($item['product_id'] ?? $key);
            if ($itemProductId === $productId) {
                $sum += (int) ($item['quantity'] ?? 0);
            }
        }
        return $sum;
    }

    private function calculateCartTotal(array $cart): float
    {
        return round(array_reduce($cart, function ($carry, $item) {
            return $carry + ((float) $item['price'] * (int) $item['quantity']);
        }, 0.0), 2);
    }

    private function calculateLiveCartTotal(array $cart): float
    {
        $total = 0.0;
        foreach ($cart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? $key);
            $product = Product::find($productId);
            $price = $product ? $product->effectivePrice() : (float) $item['price'];
            $total += $price * (int) $item['quantity'];
        }
        return round($total, 2);
    }

    private function validateCartStock(array $cart): ?string
    {
        $requestedPerProduct = [];
        foreach ($cart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? $key);
            $requestedPerProduct[$productId] = ($requestedPerProduct[$productId] ?? 0) + (int) $item['quantity'];
        }

        $products = Product::whereIn('id', array_keys($requestedPerProduct))->get()->keyBy('id');
        foreach ($requestedPerProduct as $productId => $qty) {
            $product = $products->get($productId);
            if (!$product) {
                return 'One of the products in your cart is no longer available.';
            }
            if ($product->stock < $qty) {
                return "Insufficient stock for {$product->name} (available: {$product->stock}).";
            }
        }

        return null;
    }

    private function persistReceipt($receiptFile): string
    {
        $isServerless = !empty($_SERVER['VERCEL']) || !empty($_ENV['VERCEL']) || env('VERCEL');

        if (!$isServerless) {
            try {
                return $receiptFile->store('receipts', 'public');
            } catch (\Throwable $e) {
                // Fall back to base64 storage when filesystem is read-only
            }
        }

        $mime = $receiptFile->getClientMimeType() ?: 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($receiptFile->path()));
    }

    /**
     * Create an order, its items, and atomically decrement stock inside a transaction.
     *
     * @return array{0: Order, 1: string}
     */
    private function createOrderWithItems(
        array $cart,
        array $customerData,
        string $paymentMethod,
        string $status,
        ?string $stripeSessionId = null,
        ?string $paymentReceipt = null,
        ?string $receiptHash = null
    ): array {
        $productIds = [];
        foreach ($cart as $key => $item) {
            $productIds[] = (int) ($item['product_id'] ?? $key);
        }
        $products = Product::whereIn('id', array_unique($productIds))->get()->keyBy('id');

        $total = 0.0;
        $sizes = [];
        $linePayloads = [];

        foreach ($cart as $key => $item) {
            $productId = (int) ($item['product_id'] ?? $key);
            $qty = (int) $item['quantity'];
            $size = $item['size'] ?? ($customerData['size'] ?? 'M');
            $product = $products->get($productId);

            if (!$product) {
                throw new \DomainException('A product in your cart no longer exists.');
            }

            $affected = Product::where('id', $product->id)
                ->where('stock', '>=', $qty)
                ->decrement('stock', $qty);

            if ($affected === 0) {
                $freshStock = (int) Product::where('id', $product->id)->value('stock');
                throw new \DomainException("Insufficient stock for {$product->name} (available: {$freshStock}).");
            }

            $unitPrice = $product->effectivePrice();
            $total += $unitPrice * $qty;
            $sizes[] = $size;

            $linePayloads[] = [
                'product' => $product,
                'size' => $size,
                'quantity' => $qty,
                'price' => $unitPrice,
            ];
        }

        $total = round($total, 2);
        $uniqueSizes = array_values(array_unique(array_filter($sizes)));
        $orderSize = !empty($customerData['size'])
            ? $customerData['size']
            : (count($uniqueSizes) === 1 ? $uniqueSizes[0] : implode(', ', $uniqueSizes));

        $orderNumber = 'ORD-' . strtoupper(uniqid());

        $order = Order::create([
            'user_id' => Auth::id(),
            'order_number' => $orderNumber,
            'name' => $customerData['name'],
            'phone' => $customerData['phone'],
            'size' => $orderSize ?: 'M',
            'address' => $customerData['address'],
            'total' => $total,
            'payment_method' => $paymentMethod,
            'stripe_session_id' => $stripeSessionId,
            'status' => $status,
            'payment_receipt' => $paymentReceipt,
            'receipt_hash' => $receiptHash,
        ]);

        $itemsText = '';
        foreach ($linePayloads as $line) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $line['product']->id,
                'size' => $line['size'],
                'quantity' => $line['quantity'],
                'price' => $line['price'],
            ]);
            $lineSubtotal = number_format($line['price'] * $line['quantity'], 2);
            $itemsText .= "- {$line['product']->name} [{$line['size']}] (x{$line['quantity']}) - \${$lineSubtotal}\n";
        }

        return [$order, $itemsText];
    }

    private function storeLastOrderInSession(Order $order): void
    {
        session()->put('last_order', [
            'order_id' => $order->order_number,
            'name' => $order->name,
            'phone' => $order->phone,
            'size' => $order->size,
            'address' => $order->address,
            'total' => $order->total,
        ]);
    }
}
