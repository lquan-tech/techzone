@extends('layouts.app')

@section('title', 'Giỏ hàng — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>Giỏ hàng</span>
        </nav>

        @if($cart->items->isEmpty())
            <div class="empty">
                <h2>Giỏ hàng đang trống</h2>
                <p>Chọn sản phẩm bạn thích rồi quay lại đây nhé.</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Tiếp tục mua sắm</a>
            </div>
        @else
            @php
                $subtotal = $cart->subtotal();
                $shipping = $subtotal >= 5000000 ? 0 : 50000;
            @endphp

            <div class="cart-layout">
                <div class="cart-box">
                    <h2 style="font-size:17px;margin-bottom:8px">Sản phẩm trong giỏ ({{ $cart->count() }})</h2>

                    @foreach($cart->items as $item)
                        <div class="cart-row">
                            <div class="cart-thumb">
                                @if($item->product?->thumbnail)
                                    <img src="{{ asset($item->product->thumbnail) }}" alt="{{ $item->product->name }}">
                                @else
                                    {{ $item->product?->brand?->name ?? 'TECHZONE' }}
                                @endif
                            </div>

                            <div>
                                <a class="cart-name" href="{{ route('product.show', $item->product) }}">
                                    {{ $item->product?->name ?? 'Sản phẩm đã ngừng bán' }}
                                </a>
                                <div class="cart-sub">Đơn giá: {{ number_format((float) $item->price, 0, ',', '.') }}₫</div>
                            </div>

                            <form method="POST" action="{{ route('cart.update', $item) }}">
                                @csrf
                                @method('PATCH')
                                <div class="qty" data-qty>
                                    <button type="button" data-qty-minus aria-label="Giảm">−</button>
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ max(1, (int) $item->product?->stock) }}">
                                    <button type="button" data-qty-plus aria-label="Tăng">+</button>
                                </div>
                                <button type="submit" class="link-button" style="margin-top:6px">Cập nhật</button>
                            </form>

                            <div class="cart-total">{{ number_format($item->subtotal, 0, ',', '.') }}₫</div>

                            <div class="cart-actions">
                                <form method="POST" action="{{ route('cart.remove', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="icon-button" aria-label="Xoá">×</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="summary-box">
                    <h3>Tóm tắt đơn hàng</h3>
                    <div class="summary-line">
                        <span>Tạm tính</span>
                        <strong>{{ number_format($subtotal, 0, ',', '.') }}₫</strong>
                    </div>
                    <div class="summary-line">
                        <span>Phí giao hàng</span>
                        <strong>{{ $shipping > 0 ? number_format($shipping, 0, ',', '.').'₫' : 'Miễn phí' }}</strong>
                    </div>
                    <div class="summary-line total">
                        <span>Tổng cộng</span>
                        <strong>{{ number_format($subtotal + $shipping, 0, ',', '.') }}₫</strong>
                    </div>

                    <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-block btn-lg">Tiến hành thanh toán</a>
                    <p class="summary-note">Miễn phí giao hàng cho đơn từ 5.000.000₫</p>
                    <a href="{{ route('home') }}" class="btn btn-outline btn-block">Tiếp tục mua sắm</a>
                </aside>
            </div>
        @endif
    </div>
@endsection
