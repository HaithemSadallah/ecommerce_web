<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CheckoutRequest;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Order::with(['items.product.images'])
                ->where('user_id', $request->user()->id)
                ->latest()->paginate($request->get('per_page', 10))
        );
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id && !$request->user()->isAdmin())
            return response()->json(['message' => 'Unauthorized'], 403);
        return response()->json($order->load(['items.product.images','user:id,name,email']));
    }

    public function checkout(CheckoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $cart = Cart::with(['items.product'])->where('user_id', $user->id)->first();

        if (!$cart || $cart->items->isEmpty())
            return response()->json(['message' => 'Your cart is empty'], 422);

        foreach ($cart->items as $item) {
            if (!$item->product || !$item->product->isApproved())
                return response()->json(['message' => "Product '{$item->product->name}' unavailable"], 422);
            if ($item->product->stock < $item->quantity)
                return response()->json(['message' => "Insufficient stock for '{$item->product->name}'"], 422);
        }

        DB::beginTransaction();
        try {
            $subtotal = $cart->items->sum(fn($i) => $i->product->price * $i->quantity);
            $tax      = round($subtotal * 0.1, 2);
            $shipping = $subtotal >= 100 ? 0 : 9.99;

            $order = Order::create([
                'user_id'          => $user->id,
                'subtotal'         => $subtotal,
                'tax'              => $tax,
                'shipping'         => $shipping,
                'total_price'      => $subtotal + $tax + $shipping,
                'status'           => 'pending',
                'payment_status'   => 'unpaid',
                'payment_method'   => $request->payment_method,
                'shipping_address' => $request->shipping_address,
                'notes'            => $request->notes,
            ]);

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'product_id'   => $item->product_id,
                    'product_name' => $item->product->name,
                    'price'        => $item->product->price,
                    'quantity'     => $item->quantity,
                    'subtotal'     => $item->product->price * $item->quantity,
                ]);
                $item->product->decrement('stock', $item->quantity);
            }

            $cart->items()->delete();

            Notification::create([
                'user_id' => $user->id,
                'type'    => 'order_placed',
                'title'   => 'Order Placed Successfully',
                'message' => "Your order #{$order->order_number} has been placed.",
                'data'    => ['order_id' => $order->id, 'order_number' => $order->order_number],
            ]);

            foreach (User::where('role','admin')->get() as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'type'    => 'new_order',
                    'title'   => 'New Order Received',
                    'message' => "Order #{$order->order_number} by {$user->name}.",
                    'data'    => ['order_id' => $order->id],
                ]);
            }

            DB::commit();
            return response()->json(['message' => 'Order placed successfully', 'order' => $order->load('items')], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Checkout failed', 'error' => $e->getMessage()], 500);
        }
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        if ($order->user_id !== $request->user()->id)
            return response()->json(['message' => 'Unauthorized'], 403);
        if (!$order->canBeCancelled())
            return response()->json(['message' => 'This order cannot be cancelled'], 422);

        DB::beginTransaction();
        try {
            foreach ($order->items as $item) $item->product?->increment('stock', $item->quantity);
            $order->update(['status' => 'cancelled']);
            Notification::create([
                'user_id' => $order->user_id,
                'type'    => 'order_cancelled',
                'title'   => 'Order Cancelled',
                'message' => "Your order #{$order->order_number} has been cancelled.",
                'data'    => ['order_id' => $order->id],
            ]);
            DB::commit();
            return response()->json(['message' => 'Order cancelled', 'order' => $order->fresh()]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to cancel'], 500);
        }
    }
}
