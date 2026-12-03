<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminOrderController extends Controller
{
    /**
     * Display all customer orders with status filtering and inline fulfilment updates.
     */
    public function index(Request $request): View
    {
        $statusFilter = trim((string) $request->input('status', ''));

        $orders = Order::with(['user', 'shipping', 'order_products.product', 'order_products.firmwareVariant'])
            ->when(in_array($statusFilter, ['Processing', 'Dispatched', 'Delivered'], true), function ($query) use ($statusFilter): void {
                $query->where('order_status', $statusFilter);
            })
            ->orderByDesc('created_at')
            ->get();

        return view('admin.orders.index', compact('orders', 'statusFilter'));
    }

    /**
     * Update a customer order's fulfilment status (Processing, Dispatched, or Delivered).
     */
    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $newStatus = (string) $request->validated('order_status');
        $order->update(['order_status' => $newStatus]);

        return redirect()
            ->back()
            ->with('alert_success', "Order {$order->order_no} status updated to {$newStatus}.");
    }
}
