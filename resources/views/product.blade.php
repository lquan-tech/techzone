@extends('layouts.app')

@section('title', $product->name.' — TECHZONE')
@section('meta_description', $product->short_description ?? $product->name)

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
                    <strong data-final-price-text>{{ number_format($product->final_price, 0, ',', '.') }}₫</strong>
                    <s data-original-price-text @style(['display: none' => $product->final_price >= (float) $product->price])>{{ number_format((float) $product->price, 0, ',', '.') }}₫</s>
                    <span class="badge-sale" data-discount-badge style="position:static" @style(['display: none' => $product->discount_percent <= 0])>-{{ $product->discount_percent }}%</span>
                </div>

                @if($product->hasStorageOptions())
                    <div class="product-variants" data-product-variants>
                        <div class="variants-heading">
                            <span class="variants-label">Chọn dung lượng:</span>
                            <strong class="variants-active-name" data-selected-storage-text>{{ $product->defaultStorageOption()['storage'] ?? '' }}</strong>
                        </div>
                        <div class="variants-grid">
                            @foreach($product->storageOptions() as $opt)
                                @php
                                    $isSelected = $loop->first;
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

                <p class="stock-line">
                    Tình trạng:
                    @if($product->stock > 0)
                        <span class="in" data-stock-text>Còn {{ $product->stock }} sản phẩm</span>
                    @else
                        <span class="out" data-stock-text>Tạm hết hàng</span>
                    @endif
                    · Đã bán {{ $product->sold_count }}
                </p>

                <form method="POST" action="{{ route('cart.add', $product) }}">
                    @csrf
                    @if($product->hasStorageOptions())
                        <input type="hidden" name="variant" value="{{ $product->defaultStorageOption()['storage'] ?? '' }}" data-variant-input>
                    @endif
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
                    <li>Hỗ trợ trả góp 0% qua thẻ tín dụng</li>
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
                                <td>{{ $value }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="cart-sub">Thông số đang được cập nhật.</p>
            @endif
        </section>

        <section class="tab-section">
            <h2>Mô tả sản phẩm</h2>
            <div class="article-body">{!! $product->description !!}</div>
        </section>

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
                            <div class="rating-bar-track" role="progressbar" aria-valuenow="{{ $bar['percent'] }}" aria-valuemin="0" aria-valuemax="100">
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
                        <button type="submit" class="btn btn-primary">
                            {{ isset($userReview) && $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá 5 sao' }}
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
