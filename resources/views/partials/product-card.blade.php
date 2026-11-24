@php
    $hasStorageOptions = $product->hasStorageOptions();
    $price = $hasStorageOptions ? $product->startingPrice() : $product->final_price;
    $original = (float) $product->price;
    $displayName = trim(explode('|', $product->name)[0]) ?: $product->name;
    $avgRating = $product->average_rating;
    $revCount = $product->reviews_count;
    $filledStars = $revCount > 0 ? max(1, min(5, (int) round($avgRating))) : 0;
@endphp
<article class="product-card">
    <a href="{{ route('product.show', $product) }}" class="product-thumb">
        @if($product->thumbnail)
            <img src="{{ asset($product->thumbnail) }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
        @else
            <span class="thumb-brand">{{ $product->brand?->name ?? 'TECHZONE' }}</span>
        @endif
        @if($product->discount_percent > 0)
            <span class="badge-sale">-{{ $product->discount_percent }}%</span>
        @endif
        @if($product->stock < 1)
            <span class="badge-out">Hết hàng</span>
        @endif
    </a>
    <div class="product-body">
        <a class="product-name" href="{{ route('product.show', $product) }}" title="{{ $product->name }}">{{ $displayName }}</a>
        @if($hasStorageOptions)
            <div class="product-card-storages">
                @foreach($product->storageOptions() as $opt)
                    <span class="storage-pill">{{ $opt['storage'] }}</span>
                @endforeach
            </div>
        @else
            <div class="product-meta">{{ $product->category?->name }}</div>
        @endif
        <a href="{{ route('product.show', $product) }}#danh-gia" class="product-card-rating" title="{{ $revCount > 0 ? 'Đánh giá '.$avgRating.'/5 ('.$revCount.' nhận xét)' : 'Đánh giá sản phẩm này' }}">
            <span class="stars {{ $revCount === 0 ? 'stars-empty' : '' }}" aria-hidden="true">{{ str_repeat('★', $filledStars) }}{{ str_repeat('☆', 5 - $filledStars) }}</span>
            <span class="rating-meta">
                @if($revCount > 0)
                    <strong>{{ number_format($avgRating, 1) }}</strong> <span>({{ $revCount }})</span>
                @else
                    <span>Đánh giá</span>
                @endif
            </span>
        </a>
        <div class="product-price">
            @if($hasStorageOptions)
                <span class="price-prefix">Giá từ:</span>
            @endif
            <strong>{{ number_format($price, 0, ',', '.') }}₫</strong>
            @if(!$hasStorageOptions && $original > $price)
                <s>{{ number_format($original, 0, ',', '.') }}₫</s>
            @endif
        </div>
        <form method="POST" action="{{ route('cart.add', $product) }}">
            @csrf
            <input type="hidden" name="quantity" value="1">
            @if($hasStorageOptions)
                <input type="hidden" name="variant" value="{{ $product->defaultStorageOption()['storage'] ?? '' }}">
            @endif
            <button type="submit" class="btn btn-outline btn-block" @disabled($product->stock < 1)>
                {{ $product->stock < 1 ? 'Tạm hết hàng' : 'Thêm vào giỏ' }}
            </button>
        </form>
    </div>
</article>
