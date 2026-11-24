@extends('layouts.app')

@section('title', 'Đặt hàng thành công — TECHZONE')

@section('content')
    <div class="container page">
        <div class="panel" style="max-width:820px;margin:0 auto">
            <div style="text-align:center;margin-bottom:22px">
                <div style="font-size:42px">✓</div>
                <h1 style="font-size:24px">Đặt hàng thành công</h1>
                <p class="cart-sub">Cảm ơn bạn! Nhân viên sẽ liên hệ xác nhận trong thời gian sớm nhất.</p>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <tbody>
                    <tr>
                        <th style="width:200px">Mã đơn hàng</th>
                        <td><strong>{{ $order->code }}</strong></td>
                    </tr>
                    <tr>
                        <th>Trạng thái</th>
                        <td><span class="status-pill">{{ $order->statusLabel() }}</span></td>
                    </tr>
                    <tr>
                        <th>Ngày đặt</th>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>Người nhận</th>
                        <td>{{ $order->customer_name }} · {{ $order->phone }}</td>
                    </tr>
                    <tr>
                        <th>Địa chỉ</th>
                        <td>{{ $order->address }}, {{ $order->ward }} {{ $order->district }} {{ $order->province }}</td>
                    </tr>
                    <tr>
                        <th>Thanh toán</th>
                        <td>{{ $order->paymentMethodLabel() }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <h2 style="font-size:17px;margin:22px 0 10px">Sản phẩm</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>SL</th>
                        <th style="text-align:right">Thành tiền</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ number_format((float) $item->price, 0, ',', '.') }}₫</td>
                            <td>{{ $item->quantity }}</td>
                            <td style="text-align:right">{{ number_format((float) $item->subtotal, 0, ',', '.') }}₫</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;margin-left:auto;max-width:320px">
                <div class="summary-line"><span>Tạm tính</span><strong>{{ number_format((float) $order->subtotal, 0, ',', '.') }}₫</strong></div>
                @if((float) $order->discount > 0)
                    <div class="summary-line"><span>Giảm giá ({{ $order->coupon_code }})</span><strong>-{{ number_format((float) $order->discount, 0, ',', '.') }}₫</strong></div>
                @endif
                <div class="summary-line"><span>Phí giao hàng</span><strong>{{ (float) $order->shipping_fee > 0 ? number_format((float) $order->shipping_fee, 0, ',', '.').'₫' : 'Miễn phí' }}</strong></div>
                <div class="summary-line total"><span>Tổng cộng</span><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></div>
            </div>

            @if($order->payment_method === 'bank')
                <div class="bank-transfer">
                    <h2>Thanh toán bằng VietQR</h2>

                    @if($vietQrUrl)
                        <div class="vietqr-grid">
                            <img src="{{ $vietQrUrl }}" alt="Mã VietQR thanh toán đơn {{ $order->code }}" loading="lazy">

                            <div class="vietqr-info">
                                <p><span>Ngân hàng (BIN)</span><strong>{{ $vietQrBank['bank_id'] }}</strong></p>
                                <p><span>Số tài khoản</span><strong>{{ $vietQrBank['account_no'] }}</strong></p>
                                <p><span>Chủ tài khoản</span><strong>{{ $vietQrBank['account_name'] }}</strong></p>
                                <p><span>Số tiền</span><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></p>
                                <p><span>Nội dung chuyển khoản</span><strong>{{ $order->code }}</strong></p>
                            </div>
                        </div>

                        <p class="hint">
                            Mở ứng dụng ngân hàng, quét mã và chuyển đúng số tiền/nội dung.
                            Đơn hàng được xác nhận sau khi TECHZONE nhận được thanh toán.
                        </p>
                    @else
                        <p>Chưa cấu hình tài khoản VietQR. Nhân viên sẽ gửi thông tin tài khoản sau khi xác nhận đơn hàng.</p>
                    @endif
                </div>
            @endif

            <div style="text-align:center;margin-top:26px">
                <a href="{{ route('home') }}" class="btn btn-primary">Tiếp tục mua sắm</a>
                @auth
                    <a href="{{ route('account.orders') }}" class="btn btn-outline">Xem đơn hàng của tôi</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
