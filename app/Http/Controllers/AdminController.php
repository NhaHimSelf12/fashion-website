<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalOrders = Order::count();
        $totalRevenue = Order::where('status', '!=', 'cancelled')->sum('total');
        $pendingOrders = Order::where('status', 'pending')->count();
        $lowStockCount = Product::where('stock', '<=', 5)->count();
        $totalProducts = Product::count();
        $totalCategories = Category::count();
        $recentOrders = Order::with('user')->latest()->take(5)->get();

        return view('admin.dashboard', compact(
            'totalOrders',
            'totalRevenue',
            'pendingOrders',
            'lowStockCount',
            'totalProducts',
            'totalCategories',
            'recentOrders'
        ));
    }

    public function reports(Request $request)
    {
        $filter = $request->get('filter', 'daily');
        $orders = $this->filteredReportOrders($filter);
        $totalRevenue = $orders->where('status', '!=', 'cancelled')->sum('total');

        return view('admin.reports', compact('orders', 'totalRevenue', 'filter'));
    }

    public function printReport(Request $request)
    {
        $filter = $request->get('filter', 'daily');
        $orders = $this->filteredReportOrders($filter);
        $totalRevenue = $orders->where('status', '!=', 'cancelled')->sum('total');

        return view('admin.print_report', compact('orders', 'totalRevenue', 'filter'));
    }

    private function filteredReportOrders(string $filter)
    {
        $query = Order::query();

        if ($filter === 'daily') {
            $query->whereDate('created_at', today());
        } elseif ($filter === 'monthly') {
            $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
        } elseif ($filter === 'yearly') {
            $query->whereYear('created_at', now()->year);
        }

        return $query->with('user')->latest()->get();
    }

    public function settings()
    {
        $webhookUrl = route('telegram.webhook');
        return view('admin.settings', compact('webhookUrl'));
    }

    public function updateKhqr(Request $request)
    {
        $request->validate([
            'khqr_image' => 'required|image|mimes:jpeg,png,jpg,gif|max:5120',
        ]);

        if ($request->hasFile('khqr_image')) {
            $file = $request->file('khqr_image');
            $mime = $file->getClientMimeType() ?: 'image/jpeg';
            $base64 = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file->path()));

            Setting::setValue('khqr_image', $base64);

            if (!app()->environment('testing')) {
                try {
                    $file->move(public_path('images'), 'khqr.jpg');
                } catch (\Throwable $e) {
                    // Ignore read-only filesystem errors (e.g. Vercel)
                }
            }
        }

        return redirect()->back()->with('success', 'KHQR Image updated successfully!');
    }
}
