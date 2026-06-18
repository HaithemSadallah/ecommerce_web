<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Order::with(['user:id,name,email'])
                ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
                ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->payment_status))
                ->when($request->filled('search'), fn($q) =>
                    $q->where('order_number','like',"%{$request->search}%")
                      ->orWhereHas('user', fn($u) => $u->where('name','like',"%{$request->search}%")))
                ->latest()->paginate($request->get('per_page', 20))
        );
    }

    public function show(Order $order): JsonResponse
    {
        return response()->json($order->load(['items.product.images','user:id,name,email,phone']));
    }

    // كان PUT → صار POST
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => ['required', Rule::in(['pending','processing','shipped','delivered','cancelled','refunded'])],
        ]);

        $old = $order->status;
        $order->update(['status' => $request->status]);

        Notification::create([
            'user_id' => $order->user_id,
            'type'    => 'order_status_changed',
            'title'   => 'Order Status Updated',
            'message' => "Order #{$order->order_number} changed from '{$old}' to '{$request->status}'.",
            'data'    => ['order_id' => $order->id, 'old_status' => $old, 'new_status' => $request->status],
        ]);

        return response()->json(['message' => 'Status updated', 'order' => $order]);
    }

    // كان PUT → صار POST
    public function updatePaymentStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'payment_status' => ['required', Rule::in(['unpaid','paid','refunded'])],
        ]);

        $order->update(['payment_status' => $request->payment_status]);

        return response()->json(['message' => 'Payment status updated', 'order' => $order]);
    }
}
