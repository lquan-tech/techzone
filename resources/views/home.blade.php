@extends('layouts.app')

@section('title', 'TECHZONE — Laptop, MacBook, điện thoại chính hãng')
@section('meta_description', 'So sánh laptop, MacBook, điện thoại và tablet tại TECHZONE. Chọn theo ngân sách, kiểm tra giá từng phiên bản, giao hàng toàn quốc.')

@section('content')
    @php
        $laptop = $categories->firstWhere('slug', 'laptop');
    @endphp
    <section class="container hero">
        <div class="hero-main">
            <span class="hero-kicker">TECHZONE · Tư vấn chọn máy</span>
            <h1>{{ $laptop ? 'Chọn đúng chiếc laptop cho công việc và học tập' : 'Chọn thiết bị phù hợp với bạn' }}</h1>
            <p>Chọn theo ngân sách, so sánh cấu hình và kiểm tra giá từng phiên bản trước khi mua.</p>
            <div class="hero-actions">
                @if($laptop)
                    <a class="btn btn-primary btn-lg" href="{{ route('category.show', $laptop) }}">Xem laptop</a>
                    <a class="btn btn-outline btn-lg" href="{{ route('advisor') }}">Tìm theo nhu cầu</a>
                @else
                    <a class="btn btn-primary btn-lg" href="{{ route('search') }}">Xem sản phẩm</a>
                @endif
            </div>
            <div class="hero-stats">
                <div><strong>{{ $productTotal }}</strong><span>mẫu sản phẩm</span></div>
                <div><strong>7 ngày</strong><span>đổi lỗi nhà sản xuất</span></div>
                <div><strong>Từ 5 triệu</strong><span>miễn phí giao hàng</span></div>
            </div>
        </div>

        @if($heroProduct)
            <div class="hero-feature">
                <span class="tag">Sản phẩm nổi bật</span>
                @if($heroProduct->thumbnail)
                    <a class="hero-feature-img" href="{{ route('product.show', $heroProduct) }}">
                        <img src="{{ asset($heroProduct->thumbnail) }}" alt="{{ $heroProduct->name }}">
                    </a>
                @endif
                <div class="hero-feature-body">
                    <h2><a href="{{ route('product.show', $heroProduct) }}">{{ $heroProduct->name }}</a></h2>
                    <div class="hero-feature-price">
                        {{ number_format($heroProduct->startingPrice(), 0, ',', '.') }}₫
                        @if(!$heroProduct->hasStorageOptions() && $heroProduct->final_price < (float) $heroProduct->price)
                            <s>{{ number_format((float) $heroProduct->price, 0, ',', '.') }}₫</s>
                        @endif
                    </div>
                    <a class="btn btn-primary" href="{{ route('product.show', $heroProduct) }}">Xem chi tiết</a>
                </div>
            </div>
        @endif
    </section>

    @if($laptop?->children->firstWhere('slug', 'laptop-van-phong')?->is_active)
        <section class="container promo-row">
            <a class="promo-banner" href="{{ route('category.show', ['category' => 'laptop-van-phong', 'price_max' => 20000000, 'sort' => 'price_asc']) }}">
                <img src="{{ asset('images/site/banners/back-to-school.webp') }}" alt="Laptop học tập và văn phòng đến 20 triệu" loading="lazy">
            </a>
        </section>
    @endif

    <section class="container section">
        <div class="section-head">
            <h2>Danh mục sản phẩm</h2>
            <a href="{{ route('search') }}">Xem tất cả →</a>
        </div>
        <div class="cat-tiles">
            @foreach($categories as $category)
                @php
                    $productCount = $category->products_count;
                @endphp
                <a class="cat-tile" href="{{ route('category.show', $category) }}">
                    <span class="cat-icon">
                        @if($category->image)
                            <img src="{{ asset($category->image) }}" alt="{{ $category->name }}" loading="lazy">
                        @endif
                    </span>
                    <strong>{{ $category->name }}</strong>
                    <small>{{ $productCount > 0 ? $productCount.' sản phẩm' : 'Sắp có hàng' }}</small>
                </a>
            @endforeach
        </div>
    </section>

    @if($brands->isNotEmpty())
        <section class="container section">
            <div class="section-head">
                <h2>Thương hiệu chính hãng</h2>
            </div>
            <div class="brand-strip">
                @foreach($brands as $brand)
                    <a class="brand-item" href="{{ route('search', ['brand' => [$brand->slug]]) }}" title="{{ $brand->name }}">
                        <img src="{{ asset($brand->logo) }}" alt="{{ $brand->name }}" loading="lazy">
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="container section">
        <div class="section-head">
            <h2>Sản phẩm nổi bật</h2>
            <a href="{{ route('search') }}">Xem tất cả →</a>
        </div>
        <div class="product-grid">
            @foreach($featured as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>

    @if($categories->contains('slug', 'pc-man-hinh'))
        <section class="container promo-row">
            <a class="promo-banner" href="{{ route('category.show', 'pc-man-hinh') }}">
                <img src="{{ asset('images/site/banners/build-pc.webp') }}" alt="Build PC chiến game" loading="lazy">
            </a>
        </section>
    @endif

    <section class="container">
        <div class="trust-row">
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                </span>
                <div><strong>Tra cứu bảo hành</strong><span>Theo serial / IMEI</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 12a9 9 0 1 0 3-6.7"/>
                        <path d="M3 4v5h5"/>
                    </svg>
                </span>
                <div><strong>Đổi trả 7 ngày</strong><span>Lỗi nhà sản xuất</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 7h11v10H3z"/>
                        <path d="M14 10h4l3 3v4h-7"/>
                        <circle cx="7" cy="18" r="1.6"/>
                        <circle cx="17.5" cy="18" r="1.6"/>
                    </svg>
                </span>
                <div><strong>Giao hàng toàn quốc</strong><span>Nhanh chóng &amp; an toàn</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="6" width="18" height="12" rx="2"/>
                        <path d="M3 10h18"/>
                    </svg>
                </span>
                <div><strong>Thanh toán linh hoạt</strong><span>COD hoặc chuyển khoản</span></div>
            </div>
        </div>
    </section>

    <section class="container section">
        <div class="section-head">
            <h2>Hàng mới về</h2>
        </div>
        <div class="product-grid">
            @foreach($newest as $product)
                @include('partials.product-card', ['product' => $product])
            @endforeach
        </div>
    </section>
@endsection
