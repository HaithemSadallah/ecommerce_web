<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\WishlistController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use Illuminate\Support\Facades\Route;

// ─── Public ──────────────────────────────────────────────────────────────────
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login',    [AuthController::class, 'login']);

Route::get('/products',                   [ProductController::class, 'index']);
Route::get('/products/featured',          [ProductController::class, 'featured']);
Route::get('/products/{product}',         [ProductController::class, 'show']);
Route::get('/products/{product}/reviews', [ReviewController::class, 'index']);
Route::get('/categories',                 [CategoryController::class, 'index']);
Route::get('/categories/{category}',      [CategoryController::class, 'show']);

// ─── Authenticated ────────────────────────────────────────────────────────────
// token.expiry middleware: يتحقق إذا ما استخدم الـ token يومين → يسجل خروج تلقائي
Route::middleware(['auth:sanctum', 'token.expiry'])->group(function () {

    Route::post('/auth/logout',  [AuthController::class, 'logout']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    Route::get('/auth/me',       [AuthController::class, 'me']);

    // Profile
    Route::get('/profile',           [ProfileController::class, 'show']);
    Route::post('/profile',          [ProfileController::class, 'update']);
    Route::post('/profile/password', [ProfileController::class, 'updatePassword']);

    // Cart  — POST بدل PUT لتحديث الكمية
    Route::get('/cart',                     [CartController::class, 'index']);
    Route::post('/cart',                    [CartController::class, 'add']);
    Route::post('/cart/items/{cartItem}',   [CartController::class, 'update']);
    Route::delete('/cart/items/{cartItem}', [CartController::class, 'remove']);
    Route::delete('/cart',                  [CartController::class, 'clear']);

    // Wishlist
    Route::get('/wishlist',                   [WishlistController::class, 'index']);
    Route::post('/wishlist/{product}/toggle', [WishlistController::class, 'toggle']);
    Route::get('/wishlist/{product}/check',   [WishlistController::class, 'check']);

    // Orders
    Route::get('/orders',                 [OrderController::class, 'index']);
    Route::post('/orders/checkout',       [OrderController::class, 'checkout']);
    Route::get('/orders/{order}',         [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);

    // Reviews
    Route::post('/products/{product}/reviews', [ReviewController::class, 'store']);
    Route::delete('/reviews/{review}',         [ReviewController::class, 'destroy']);

    // Notifications
    Route::get('/notifications',                      [NotificationController::class, 'index']);
    Route::get('/notifications/unread',               [NotificationController::class, 'unread']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all',            [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{notification}',    [NotificationController::class, 'destroy']);

    // ─── Seller ──────────────────────────────────────────────────────────────
    Route::middleware('role:seller,admin')->group(function () {
        Route::post('/products',                            [ProductController::class, 'store']);
        Route::post('/products/{product}/update',           [ProductController::class, 'update']);
        Route::delete('/products/{product}',                [ProductController::class, 'destroy']);
        Route::delete('/products/{product}/images/{image}', [ProductController::class, 'deleteImage']);
        Route::get('/my-products',                          [ProductController::class, 'myProducts']);
    });

    // ─── Admin ───────────────────────────────────────────────────────────────
    Route::prefix('admin')->middleware('role:admin')->group(function () {

        Route::get('/analytics', [DashboardController::class, 'analytics']);

        // Users
        Route::get('/users',              [AdminUserController::class, 'index']);
        Route::get('/users/{user}',       [AdminUserController::class, 'show']);
        Route::post('/users/{user}/ban',  [AdminUserController::class, 'ban']);
        Route::post('/users/{user}/role', [AdminUserController::class, 'updateRole']);
        Route::delete('/users/{user}',    [AdminUserController::class, 'destroy']);

        // Products & Categories
        Route::get('/products',                    [AdminProductController::class, 'index']);
        Route::post('/products/{product}/approve', [AdminProductController::class, 'approve']);
        Route::post('/products/{product}/reject',  [AdminProductController::class, 'reject']);
        Route::delete('/products/{product}',       [AdminProductController::class, 'destroy']);
        Route::post('/categories',                 [AdminProductController::class, 'storeCategory']);
        Route::post('/categories/{category}',      [AdminProductController::class, 'updateCategory']);

        // Orders
        Route::get('/orders',                         [AdminOrderController::class, 'index']);
        Route::get('/orders/{order}',                 [AdminOrderController::class, 'show']);
        Route::post('/orders/{order}/status',         [AdminOrderController::class, 'updateStatus']);
        Route::post('/orders/{order}/payment-status', [AdminOrderController::class, 'updatePaymentStatus']);

        Route::get('/products/trashed',              [AdminProductController::class, 'trashed']);
        Route::post('/products/{id}/restore',        [AdminProductController::class, 'restore']);
        Route::delete('/products/{id}/force-delete', [AdminProductController::class, 'forceDelete']);
        Route::delete('/products/empty-trash',       [AdminProductController::class, 'emptyTrash']);
    });
});
