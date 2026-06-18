<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Wishlist::with(['product.images','product.category'])
                ->where('user_id', $request->user()->id)
                ->latest('created_at')->get()
        );
    }

    public function toggle(Request $request, Product $product): JsonResponse
    {
        $uid  = $request->user()->id;
        $item = Wishlist::where('user_id', $uid)->where('product_id', $product->id)->first();

        if ($item) {
            $item->delete();
            return response()->json(['message' => 'Removed from wishlist', 'in_wishlist' => false]);
        }
        Wishlist::create(['user_id' => $uid, 'product_id' => $product->id]);
        return response()->json(['message' => 'Added to wishlist', 'in_wishlist' => true], 201);
    }

    public function check(Request $request, Product $product): JsonResponse
    {
        return response()->json([
            'in_wishlist' => Wishlist::where('user_id', $request->user()->id)->where('product_id', $product->id)->exists()
        ]);
    }
}
