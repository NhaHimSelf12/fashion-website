<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EcommerceCoreTest extends TestCase
{
    use RefreshDatabase;

    private function createCustomer(): User
    {
        return User::factory()->create(['role' => 'customer']);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function createProduct(array $overrides = []): Product
    {
        $category = Category::create(['name' => 'Tees']);

        return Product::create(array_merge([
            'category_id' => $category->id,
            'name' => 'Classic Cotton Tee',
            'description' => '100% organic cotton',
            'price' => 25.00,
            'stock' => 10,
            'discount_percent' => 0,
        ], $overrides));
    }

    public function test_admin_routes_require_admin_role(): void
    {
        $customer = $this->createCustomer();
        $admin = $this->createAdmin();

        $this->actingAs($customer)
            ->get(route('admin.orders.index'))
            ->assertRedirect(route('home'));

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertOk();
    }

    public function test_product_detail_and_shop_filters_render(): void
    {
        $product = $this->createProduct([
            'name' => 'Oversized Heavy Tee',
            'discount_percent' => 20,
        ]);

        $this->get(route('shop', ['on_sale' => 1, 'search' => 'Heavy']))
            ->assertOk()
            ->assertSee('Oversized Heavy Tee');

        $this->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee('Oversized Heavy Tee')
            ->assertSee('100% organic cotton');
    }

    public function test_cart_add_update_and_stock_enforcement(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock' => 3]);

        $this->actingAs($user)
            ->post(route('cart.add'), [
                'product_id' => $product->id,
                'size' => 'L',
                'quantity' => 2,
            ])
            ->assertRedirect(route('cart'));

        $cart = session('cart');
        $this->assertArrayHasKey("{$product->id}_L", $cart);
        $this->assertEquals(2, $cart["{$product->id}_L"]['quantity']);

        // Exceeding stock should fail with error
        $this->actingAs($user)
            ->post(route('cart.update'), [
                'cart_key' => "{$product->id}_L",
                'size' => 'L',
                'quantity' => 5,
            ])
            ->assertSessionHas('error');

        // Updating within stock should succeed
        $this->actingAs($user)
            ->post(route('cart.update'), [
                'cart_key' => "{$product->id}_L",
                'size' => 'XL',
                'quantity' => 3,
            ])
            ->assertSessionHas('success');

        $updatedCart = session('cart');
        $this->assertArrayHasKey("{$product->id}_XL", $updatedCart);
        $this->assertEquals(3, $updatedCart["{$product->id}_XL"]['quantity']);
    }

    public function test_khqr_checkout_decrements_stock_and_blocks_duplicate_receipt(): void
    {
        Http::fake();
        Storage::fake('public');
        config(['services.gemini.api_key' => null]);

        $user = $this->createCustomer();
        $product = $this->createProduct(['price' => 20.00, 'discount_percent' => 10, 'stock' => 5]);

        $this->actingAs($user)->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 2,
        ]);

        $receipt = UploadedFile::fake()->image('receipt.jpg');

        $this->actingAs($user)
            ->post(route('checkout'), [
                'name' => 'Sokha',
                'phone' => '012345678',
                'address' => 'Phnom Penh',
                'receipt' => $receipt,
            ])
            ->assertRedirect(route('success'));

        $product->refresh();
        $this->assertEquals(3, $product->stock);

        $order = Order::first();
        $this->assertNotNull($order);
        $this->assertEquals(36.00, (float) $order->total); // 2 * (20 * 0.9)
        $this->assertEquals('khqr', $order->payment_method);

        // Reuse same receipt file for a second order -> blocked
        $this->actingAs($user)->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->post(route('checkout'), [
                'name' => 'Sokha',
                'phone' => '012345678',
                'address' => 'Phnom Penh',
                'receipt' => $receipt,
            ])
            ->assertSessionHas('error');

        $this->assertEquals(1, Order::count());
    }

    public function test_stripe_success_requires_valid_session_id(): void
    {
        $user = $this->createCustomer();
        $product = $this->createProduct(['stock' => 5]);

        $this->actingAs($user)->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 1,
        ]);

        $this->actingAs($user)
            ->withSession(['stripe_checkout_data' => [
                'name' => 'Test',
                'phone' => '012345678',
                'address' => 'PP',
            ]])
            ->get(route('checkout.stripe.success'))
            ->assertRedirect(route('cart'))
            ->assertSessionHas('error');

        $this->assertEquals(0, Order::count());
    }

    public function test_wishlist_toggle_and_customer_order_isolation(): void
    {
        $owner = $this->createCustomer();
        $other = $this->createCustomer();
        $product = $this->createProduct();

        $this->actingAs($owner)
            ->postJson(route('wishlist.toggle'), ['product_id' => $product->id])
            ->assertOk()
            ->assertJson(['wishlisted' => true]);

        $this->actingAs($owner)
            ->get(route('wishlist.index'))
            ->assertOk()
            ->assertSee($product->name);

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'ORD-TEST01',
            'name' => 'Owner',
            'phone' => '011223344',
            'size' => 'M',
            'address' => 'Phnom Penh',
            'total' => 25.00,
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->get(route('orders.show', $order->order_number))
            ->assertOk()
            ->assertSee('ORD-TEST01');

        $this->actingAs($other)
            ->get(route('orders.show', $order->order_number))
            ->assertNotFound();
    }

    public function test_admin_order_cancel_and_telegram_webhook_restore_stock(): void
    {
        Http::fake();
        $admin = $this->createAdmin();
        $product = $this->createProduct(['stock' => 8]);

        $order = Order::create([
            'user_id' => $admin->id,
            'order_number' => 'ORD-ADM01',
            'name' => 'Customer A',
            'phone' => '012999888',
            'size' => 'L',
            'address' => 'Siem Reap',
            'total' => 50.00,
            'status' => 'pending',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'size' => 'L',
            'quantity' => 2,
            'price' => 25.00,
        ]);

        // Cancel via Admin panel -> restores stock from 8 to 10
        $this->actingAs($admin)
            ->patch(route('admin.orders.updateStatus', $order->id), ['status' => 'cancelled'])
            ->assertSessionHas('success');

        $this->assertEquals('cancelled', $order->fresh()->status);
        $this->assertEquals(10, $product->fresh()->stock);

        // Re-confirm via Telegram webhook -> decrements stock back to 8
        $this->postJson(route('telegram.webhook'), [
            'callback_query' => [
                'id' => 'cb123',
                'data' => "confirm_order:{$order->id}",
                'message' => [
                    'chat' => ['id' => 12345],
                    'message_id' => 99,
                ],
            ],
        ])->assertOk();

        $this->assertEquals('confirmed', $order->fresh()->status);
        $this->assertEquals(8, $product->fresh()->stock);
    }

    public function test_khqr_settings_and_receipt_image_authorization(): void
    {
        $admin = $this->createAdmin();
        $owner = $this->createCustomer();
        $other = $this->createCustomer();

        $khqrFile = UploadedFile::fake()->image('khqr.jpg');
        $this->actingAs($admin)
            ->post(route('admin.settings.updateKhqr'), ['khqr_image' => $khqrFile])
            ->assertSessionHas('success');

        $this->get(route('image.khqr'))->assertOk();

        // Admin category create route redirects instead of crashing on missing view
        $this->actingAs($admin)
            ->get(route('admin.categories.create'))
            ->assertRedirect(route('admin.categories.index'));

        $base64Receipt = 'data:image/png;base64,' . base64_encode(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
        );

        $order = Order::create([
            'user_id' => $owner->id,
            'order_number' => 'ORD-RCPT1',
            'name' => 'Owner',
            'phone' => '012000111',
            'size' => 'M',
            'address' => 'Phnom Penh',
            'total' => 20.00,
            'status' => 'pending',
            'payment_receipt' => $base64Receipt,
        ]);

        $this->actingAs($owner)->get(route('image.receipt', $order->id))->assertOk();
        $this->actingAs($admin)->get(route('image.receipt', $order->id))->assertOk();
        $this->actingAs($other)->get(route('image.receipt', $order->id))->assertForbidden();
    }

    public function test_receipt_verification_rejects_on_ai_fail(): void
    {
        Storage::fake('public');
        config(['services.gemini.api_key' => 'test-gemini-key']);

        $user = $this->createCustomer();
        $product = $this->createProduct(['price' => 10.00, 'stock' => 5]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => '{"status":"FAIL","reason":"Amount too low"}']]],
                ]],
            ], 200),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->post(route('checkout'), [
                'name' => 'Dara',
                'phone' => '012111222',
                'address' => 'PP',
                'receipt' => UploadedFile::fake()->image('bad.jpg'),
            ])
            ->assertSessionHas('error');

        $this->assertEquals(0, Order::count());
    }

    public function test_receipt_verification_falls_back_on_gemini_503(): void
    {
        Storage::fake('public');
        config(['services.gemini.api_key' => 'test-gemini-key']);

        $user = $this->createCustomer();
        $product = $this->createProduct(['price' => 10.00, 'stock' => 5]);

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'error' => ['code' => 503, 'message' => 'High demand', 'status' => 'UNAVAILABLE'],
            ], 503),
            'api.telegram.org/*' => Http::response(['ok' => true], 200),
        ]);

        $this->actingAs($user)->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($user)
            ->post(route('checkout'), [
                'name' => 'Dara',
                'phone' => '012111222',
                'address' => 'PP',
                'receipt' => UploadedFile::fake()->image('good.jpg'),
            ])
            ->assertRedirect(route('success'));

        $this->assertEquals(1, Order::count());
        $this->assertEquals('pending', Order::first()->status);
    }
}
