<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // ─── المنتجات العادية ────────────────────────────────────────────────────
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Product::with(['category', 'user:id,name', 'images'])
                ->when($request->filled('status'), fn($q) => $q->where('status', $request->status))
                ->when($request->filled('search'), fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->latest()
                ->paginate($request->get('per_page', 20))
        );
    }

    // ─── المنتجات المحذوفة (Trash) ───────────────────────────────────────────
    public function trashed(Request $request): JsonResponse
    {
        return response()->json(
            Product::onlyTrashed()
                ->with(['category', 'user:id,name', 'images'])
                ->when($request->filled('search'), fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->latest('deleted_at')
                ->paginate($request->get('per_page', 20))
        );
    }

    // ─── استرجاع منتج محذوف ──────────────────────────────────────────────────
    public function restore(int $id): JsonResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        // إشعار للبائع
        Notification::create([
            'user_id' => $product->user_id,
            'type'    => 'product_restored',
            'title'   => 'Product Restored',
            'message' => "Your product '{$product->name}' has been restored by admin.",
            'data'    => ['product_id' => $product->id],
        ]);

        return response()->json([
            'message' => 'Product restored successfully',
            'product' => $product->load(['category', 'user:id,name', 'images']),
        ]);
    }

    // ─── حذف نهائي من Trash ──────────────────────────────────────────────────
    public function forceDelete(int $id): JsonResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        // حذف الصور من Storage
        foreach ($product->images as $img) {
            Storage::disk('public')->delete($img->getRawOriginal('image_url'));
        }

        $product->forceDelete();

        return response()->json(['message' => 'Product permanently deleted']);
    }

    // ─── تفريغ كل الـ Trash ──────────────────────────────────────────────────
    public function emptyTrash(): JsonResponse
    {
        $products = Product::onlyTrashed()->with('images')->get();

        foreach ($products as $product) {
            foreach ($product->images as $img) {
                Storage::disk('public')->delete($img->getRawOriginal('image_url'));
            }
            $product->forceDelete();
        }

        return response()->json([
            'message' => "Trash emptied — {$products->count()} products permanently deleted",
        ]);
    }

    // ─── Approve / Reject / Destroy العادي ───────────────────────────────────
    public function approve(Product $product): JsonResponse
    {
        $product->update(['status' => 'approved']);
        Notification::create([
            'user_id' => $product->user_id,
            'type'    => 'product_approved',
            'title'   => 'Product Approved',
            'message' => "Your product '{$product->name}' is now live.",
            'data'    => ['product_id' => $product->id],
        ]);
        return response()->json(['message' => 'Product approved', 'product' => $product]);
    }

    public function reject(Request $request, Product $product): JsonResponse
    {
        $request->validate(['reason' => 'nullable|string|max:500']);
        $product->update(['status' => 'rejected']);
        Notification::create([
            'user_id' => $product->user_id,
            'type'    => 'product_rejected',
            'title'   => 'Product Rejected',
            'message' => "Your product '{$product->name}' was rejected." . ($request->reason ? " Reason: {$request->reason}" : ''),
            'data'    => ['product_id' => $product->id, 'reason' => $request->reason],
        ]);
        return response()->json(['message' => 'Product rejected', 'product' => $product]);
    }

    public function destroy(Product $product): JsonResponse
    {
        foreach ($product->images as $img)
            Storage::disk('public')->delete($img->getRawOriginal('image_url'));
        $product->forceDelete();
        return response()->json(['message' => 'Product deleted permanently']);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:100|unique:categories,name',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|max:2048',
        ]);
        $data = $request->only(['name', 'description']);
        if ($request->hasFile('image'))
            $data['image'] = $request->file('image')->store('categories', 'public');
        return response()->json(['message' => 'Category created', 'category' => Category::create($data)], 201);
    }

    public function updateCategory(Request $request, Category $category): JsonResponse
    {
        $request->validate([
            'name'        => "required|string|max:100|unique:categories,name,{$category->id}",
            'description' => 'nullable|string',
            'is_active'   => 'boolean',
        ]);
        $category->update($request->only(['name', 'description', 'is_active']));
        return response()->json(['message' => 'Category updated', 'category' => $category]);
    }
}
