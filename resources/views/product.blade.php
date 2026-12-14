@extends('layouts.app')

@section('title', $product->name.' — TECHZONE')
@section('meta_description', $product->short_description ?? $product->name)

@push('meta')
    @php
        $gallery = $product->images->pluck('path')->prepend($product->thumbnail)->filter()->unique()->values();
        $schema = [
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $product->name, 'description' => $product->short_description,
            'image' => $gallery->map(fn ($path) => asset($path)),
            'offers' => collect($product->storageOptions() ?: [$selected])->map(fn ($offer) => [
                '@type' => 'Offer', 'priceCurrency' => 'VND', 'price' => $offer['final_price'],
                'url' => route('product.show', ['product' => $product, 'variant' => $offer['storage']]),
                'sku' => $product->skuFor($offer['storage']),
                'availability' => 'https://schema.org/'.($offer['stock'] > 0 ? 'InStock' : 'OutOfStock'),
            ]),
        ];
    @endphp
    @if($gallery->isNotEmpty())
        <meta property="og:image" content="{{ asset($gallery->first()) }}">
    @endif
    <script type="application/ld+json">{!! \Illuminate\Support\Js::encode($schema) !!}</script>
@endpush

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
                    @if($gallery->isNotEmpty())
                        <img src="{{ asset($gallery->first()) }}" alt="{{ $product->name }}" fetchpriority="high">
                    @else
                        {{ $product->brand?->name ?? 'TECHZONE' }}
                    @endif
                </div>
                @if($gallery->count() > 1)
                    <div class="gallery-thumbs">
                        @foreach($gallery as $path)
                            <button type="button" class="thumb" data-photo aria-label="Xem ảnh {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                <img src="{{ asset($path) }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @php
                    $reviewsCount = $reviewsCount ?? $product->approvedReviews->count();
                    $filledTopStars = $reviewsCount > 0 ? max(1, min(5, (int) round($rating))) : 0;
                    $starLabels = [
                        1 => 'Rất tệ',
                        2 => 'Tệ',
                        3 => 'Bình thường',
                        4 => 'Hài lòng',
                        5 => 'Tuyệt vời',
                    ];
                    $selectedRating = (int) old('rating', $userReview->rating ?? 5);
                @endphp
                <h1 class="product-title">{{ $product->name }}</h1>
                <a href="#danh-gia" class="product-rating">
                    <span class="stars {{ $reviewsCount === 0 ? 'stars-empty' : '' }}" aria-hidden="true">{{ str_repeat('★', $filledTopStars) }}{{ str_repeat('☆', 5 - $filledTopStars) }}</span>
                    <span>{{ $reviewsCount > 0 ? number_format($rating, 1).'/5' : 'Chưa có đánh giá' }} · {{ $reviewsCount }} nhận xét</span>
                </a>

                <div class="detail-price" data-detail-price>
                    <strong data-final-price-text>{{ number_format($selected['final_price'], 0, ',', '.') }}₫</strong>
                    <s data-original-price-text @style(['display: none' => $selected['final_price'] >= $selected['price']])>{{ number_format($selected['price'], 0, ',', '.') }}₫</s>
                    <span class="badge-sale" data-discount-badge @style(['position:static', 'display: none' => $selected['discount_percent'] <= 0])>-{{ $selected['discount_percent'] }}%</span>
                </div>

                @if($product->hasStorageOptions())
                    <div class="product-variants" data-product-variants>
                        <div class="variants-heading">
                            <span class="variants-label">Chọn dung lượng:</span>
                            <strong class="variants-active-name" data-selected-storage-text>{{ $selected['storage'] }}</strong>
                        </div>
                        <div class="variants-grid">
                            @foreach($product->storageOptions() as $opt)
                                @php
                                    $isSelected = $selected['storage'] === $opt['storage'];
                                @endphp
                                <button type="button"
                                        class="variant-btn {{ $isSelected ? 'is-active' : '' }}"
                                        data-variant-btn
                                        data-storage="{{ $opt['storage'] }}"
                                        data-price="{{ $opt['price'] }}"
                                        data-sale-price="{{ $opt['sale_price'] ?? '' }}"
                                        data-final-price="{{ $opt['final_price'] }}"
                                        data-formatted-final="{{ number_format($opt['final_price'], 0, ',', '.') }}₫"
                                        data-formatted-original="{{ number_format($opt['price'], 0, ',', '.') }}₫"
                                        data-discount="{{ $opt['discount_percent'] }}"
                                        data-stock="{{ $opt['stock'] }}"
                                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}">
                                    <span class="variant-btn-storage">{{ $opt['storage'] }}</span>
                                    <span class="variant-btn-price">{{ number_format($opt['final_price'], 0, ',', '.') }}₫</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <p class="stock-line" aria-live="polite">
                    Tình trạng:
                    @if($selected['stock'] > 0)
                        <span class="in" data-stock-text>Còn {{ $selected['stock'] }} sản phẩm</span>
                    @else
                        <span class="out" data-stock-text>Tạm hết hàng</span>
                    @endif
                    · Đã bán {{ $product->sold_count }}
                </p>

                <form method="POST" action="{{ route('cart.add', $product) }}" id="product-buy">
                    @csrf
                    @if($product->hasStorageOptions())
                        <input type="hidden" name="variant" value="{{ $selected['storage'] }}" data-variant-input>
                    @endif
                    <div class="buy-box">
                        <div class="qty" data-qty>
                            <button type="button" data-qty-minus aria-label="Giảm">−</button>
                            <input type="number" name="quantity" aria-label="Số lượng" value="1" min="1" max="{{ min(999, $selected['stock']) }}">
                            <button type="button" data-qty-plus aria-label="Tăng">+</button>
                        </div>
                        <div class="purchase-actions">
                            <div class="purchase-summary"><span data-sticky-variant>{{ $selected['storage'] }}</span> <strong data-sticky-price>{{ number_format($selected['final_price'], 0, ',', '.') }}₫</strong></div>
                            <button type="submit" class="btn btn-outline" @disabled(!$selected['stock'])>Thêm vào giỏ</button>
                            <button type="submit" class="btn btn-primary" name="buy_now" value="1" @disabled(!$selected['stock'])>Mua ngay</button>
                        </div>
                    </div>
                </form>
                @if(app(\App\Services\CartService::class)->count())
                    <small class="cart-sub">Mua ngay sẽ chuyển đến thanh toán cùng các món trong giỏ.</small>
                @endif
                @include('partials.compare-action', ['capacity' => $selected['storage'], 'detail' => true])

                <ul class="policy-list">
                    @if($product->warranty_months)<li><a href="{{ route('warranty') }}">Bảo hành {{ $product->warranty_months }} tháng · Tra cứu →</a></li>@endif
                    <li>Đổi mới trong 7 ngày nếu lỗi nhà sản xuất</li>
                    <li>Miễn phí giao hàng từ 5.000.000₫</li>
                </ul>
            </div>
        </div>

        <section class="tab-section">
            <h2>Thông số kỹ thuật</h2>
            @if($product->specs)
                <div class="table-responsive">
                    <table class="specs-table">
                        <tbody>
                        @foreach($product->specs as $label => $value)
                            @continue($label === 'storage_options' || is_array($value))
                            <tr>
                                <th>{{ $label }}</th>
                                <td>{{ $selected['storage'] && $label === 'Bộ nhớ' ? $selected['storage'] : $value }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="cart-sub">Thông số đang được cập nhật.</p>
            @endif
        </section>

        @if($description = $product->descriptionHtml())
            <section class="tab-section">
                <h2>Mô tả sản phẩm</h2>
                <div class="article-body">{!! $description !!}</div>
            </section>
        @endif

        <section class="tab-section" id="danh-gia">
            <h2>Đánh giá &amp; nhận xét ({{ $reviewsCount }})</h2>

            <div class="rating-overview">
                <div class="rating-summary-score">
                    <div class="rating-big">
                        <strong>{{ $reviewsCount > 0 ? number_format($rating, 1) : '0.0' }}</strong><span>/5</span>
                    </div>
                    <div class="rating-stars-lg {{ $reviewsCount === 0 ? 'stars-empty' : '' }}" aria-hidden="true">
                        {{ str_repeat('★', $filledTopStars) }}{{ str_repeat('☆', 5 - $filledTopStars) }}
                    </div>
                    <p class="cart-sub">{{ $reviewsCount > 0 ? $reviewsCount.' đánh giá từ khách hàng' : 'Hãy là người đầu tiên đánh giá' }}</p>
                </div>

                <div class="rating-bars">
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $bar = $ratingBreakdown[$star] ?? ['count' => 0, 'percent' => 0];
                        @endphp
                        <div class="rating-bar-row">
                            <span class="rating-bar-label">{{ $star }} <span class="star-icon">★</span></span>
                            <div class="rating-bar-track" role="progressbar" aria-label="Tỷ lệ {{ $star }} sao" aria-valuenow="{{ $bar['percent'] }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="rating-bar-fill" style="width: {{ $bar['percent'] }}%"></div>
                            </div>
                            <span class="rating-bar-count">{{ $bar['count'] }} đánh giá ({{ $bar['percent'] }}%)</span>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="review-form-card">
                <h3>{{ isset($userReview) && $userReview ? 'Cập nhật đánh giá của bạn' : 'Đánh giá sản phẩm này' }}</h3>
                <form method="POST" action="{{ route('product.reviews.store', $product) }}" class="review-form" data-review-form>
                    @csrf

                    <div class="star-picker-wrap" data-star-picker>
                        <span class="star-picker-title">Chọn mức đánh giá:</span>
                        <div class="star-picker" role="radiogroup" aria-label="Chọn số sao đánh giá">
                            @foreach($starLabels as $val => $label)
                                <label class="star-option {{ $val <= $selectedRating ? 'is-active' : '' }}" data-star-value="{{ $val }}" data-star-label="{{ $label }}" title="{{ $val }} sao - {{ $label }}">
                                    <input type="radio" name="rating" value="{{ $val }}" @checked($selectedRating === $val)>
                                    <span class="star-glyph" aria-hidden="true">★</span>
                                    <span class="sr-only">{{ $val }} sao ({{ $label }})</span>
                                </label>
                            @endforeach
                        </div>
                        <span class="star-picker-badge" data-star-caption>{{ $selectedRating }} sao — {{ $starLabels[$selectedRating] ?? 'Tuyệt vời' }}</span>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label for="review_name">Họ và tên <span class="req">*</span></label>
                            <input
                                type="text"
                                id="review_name"
                                name="name"
                                value="{{ old('name', $userReview->name ?? auth()->user()?->name) }}"
                                placeholder="Nhập họ tên của bạn"
                                maxlength="100"
                                required
                            >
                        </div>

                        <div class="form-field full">
                            <label for="review_comment">Nhận xét về sản phẩm</label>
                            <textarea
                                id="review_comment"
                                name="comment"
                                rows="3"
                                maxlength="1000"
                                placeholder="Chia sẻ cảm nhận thực tế của bạn về thiết kế, hiệu năng, thời lượng pin... (không bắt buộc)"
                            >{{ old('comment', $userReview->comment ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="review-form-actions">
                        @guest<p class="cart-sub">Nhận xét của khách vãng lai sẽ hiển thị sau khi được duyệt.</p>@endguest
                        <button type="submit" class="btn btn-primary">
                            {{ isset($userReview) && $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="review-list">
                @forelse($product->approvedReviews as $review)
                    <div class="review">
                        <div class="review-avatar" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr(trim($review->name), 0, 1)) ?: 'K' }}
                        </div>
                        <div class="review-content">
                            <div class="review-head">
                                <strong>{{ $review->name }}</strong>
                                @if($review->user_id && $buyers->contains($review->user_id))
                                    <span class="verified-purchase">✓ Đã mua hàng</span>
                                @endif
                                <span class="stars" aria-label="{{ $review->rating }} trên 5 sao">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
                                <span class="rating-tag">{{ $starLabels[$review->rating] ?? '' }}</span>
                                <span class="cart-sub">{{ $review->created_at?->format('d/m/Y') }}</span>
                            </div>
                            @if($review->comment)
                                <p>{{ $review->comment }}</p>
                            @else
                                <p class="review-no-comment">Đã đánh giá {{ $review->rating }}/5 sao.</p>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="cart-sub">Chưa có đánh giá nào cho sản phẩm này. Hãy là người đầu tiên đánh giá!</p>
                @endforelse
            </div>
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
