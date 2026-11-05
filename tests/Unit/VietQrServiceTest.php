<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Services\VietQrService;
use Tests\TestCase;

class VietQrServiceTest extends TestCase
{
    public function test_it_returns_null_when_vietqr_is_not_configured(): void
    {
        config([
            'services.vietqr.bank_id' => null,
            'services.vietqr.account_no' => null,
        ]);

        $order = new Order(['code' => 'TT123', 'total' => 100000]);

        $this->assertNull(app(VietQrService::class)->qrUrl($order));
    }

    public function test_it_builds_a_vietqr_url_with_amount_and_order_code(): void
    {
        config([
            'services.vietqr.bank_id' => '970436',
            'services.vietqr.account_no' => '0123456789',
            'services.vietqr.account_name' => 'TECHZONE',
            'services.vietqr.template' => 'compact2',
        ]);

        $order = new Order(['code' => 'TT123', 'total' => 25990000]);

        $url = app(VietQrService::class)->qrUrl($order);

        $this->assertNotNull($url);
        $this->assertStringStartsWith(
            'https://img.vietqr.io/image/970436-0123456789-compact2.png?',
            $url
        );
        $this->assertStringContainsString('amount=25990000', $url);
        $this->assertStringContainsString('addInfo=Thanh%20toan%20don%20TT123', $url);
        $this->assertStringContainsString('accountName=TECHZONE', $url);
    }
}
