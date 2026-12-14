<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BankTransfer;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function transfers(Request $request)
    {
        $transfers = BankTransfer::query()
            ->unless($request->boolean('all'), fn ($q) => $q->whereNotIn('outcome', ['matched', 'resolved']))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.orders.transfers', compact('transfers'));
    }

    public function resolve(Request $request, BankTransfer $transfer, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'resolution' => 'required|string|max:255',
            'order_code' => 'nullable|string|max:30',
        ]);
        $code = strtoupper($data['order_code'] ?? '');
        DB::transaction(function () use ($transfer, $data, $code, $workflow) {
            $transfer = BankTransfer::lockForUpdate()->findOrFail($transfer->id);
            abort_if(in_array($transfer->outcome, ['matched', 'resolved'], true), 409);
            $originalCode = $transfer->order_code;
            if ($code !== '') {
                $order = Order::where('code', $code)->lockForUpdate()->first();
                if (! $order || ! $order->canPay()) {
                    throw ValidationException::withMessages(['order_code' => 'Mã đơn không tồn tại, đã thu hoặc hết hạn.']);
                }
                $workflow->apply($order, 'paid', $transfer->reference, amount: $transfer->amount);
                $transfer->order_id = $order->id;
                $transfer->order_code = $order->code;
            }
            $transfer->resolution = $data['resolution'];
            $transfer->outcome = 'resolved';
            $transfer->save();
            AuditLog::record('transfer.resolved', $transfer, ['original_code' => $originalCode, 'applied_to' => $code ?: null]);
        }, 3);

        return back()->with('status', $code ? 'Đã ghi nhận thanh toán đơn '.$code.'.' : 'Đã lưu kết quả đối soát.');
    }

    public function index(Request $request)
    {
        $orders = Order::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('payment'), fn ($q) => $q->where('payment_status', $request->string('payment')->toString()))
            ->when($request->filled('q'), function ($query) use ($request) {
                $match = '%'.$request->string('q')->trim()->limit(100, '').'%';
                $query->where(fn ($q) => $q->where('code', 'like', $match)
                    ->orWhere('phone', 'like', $match)->orWhere('customer_name', 'like', $match)
                    ->orWhere('payment_reference', 'like', $match));
            })->latest('id')->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order, OrderWorkflow $workflow)
    {
        $order->load('items.warranties');
        $actions = $workflow->actions($order);
        $history = AuditLog::where('subject_type', $order->getMorphClass())->where('subject_id', $order->id)
            ->latest('id')->get();

        return view('admin.orders.show', compact('order', 'actions', 'history'));
    }

    public function update(Request $request, Order $order, OrderWorkflow $workflow)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(array_keys($workflow->actions($order)))],
            'tracking' => 'nullable|string|max:100',
            'reference' => ['required_if:action,paid,refunded', 'nullable', 'string', 'max:90'],
        ]);
        $reference = filled($data['reference'] ?? null) ? 'manual:'.$data['reference'] : null;
        $workflow->apply($order, $data['action'], $reference, $data['tracking'] ?? null);

        return back()->with('status', 'Đã cập nhật đơn '.$order->code.'.');
    }
}
