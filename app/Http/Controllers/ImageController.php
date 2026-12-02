<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    /**
     * Decode a base64 data URI string and return an image response.
     */
    private function serveBase64Image(?string $base64String)
    {
        if (empty($base64String) || !str_starts_with($base64String, 'data:image')) {
            return abort(404);
        }

        @list($type, $fileData) = explode(';', $base64String, 2);
        @list(, $extension) = explode('/', $type, 2);
        @list(, $encoded) = explode(',', (string) $fileData, 2);

        $imageData = base64_decode((string) $encoded);
        if ($imageData === false) {
            return abort(404);
        }

        $mime = match ($extension) {
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg+xml' => 'image/svg+xml',
            default => 'image/jpeg',
        };

        return Response::make($imageData, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function product($id)
    {
        $product = Product::findOrFail($id);
        return $this->serveBase64Image($product->image);
    }

    public function category($id)
    {
        $category = Category::findOrFail($id);
        return $this->serveBase64Image($category->image);
    }

    public function khqr()
    {
        $stored = Setting::getValue('khqr_image');
        if (!empty($stored) && str_starts_with($stored, 'data:image')) {
            return $this->serveBase64Image($stored);
        }

        $jpgPath = public_path('images/khqr.jpg');
        if (is_file($jpgPath)) {
            return response()->file($jpgPath, ['Cache-Control' => 'no-cache, must-revalidate']);
        }

        $svgPath = public_path('images/khqr.svg');
        if (is_file($svgPath)) {
            return response()->file($svgPath, ['Cache-Control' => 'no-cache, must-revalidate']);
        }

        return abort(404);
    }

    public function receipt($id)
    {
        $order = Order::findOrFail($id);
        $user = Auth::user();

        if (!$user || ($user->role !== 'admin' && $order->user_id !== $user->id)) {
            return abort(403);
        }

        if (empty($order->payment_receipt)) {
            return abort(404);
        }

        if (str_starts_with($order->payment_receipt, 'data:image')) {
            return $this->serveBase64Image($order->payment_receipt);
        }

        if (Storage::disk('public')->exists($order->payment_receipt)) {
            return response()->file(Storage::disk('public')->path($order->payment_receipt));
        }

        return abort(404);
    }
}
