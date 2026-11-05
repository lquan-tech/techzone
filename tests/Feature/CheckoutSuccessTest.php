<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutSuccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_bank_order_shows_the_vietqr_block(): void
    {
        config([
            'services.vietqr.bank_id' => '970436',
            'services.vietqr.account_no' => '0123456789',
            'services.vietqr.account_name' => 'TECHZONE',
            'services.vietqr.template' => 'compact2',
        ]);

        $order = $this->bankOrder();

        $this->withSession(['order_code' => $order->code])
            ->get(route('checkout.success', $order->code))
            ->assertOk()
            ->assertSee('Thanh toán bằng VietQR')
            ->assertSee('img.vietqr.io')
            ->assertSee($order->code);
    }

    public function test_a_bank_order_without_config_shows_the_fallback_message(): void
    {
        config([
            'services.vietqr.bank_id' => null,
            'services.vietqr.account_no' => null,
        ]);

        $order = $this->bankOrder();

        $this->withSession(['order_code' => $order->code])
            ->get(route('checkout.success', $order->code))
            ->assertOk()
            ->assertSee('Chưa cấu hình tài khoản VietQR');
    }

    private function bankOrder(): Order
    {
        return Order::create([
            'code' => 'TTTEST123',
            'customer_name' => 'Khách test',
            'phone' => '0900000000',
            'email' => 'test@example.com',
            'province' => 'Đà Nẵng',
            'address' => '123 Test',
            'subtotal' => 25990000,
            'total' => 25990000,
            'status' => 'pending',
            'payment_method' => 'bank',
            'payment_status' => 'unpaid',
        ]);
    }
}
