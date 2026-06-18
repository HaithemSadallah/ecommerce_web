<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cart\AddToCartRequest;
use App\Http\Requests\Cart\UpdateCartRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    private function getOrCreateCart(Request $request): Cart
    {
        return Cart::firstOrCreate(['user_id' => $request->user()->id]);
    }

    public function index(Request $request): JsonResponse
    {
        $cart = $this->getOrCreateCart($request)
            ->load(['items.product.images','items.product.category']);

        $items = $cart->items->map(fn($item) => [
            'id'       => $item->id,
            'quantity' => $item->quantity,
            'subtotal' => $item->subtotal,
            'product'  => $item->product,
        ]);

        return response()->json([
            'items'      => $items,
            'total'      => $cart->total,
            'item_count' => $cart->item_count,
        ]);
    }

    public function add(AddToCartRequest $request): JsonResponse
    {
        $product = Product::findOrFail($request->product_id);

        if (!$product->isApproved())
            return response()->json(['message' => 'Product is not available'], 422);
        if ($product->stock < $request->quantity)
            return response()->json(['message' => "Only {$product->stock} items in stock"], 422);

        $cart     = $this->getOrCreateCart($request);
        $cartItem = $cart->items()->where('product_id', $product->id)->first();

        if ($cartItem) {
            $newQty = $cartItem->quantity + $request->quantity;
            if ($newQty > $product->stock)
                return response()->json(['message' => "Only {$product->stock} items available"], 422);
            $cartItem->update(['quantity' => $newQty]);
        } else {
            $cart->items()->create(['product_id' => $product->id, 'quantity' => $request->quantity]);
        }

        return response()->json(['message' => 'Added to cart']);
    }

    // كان يحتاج PUT — الآن POST عادي، نفس المنطق
    public function update(UpdateCartRequest $request, CartItem $cartItem): JsonResponse
    {
        if ($cartItem->cart->user_id !== $request->user()->id)
            return response()->json(['message' => 'Unauthorized'], 403);

        if ($request->quantity > $cartItem->product->stock)
            return response()->json(['message' => "Only {$cartItem->product->stock} in stock"], 422);

        $cartItem->update(['quantity' => $request->quantity]);
        return response()->json(['message' => 'Cart updated', 'item' => $cartItem->fresh()]);
    }

    public function remove(Request $request, CartItem $cartItem): JsonResponse
    {
        if ($cartItem->cart->user_id !== $request->user()->id)
            return response()->json(['message' => 'Unauthorized'], 403);
        $cartItem->delete();
        return response()->json(['message' => 'Item removed']);
    }

    public function clear(Request $request): JsonResponse
    {
        $this->getOrCreateCart($request)->items()->delete();
        return response()->json(['message' => 'Cart cleared']);
    }
}
