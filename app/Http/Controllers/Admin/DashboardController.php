<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function analytics(): JsonResponse
    {
        $monthlyRevenue = Order::where('payment_status','paid')
            ->where('created_at','>=', now()->subMonths(12))
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, SUM(total_price) as revenue, COUNT(*) as orders')
            ->groupBy('month')->orderBy('month')->get();

        $topProducts = DB::table('order_items')
            ->join('products','order_items.product_id','=','products.id')
            ->selectRaw('products.id, products.name, SUM(order_items.quantity) as total_sold, SUM(order_items.subtotal) as revenue')
            ->groupBy('products.id','products.name')
            ->orderByDesc('total_sold')->limit(5)->get();

        return response()->json([
            'summary' => [
                'total_users'           => User::count(),
                'total_products'        => Product::where('status','approved')->count(),
                'total_orders'          => Order::count(),
                'total_revenue'         => (float) Order::where('payment_status','paid')->sum('total_price'),
                'new_users_this_month'  => User::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'pending_products'      => Product::where('status','pending')->count(),
                'pending_orders'        => Order::where('status','pending')->count(),
            ],
            'monthly_revenue' => $monthlyRevenue,
            'order_statuses'  => Order::selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count','status'),
            'top_products'    => $topProducts,
            'recent_orders'   => Order::with('user:id,name,email')->latest()->take(5)->get(),
        ]);
    }
}
