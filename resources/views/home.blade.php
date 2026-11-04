@extends('layouts.app')

@section('title', 'TECHZONE — Laptop, MacBook, điện thoại chính hãng')
@section('meta_description', 'Mua laptop, MacBook, điện thoại, tablet chính hãng tại TECHZONE. Bảo hành dài, trả góp 0%, giao hàng toàn quốc.')

@section('content')
    <section class="container hero">
        <div class="hero-main">
            <span class="hero-kicker">Bảo hành chính hãng · Trả góp 0%</span>
            <h1>Chọn đúng chiếc laptop cho công việc và học tập</h1>
            <p>Tư vấn cấu hình theo nhu cầu, giá minh bạch, hỗ trợ đổi trả trong 7 ngày. Hơn 600 mẫu laptop, MacBook và thiết bị di động sẵn hàng.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="{{ route('category.show', 'laptop') }}">Xem laptop</a>
                <a class="btn btn-outline btn-lg" href="{{ route('search') }}">Tìm theo nhu cầu</a>
            </div>
            <div class="hero-stats">
                <div><strong>600+</strong><span>mẫu sản phẩm</span></div>
                <div><strong>36 tháng</strong><span>bảo hành chính hãng</span></div>
                <div><strong>0%</strong><span>trả góp qua thẻ</span></div>
            </div>
        </div>

        @if($heroProduct)
            <div class="hero-feature">
                <span class="tag">Sản phẩm nổi bật</span>
                <a class="hero-feature-img" href="{{ route('product.show', $heroProduct) }}">
                    <img src="{{ asset($heroProduct->thumbnail) }}" alt="{{ $heroProduct->name }}">
                </a>
                <div class="hero-feature-body">
                    <h3><a href="{{ route('product.show', $heroProduct) }}">{{ $heroProduct->name }}</a></h3>
                    <div class="hero-feature-price">
                        {{ number_format($heroProduct->final_price, 0, ',', '.') }}₫
                        @if($heroProduct->final_price < (float) $heroProduct->price)
                            <s>{{ number_format((float) $heroProduct->price, 0, ',', '.') }}₫</s>
                        @endif
                    </div>
                    <a class="btn btn-primary" href="{{ route('product.show', $heroProduct) }}">Xem chi tiết</a>
                </div>
            </div>
        @endif
    </section>

    <section class="container promo-row">
        <a class="promo-banner" href="{{ route('search') }}">
            <img src="{{ asset('images/site/banners/back-to-school.webp') }}" alt="Ưu đãi đặc quyền cho học sinh sinh viên" loading="lazy">
        </a>
    </section>

    <section class="container section">
        <div class="section-head">
            <h2>Danh mục sản phẩm</h2>
            <a href="{{ route('search') }}">Xem tất cả →</a>
        </div>
        <div class="cat-tiles">
            @foreach($categories as $category)
                @php
                    $productCount = $category->products_count + $category->children->sum('products_count');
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
                    <a class="brand-item" href="{{ route('search', ['q' => $brand->name]) }}" title="{{ $brand->name }}">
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

    <section class="container promo-row">
        <a class="promo-banner" href="{{ route('category.show', 'pc-man-hinh') }}">
            <img src="{{ asset('images/site/banners/build-pc.webp') }}" alt="Build PC chiến game" loading="lazy">
        </a>
    </section>

    <section class="container">
        <div class="trust-row">
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/>
                        <path d="M9 12l2 2 4-4"/>
                    </svg>
                </span>
                <div><strong>Bảo hành chính hãng</strong><span>Tới 36 tháng</span></div>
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
                <div><strong>Giao hàng toàn quốc</strong><span>Miễn phí từ 5 triệu</span></div>
            </div>
            <div class="trust-item">
                <span class="trust-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="6" width="18" height="12" rx="2"/>
                        <path d="M3 10h18"/>
                    </svg>
                </span>
                <div><strong>Trả góp 0%</strong><span>Qua thẻ tín dụng</span></div>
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

    <section class="container section">
        <div class="section-head">
            <h2>Tư vấn &amp; thủ thuật</h2>
        </div>
        <div class="post-grid">
            @foreach($posts as $post)
                <article class="post-card">
                    <a href="{{ route('post.show', $post) }}" class="post-cover">TECHZONE Blog</a>
                    <div class="post-body">
                        <h3><a href="{{ route('post.show', $post) }}">{{ $post->title }}</a></h3>
                        <p>{{ $post->excerpt }}</p>
                        <span class="date">{{ $post->published_at?->format('d/m/Y') }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endsection
