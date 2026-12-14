<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankTransfer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\StoreMetrics;

class DashboardController extends Controller
{
    public function __invoke(StoreMetrics $metrics)
    {
        $from = now()->subDays(30);
        $completed = Order::where('status', 'completed')->where('payment_status', 'paid')
            ->where('completed_at', '>=', $from);
        $revenue = (clone $completed)->sum('total');
        $top = OrderItem::whereIn('order_id', $completed->select('id'))
            ->selectRaw('product_name, SUM(quantity) AS units')->groupBy('product_name')
            ->orderByDesc('units')->limit(5)->get();
        $pending = Order::where('status', 'pending')->count();
        $refunds = Order::where('payment_status', 'refund_pending')->count();
        $low = Product::lowStock()->orderBy('name')->limit(6)->get();
        $orders = Order::latest('id')->limit(6)->get();

        $unmatched = BankTransfer::whereNotIn('outcome', ['matched', 'resolved'])->count();
        [$visits, $rates] = $metrics->report($from);

        return view('admin.dashboard', compact('revenue', 'pending', 'refunds', 'low', 'top', 'orders', 'unmatched', 'visits', 'rates'));
    }
}
