@extends('layouts.app')

@section('title', 'Thanh toán — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('cart.index') }}">Giỏ hàng</a>
            <span>/</span>
            <span>Thanh toán</span>
        </nav>

        <form method="POST" action="{{ route('checkout.store') }}" data-checkout data-initial-total="{{ $subtotal + $shipping }}">
            @csrf
            <input type="hidden" name="fingerprint" value="{{ $fingerprint }}">
            <input type="hidden" name="quoted_total" value="{{ $total }}">

            <div class="cart-layout">
                <div class="cart-box">
                    <h1 style="font-size:17px;margin-bottom:14px">Thông tin nhận hàng</h1>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="customer_name">Họ và tên *</label>
                            <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', auth()->user()->name ?? '') }}" required>
                        </div>

                        <div class="form-field">
                            <label for="phone">Số điện thoại *</label>
                            <input id="phone" type="tel" name="phone" value="{{ old('phone', auth()->user()->phone ?? '') }}" placeholder="0912345678" required>
                        </div>

                        <div class="form-field">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}">
                        </div>

                        <div class="form-field">
                            <label for="province">Tỉnh / thành phố *</label>
                            <input id="province" type="text" name="province" value="{{ old('province') }}" required>
                        </div>

                        <div class="form-field">
                            <label for="district">Quận / huyện</label>
                            <input id="district" type="text" name="district" value="{{ old('district') }}">
                        </div>

                        <div class="form-field">
                            <label for="ward">Phường / xã</label>
                            <input id="ward" type="text" name="ward" value="{{ old('ward') }}">
                        </div>

                        <div class="form-field full">
                            <label for="address">Địa chỉ cụ thể *</label>
                            <input id="address" type="text" name="address" value="{{ old('address') }}" placeholder="Số nhà, tên đường" required>
                        </div>

                        <div class="form-field full">
                            <label for="note">Ghi chú đơn hàng</label>
                            <textarea id="note" name="note" rows="3" placeholder="Ví dụ: giao ngoài giờ hành chính">{{ old('note') }}</textarea>
                        </div>
                    </div>

                    <h2 style="font-size:17px;margin:24px 0 12px">Phương thức thanh toán</h2>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')>
                            <div>
                                <strong>Thanh toán khi nhận hàng (COD)</strong>
                                <span>Kiểm tra hàng trước khi thanh toán.</span>
                            </div>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="bank" @checked(old('payment_method') === 'bank')>
                            <div>
                                <strong>Chuyển khoản ngân hàng / VietQR</strong>
                                <span>Chuyển khoản trong 30 phút sau khi đặt hàng.</span>
                            </div>
                        </label>
                    </div>
                </div>

                <aside class="summary-box">
                    <h2>Đơn hàng của bạn</h2>

                    @foreach($cart->items as $item)
                        <div class="summary-line">
                            <span>{{ $item->product?->name }} {{ $item->variant }} × {{ $item->quantity }}
                                <small class="cart-sub">{{ number_format($item->price, 0, ',', '.') }}₫ / sản phẩm</small>
                            </span>
                            <strong>{{ number_format($item->subtotal, 0, ',', '.') }}₫</strong>
                        </div>
                    @endforeach

                    <div class="summary-line" style="border-top:1px solid var(--line);margin-top:6px;padding-top:12px">
                        <span>Tạm tính</span>
                        <strong>{{ number_format($subtotal, 0, ',', '.') }}₫</strong>
                    </div>
                    <div class="summary-line">
                        <span>Phí giao hàng</span>
                        <strong>{{ $shipping > 0 ? number_format($shipping, 0, ',', '.').'₫' : 'Miễn phí' }}</strong>
                    </div>

                    <div class="form-field" style="margin-top:12px">
                        <label for="coupon_code">Mã giảm giá</label>
                        <input id="coupon_code" type="text" name="coupon_code" value="{{ $coupon?->code ?? old('coupon_code') }}" placeholder="Nhập mã nếu có">
                        <button type="submit" class="btn btn-outline" data-quote formaction="{{ route('checkout.quote') }}" formnovalidate>Áp dụng mã</button>
                        <span role="status" data-quote-status>@if(!$coupon && old('coupon_code'))Vui lòng áp dụng lại mã để cập nhật tổng tiền.@endif</span>
                    </div>
                    <div class="summary-line"><span>Giảm giá</span><strong data-discount>-{{ number_format($discount, 0, ',', '.') }}₫</strong></div>

                    <div class="summary-line total">
                        <span>Tổng cộng</span>
                        <strong data-total>{{ number_format($total, 0, ',', '.') }}₫</strong>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block btn-lg">Đặt hàng</button>
                    <p class="summary-note">Bằng cách đặt hàng, bạn đồng ý với <a class="link-button" href="{{ route('policies') }}" target="_blank" rel="noopener">chính sách bán hàng</a> của TECHZONE.</p>
                </aside>
            </div>
        </form>
    </div>
@endsection
