<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['category', 'images', 'user:id,name'])
            ->where('status', 'approved');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn($q) => $q->where('name', 'like', "%$s%")->orWhere('description', 'like', "%$s%"));
        }
        if ($request->filled('category_id'))  $query->where('category_id', $request->category_id);
        if ($request->filled('category'))     $query->whereHas('category', fn($q) => $q->where('slug', $request->category));
        if ($request->filled('min_price'))    $query->where('price', '>=', $request->min_price);
        if ($request->filled('max_price'))    $query->where('price', '<=', $request->max_price);
        if ($request->filled('min_rating'))   $query->where('rating', '>=', $request->min_rating);
        if ($request->boolean('in_stock'))    $query->where('stock', '>', 0);

        $sortBy  = in_array($request->sort_by, ['price', 'rating', 'created_at', 'name']) ? $request->sort_by : 'created_at';
        $sortDir = $request->sort_direction === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        return response()->json($query->paginate($request->get('per_page', 12)));
    }

    public function show(Product $product): JsonResponse
    {
        if ($product->status !== 'approved') abort(404);
        return response()->json($product->load(['category', 'images', 'user:id,name', 'reviews.user:id,name,avatar']));
    }

    public function featured(): JsonResponse
    {
        return response()->json(
            Product::with(['category', 'images'])
                ->where('status', 'approved')->where('is_featured', true)
                ->latest()->take(8)->get()
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        DB::beginTransaction();
        try {
            $product = Product::create([
                'user_id'     => $request->user()->id,
                'category_id' => $request->category_id,
                'name'        => $request->name,
                'description' => $request->description,
                'price'       => $request->price,
                'stock'       => $request->stock,
                'status'      => 'pending',
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $i => $img) {
                    ProductImage::create([
                        'product_id' => $product->id,
                        'image_url'  => $img->store('products', 'public'),
                        'is_primary' => $i === 0,
                        'sort_order' => $i,
                    ]);
                }
            }
            DB::commit();
            return response()->json(['message' => 'Product submitted for review', 'product' => $product->load(['images', 'category'])], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to create product'], 500);
        }
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);
        $product->update($request->only(['name', 'description', 'price', 'stock', 'category_id']));

        if ($request->hasFile('images')) {
            // 1. احذف الصور القديمة من Storage
            foreach ($product->images as $oldImage) {
                Storage::disk('public')->delete($oldImage->getRawOriginal('image_url'));
            }
            // 2. احذف Records القديمة من DB
            $product->images()->delete();

            // 3. ارفع الصور الجديدة
            foreach ($request->file('images') as $i => $img) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_url'  => $img->store('products', 'public'),
                    'is_primary' => $i === 0,
                    'sort_order' => $i,
                ]);
            }
        }

        return response()->json([
            'message' => 'Product updated',
            'product' => $product->fresh()->load(['images', 'category']),
        ]);
    }
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);
        foreach ($product->images as $img) Storage::disk('public')->delete($img->getRawOriginal('image_url'));
        $product->delete();
        return response()->json(['message' => 'Product deleted']);
    }

    public function deleteImage(Product $product, ProductImage $image): JsonResponse
    {
        $this->authorize('update', $product);
        Storage::disk('public')->delete($image->getRawOriginal('image_url'));
        $image->delete();
        return response()->json(['message' => 'Image deleted']);
    }

    public function myProducts(Request $request): JsonResponse
    {
        return response()->json(
            Product::with(['category', 'images'])
                ->where('user_id', $request->user()->id)
                ->latest()
                ->paginate($request->get('per_page', 15))
        );
    }
}
