<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    /**
     * Display the administrator overview dashboard with store metrics, recent orders, and low-stock alerts.
     */
    public function index(): View
    {
        $totalProducts = Product::count();
        $activeProducts = Product::where('status', 'active')->count();
        $totalOrders = Order::count();
        $processingOrders = Order::where('order_status', 'Processing')->count();
        $activeVipUsers = User::whereIn('vip_tier', ['Silver', 'Gold'])->count();
        $totalUsers = User::count();
        $paidRevenueTtd = (float) Order::where('payment_status', 'paid')->sum('total_ttd');

        $recentOrders = Order::with(['user', 'shipping', 'order_products'])
            ->orderByDesc('created_at')
            ->take(8)
            ->get();

        $lowStockProducts = Product::with('firmwareVariants')
            ->where('status', 'active')
            ->where('stock_quantity', '<=', 8)
            ->orderBy('stock_quantity')
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'metrics' => [
                'total_products' => $totalProducts,
                'active_products' => $activeProducts,
                'total_orders' => $totalOrders,
                'processing_orders' => $processingOrders,
                'active_vip_users' => $activeVipUsers,
                'total_users' => $totalUsers,
                'paid_revenue_ttd' => $paidRevenueTtd,
            ],
            'recentOrders' => $recentOrders,
            'lowStockProducts' => $lowStockProducts,
        ]);
    }
}
