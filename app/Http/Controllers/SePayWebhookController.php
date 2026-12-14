<?php

namespace App\Http\Controllers;

use App\Models\BankTransfer;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SePayWebhookController extends Controller
{
    public function __invoke(Request $request, OrderWorkflow $workflow): JsonResponse
    {
        $secret = (string) config('services.sepay.secret');
        $account = (string) config('services.vietqr.account_no');
        $gateway = (string) config('services.sepay.gateway');
        if (blank($secret) || blank($account) || blank($gateway)) {
            return response()->json(['success' => false], 503);
        }
        $timestamp = (string) $request->header('X-SePay-Timestamp');
        $signature = 'sha256='.hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);
        if (! ctype_digit($timestamp) || abs(now()->timestamp - (int) $timestamp) > 300
            || ! hash_equals($signature, (string) $request->header('X-SePay-Signature'))) {
            return response()->json(['success' => false], 401);
        }

        // Read only the signed JSON. Query parameters must never supply a missing field.
        $validator = Validator::make($request->json()->all(), [
            'id' => 'required|integer|min:1', 'transferType' => 'required|in:in',
            'gateway' => 'required|string|max:80', 'accountNumber' => 'required|string|max:100',
            'transferAmount' => 'required|integer|min:1|max:999999999999',
            'content' => 'required|string|max:3000', 'code' => 'nullable|string|max:100',
        ]);
        if (! $request->isJson() || $validator->fails()) {
            return response()->json(['success' => false], 422);
        }
        $data = $validator->validated();
        if ($data['accountNumber'] !== $account || strcasecmp($data['gateway'], $gateway) !== 0) {
            return response()->json(['success' => false], 422);
        }

        preg_match_all('/(?<![A-Z0-9])TT\d{6}[A-Z0-9]{8}(?![A-Z0-9])/', strtoupper($data['content']), $matches);
        $codes = array_unique($matches[0]);
        $code = count($codes) === 1 ? $codes[0] : null;
        if (filled($data['code'] ?? null) && strtoupper($data['code']) !== $code) {
            $code = null;
        }
        $reference = 'sepay:'.(int) $data['id'];
        $amount = (int) $data['transferAmount'];

        DB::transaction(function () use ($workflow, $code, $reference, $amount) {
            // Reserve the provider ID even for unmatched transfers. A replay cannot pay a different order.
            $inserted = DB::table('bank_transfers')->insertOrIgnore([
                'reference' => $reference, 'amount' => $amount, 'order_code' => $code,
                'outcome' => 'unrecognized', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if (! $inserted || ! $code) {
                return;
            }
            $order = Order::where('code', $code)->lockForUpdate()->first();
            if (! $order) {
                return;
            }
            $outcome = 'unavailable';
            if ($order->payment_method === 'bank' && $order->canPay()) {
                if ((int) $order->total === $amount) {
                    $workflow->apply($order, 'paid', $reference, amount: $amount);
                    $outcome = 'matched';
                } else {
                    $outcome = 'wrong_amount';
                }
            }
            BankTransfer::where('reference', $reference)->update(['order_id' => $order->id, 'outcome' => $outcome]);
        }, 3);

        return response()->json(['success' => true]);
    }
}
