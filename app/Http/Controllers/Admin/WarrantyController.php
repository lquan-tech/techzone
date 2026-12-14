<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WarrantyController extends Controller
{
    public function store(Request $request, Order $order)
    {
        $request->merge(['serial' => strtoupper(trim($request->string('serial')))]);
        $data = $request->validate([
            'serial' => ['required', 'string', 'regex:/^[A-Z0-9-]{5,64}$/', 'unique:warranties,serial'],
            'item' => 'required|integer',
        ]);
        DB::transaction(function () use ($data, $order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $line = $order->items()->findOrFail($data['item']);
            if ($order->status !== 'completed' || ! $order->completed_at || ! $line->warranty_months
                || $line->warranties()->count() >= $line->quantity) {
                throw ValidationException::withMessages(['serial' => 'Đơn chưa giao, không có bảo hành hoặc đã đủ số máy.']);
            }
            $start = $order->completed_at->timezone('Asia/Ho_Chi_Minh');
            $warranty = $line->warranties()->create([
                'serial' => $data['serial'], 'starts_on' => $start->toDateString(),
                'ends_on' => $start->copy()->addMonthsNoOverflow($line->warranty_months)->toDateString(),
            ]);
            AuditLog::record('order.warranty', $order, ['warranty_id' => $warranty->id]);
        });

        return back()->with('status', 'Đã đăng ký bảo hành.');
    }

    public function destroy(Order $order, Warranty $warranty)
    {
        abort_unless($warranty->item->order_id === $order->id, 404);
        DB::transaction(function () use ($order, $warranty) {
            $warranty->delete();
            AuditLog::record('order.warranty_removed', $order, ['warranty_id' => $warranty->id]);
        });

        return back()->with('status', 'Đã gỡ số máy.');
    }
}
