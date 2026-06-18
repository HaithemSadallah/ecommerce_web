<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Product $product): JsonResponse
    {
        return response()->json(
            Review::with('user:id,name,avatar')
                ->where('product_id', $product->id)->where('is_approved', true)
                ->latest()->paginate(10)
        );
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'order_id' => ['required','exists:orders,id'],
            'rating'   => ['required','integer','min:1','max:5'],
            'title'    => ['nullable','string','max:255'],
            'body'     => ['nullable','string','max:2000'],
        ]);

        $order = Order::where('id', $request->order_id)
            ->where('user_id', $request->user()->id)
            ->whereHas('items', fn($q) => $q->where('product_id', $product->id))
            ->first();

        if (!$order)
            return response()->json(['message' => 'You can only review products you have purchased'], 403);

        if (Review::where('user_id', $request->user()->id)->where('product_id', $product->id)->where('order_id', $request->order_id)->exists())
            return response()->json(['message' => 'You have already reviewed this product'], 422);

        $review = Review::create([
            'user_id'    => $request->user()->id,
            'product_id' => $product->id,
            'order_id'   => $request->order_id,
            'rating'     => $request->rating,
            'title'      => $request->title,
            'body'       => $request->body,
        ]);

        $product->updateRating();
        return response()->json(['message' => 'Review submitted', 'review' => $review->load('user:id,name,avatar')], 201);
    }

    public function destroy(Request $request, Review $review): JsonResponse
    {
        if ($review->user_id !== $request->user()->id && !$request->user()->isAdmin())
            return response()->json(['message' => 'Unauthorized'], 403);
        $product = $review->product;
        $review->delete();
        $product->updateRating();
        return response()->json(['message' => 'Review deleted']);
    }
}
