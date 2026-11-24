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
                    <div class="cart-box-header">
                        <h2 style="font-size:17px;margin:0">Sản phẩm trong giỏ ({{ $cart->count() }})</h2>
                        <span class="cart-swipe-tip mobile-only">💡 Vuốt sang trái để xoá</span>
                    </div>

                    @foreach($cart->items as $item)
                        <div class="cart-item" data-cart-item>
                            <div class="cart-swipe-action" data-swipe-action>
                                <form method="POST" action="{{ route('cart.remove', $item) }}" class="cart-swipe-form">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cart-swipe-btn" aria-label="Xoá sản phẩm">
                                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="3 6 5 6 21 6"></polyline>
                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                            <line x1="10" y1="11" x2="10" y2="17"></line>
                                            <line x1="14" y1="11" x2="14" y2="17"></line>
                                        </svg>
                                        <span>Xoá</span>
                                    </button>
                                </form>
                            </div>

                            <div class="cart-row" data-swipe-content>
                                <div class="cart-item-top">
                                    <div class="cart-thumb">
                                        @if($item->product?->thumbnail)
                                            <img src="{{ asset($item->product->thumbnail) }}" alt="{{ $item->product->name }}">
                                        @else
                                            {{ $item->product?->brand?->name ?? 'TECHZONE' }}
                                        @endif
                                    </div>

                                    <div class="cart-info">
                                        <a class="cart-name" href="{{ route('product.show', $item->product) }}">
                                            {{ $item->product?->name ?? 'Sản phẩm đã ngừng bán' }}
                                        </a>
                                        @if($item->variant)
                                            <div class="cart-item-variant">
                                                <span class="badge-variant">Dung lượng: {{ $item->variant }}</span>
                                            </div>
                                        @endif
                                        <div class="cart-sub">Đơn giá: {{ number_format((float) $item->price, 0, ',', '.') }}₫</div>
                                    </div>

                                    <div class="cart-actions desktop-only">
                                        <form method="POST" action="{{ route('cart.remove', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="icon-button" aria-label="Xoá">×</button>
                                        </form>
                                    </div>
                                </div>

                                <div class="cart-item-bottom">
                                    <form method="POST" action="{{ route('cart.update', $item) }}" class="cart-qty-form">
                                        @csrf
                                        @method('PATCH')
                                        <div class="qty" data-qty>
                                            <button type="button" data-qty-minus aria-label="Giảm">−</button>
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ max(1, (int) $item->product?->stock) }}">
                                            <button type="button" data-qty-plus aria-label="Tăng">+</button>
                                        </div>
                                        <button type="submit" class="link-button cart-qty-submit">Cập nhật</button>
                                    </form>

                                    <div class="cart-total">{{ number_format($item->subtotal, 0, ',', '.') }}₫</div>
                                </div>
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
                    <a href="{{ route('home') }}" class="btn btn-outline btn-block">Tiếp tục mua sắm</a>
                </aside>
            </div>
        @endif
    </div>
@endsection
