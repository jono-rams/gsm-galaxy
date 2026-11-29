<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display the authenticated customer's order history and fulfilment statuses.
     */
    public function index(Request $request): View
    {
        $orders = Order::with(['order_products.product', 'order_products.firmwareVariant', 'shipping'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('orders.index', compact('orders'));
    }

    /**
     * Display a single order receipt owned by the authenticated customer.
     */
    public function show(Request $request, Order $order): View
    {
        if ((int) $order->user_id !== (int) $request->user()->id) {
            abort(403, 'You are not authorized to view this order.');
        }

        $order->load(['order_products.product', 'order_products.firmwareVariant', 'shipping']);

        return view('orders.confirmation', [
            'order' => $order,
            'isReceiptConfirmation' => false,
        ]);
    }
}
