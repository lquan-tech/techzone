<?php

namespace App\Services;

use App\Models\Order;

class VietQrService
{
    public function isConfigured(): bool
    {
        return filled(config('services.vietqr.bank_id'))
            && filled(config('services.vietqr.account_no'));
    }

    /**
     * Tạo URL ảnh VietQR cho một đơn hàng chuyển khoản.
     */
    public function qrUrl(Order $order): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $query = http_build_query([
            'amount' => (int) round((float) $order->total),
            'addInfo' => 'Thanh toan don '.$order->code,
            'accountName' => (string) config('services.vietqr.account_name', 'TECHZONE'),
        ], '', '&', PHP_QUERY_RFC3986);

        return sprintf(
            'https://img.vietqr.io/image/%s-%s-%s.png?%s',
            config('services.vietqr.bank_id'),
            config('services.vietqr.account_no'),
            config('services.vietqr.template', 'compact2'),
            $query
        );
    }

    /**
     * @return array{bank_id: string, account_no: string, account_name: string}
     */
    public function bankDetails(): array
    {
        return [
            'bank_id' => (string) config('services.vietqr.bank_id'),
            'account_no' => (string) config('services.vietqr.account_no'),
            'account_name' => (string) config('services.vietqr.account_name', 'TECHZONE'),
        ];
    }
}
