<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StoreMetrics
{
    public static function device(Request $request): ?string
    {
        if ($request->user()?->isAdmin()) {
            return null;
        }

        return $request->session()->get('metrics.device')
            ?? (preg_match('/Android|Mobile|iPhone|iPad|iPod/i', $request->userAgent() ?? '') ? 'mobile' : 'desktop');
    }

    public function report(CarbonInterface $from): array
    {
        $sessions = DB::table('store_visits')->where('created_at', '>=', $from)
            ->selectRaw('device, COUNT(*) AS visits, COUNT(product_at) AS views, COUNT(cart_at) AS carts,
                COUNT(checkout_at) AS checkouts, COUNT(ordered_at) AS orders,
                SUM(searches) AS searches, SUM(empty_searches) AS empty_searches,
                SUM(CASE WHEN cart_at >= product_at THEN 1 ELSE 0 END) AS viewed_then_added,
                SUM(CASE WHEN ordered_at >= checkout_at THEN 1 ELSE 0 END) AS checkout_orders')
            ->groupBy('device')->get()->keyBy('device');
        // Count each bank order separately, even if a session placed several orders.
        $bank = Order::where('created_at', '>=', $from)->whereNotNull('store_device')
            ->where('payment_method', 'bank')->where('total', '>', 0)
            ->selectRaw('store_device, COUNT(*) AS transfers, COUNT(paid_at) AS reconciled')
            ->groupBy('store_device')->get()->keyBy('store_device');

        $totals = [];
        foreach (['visits', 'views', 'carts', 'checkouts', 'orders'] as $key) {
            $totals[$key] = $sessions->sum($key);
        }
        $rates = [];
        foreach (['mobile' => 'Di động', 'desktop' => 'Máy tính'] as $device => $label) {
            $visit = $sessions->get($device);
            $payments = $bank->get($device);
            $rates[$label] = [
                'Tìm kiếm trống' => [$visit?->empty_searches, $visit?->searches],
                'Xem máy → thêm giỏ' => [$visit?->viewed_then_added, $visit?->views],
                'Thanh toán → đặt đơn' => [$visit?->checkout_orders, $visit?->checkouts],
                'Chuyển khoản → đã thu' => [$payments?->reconciled, $payments?->transfers],
            ];
        }

        return [(object) $totals, $rates];
    }
}
