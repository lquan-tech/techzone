@extends('layouts.app')

@section('title', $product->name.' — TECHZONE')
@section('meta_description', $product->short_description)

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            @if($product->category)
                <a href="{{ route('category.show', $product->category) }}">{{ $product->category->name }}</a>
                <span>/</span>
            @endif
            <span>{{ $product->name }}</span>
        </nav>

        <div class="product-detail">
            <div>
                <div class="gallery-main">
                    @if($product->thumbnail)
                        <img src="{{ asset($product->thumbnail) }}" alt="{{ $product->name }}">
                    @else
                        {{ $product->brand?->name ?? 'TECHZONE' }}
                    @endif
                </div>
                <div class="gallery-thumbs">
                    @forelse($product->images as $image)
                        <img class="thumb" src="{{ asset($image->path) }}" alt="{{ $product->name }} — ảnh {{ $loop->iteration }}" loading="lazy">
                    @empty
                        <div class="thumb">Ảnh 1</div>
                        <div class="thumb">Ảnh 2</div>
                        <div class="thumb">Ảnh 3</div>
                    @endforelse
                </div>
            </div>

            <div>
                <h1 class="product-title">{{ $product->name }}</h1>
                <div class="product-rating">
                    ★★★★★
                    <span>{{ $rating > 0 ? $rating.'/5' : 'Chưa có đánh giá' }} · {{ $product->approvedReviews->count() }} nhận xét</span>
                </div>

                <div class="detail-price">
                    <strong>{{ number_format($product->final_price, 0, ',', '.') }}₫</strong>
                    @if($product->final_price < (float) $product->price)
                        <s>{{ number_format((float) $product->price, 0, ',', '.') }}₫</s>
                        <span class="badge-sale" style="position:static">-{{ $product->discount_percent }}%</span>
                    @endif
                </div>

                <p class="stock-line">
                    Tình trạng:
                    @if($product->stock > 0)
                        <span class="in">Còn {{ $product->stock }} sản phẩm</span>
                    @else
                        <span class="out">Tạm hết hàng</span>
                    @endif
                    · Đã bán {{ $product->sold_count }}
                </p>

                <form method="POST" action="{{ route('cart.add', $product) }}">
                    @csrf
                    <div class="buy-box">
                        <div class="qty" data-qty>
                            <button type="button" data-qty-minus aria-label="Giảm">−</button>
                            <input type="number" name="quantity" value="1" min="1" max="{{ max(1, $product->stock) }}">
                            <button type="button" data-qty-plus aria-label="Tăng">+</button>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg" @disabled($product->stock < 1)>
                            {{ $product->stock < 1 ? 'Tạm hết hàng' : 'Thêm vào giỏ hàng' }}
                        </button>
                    </div>
                </form>

                <ul class="policy-list">
                    <li>Bảo hành {{ $product->warranty_months }} tháng chính hãng</li>
                    <li>Đổi mới trong 7 ngày nếu lỗi nhà sản xuất</li>
                    <li>Miễn phí giao hàng cho đơn từ 5.000.000₫</li>
                    <li>Hỗ trợ trả góp 0% qua thẻ tín dụng</li>
                </ul>
            </div>
        </div>

        <section class="tab-section">
            <h2>Thông số kỹ thuật</h2>
            @if($product->specs)
                <table class="specs-table">
                    <tbody>
                    @foreach($product->specs as $label => $value)
                        <tr>
                            <th>{{ $label }}</th>
                            <td>{{ $value }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @else
                <p class="cart-sub">Thông số đang được cập nhật.</p>
            @endif
        </section>

        <section class="tab-section">
            <h2>Mô tả sản phẩm</h2>
            <div class="article-body">{!! $product->description !!}</div>
        </section>

        <section class="tab-section">
            <h2>Đánh giá ({{ $product->approvedReviews->count() }})</h2>
            @forelse($product->approvedReviews as $review)
                <div class="review">
                    <div class="review-head">
                        <strong>{{ $review->name }}</strong>
                        <span class="stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                        <span class="cart-sub">{{ $review->created_at->format('d/m/Y') }}</span>
                    </div>
                    <p>{{ $review->comment }}</p>
                </div>
            @empty
                <p class="cart-sub">Chưa có đánh giá nào cho sản phẩm này.</p>
            @endforelse
        </section>

        @if($related->isNotEmpty())
            <section class="section">
                <div class="section-head">
                    <h2>Sản phẩm cùng danh mục</h2>
                </div>
                <div class="product-grid">
                    @foreach($related as $item)
                        @include('partials.product-card', ['product' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
