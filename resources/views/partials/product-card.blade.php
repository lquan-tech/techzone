@php
    $hasStorageOptions = $product->hasStorageOptions();
    $storage = (array) request('storage', []);
    $option = $product->listedOption($storage);
    $price = $option['final_price'] ?? $product->final_price;
    $original = $option['price'] ?? (float) $product->price;
    $available = $option['stock'] ?? $product->stock;
    $discount = $option['discount_percent'] ?? $product->discount_percent;
    $choose = $hasStorageOptions && count($product->storageOptions()) > 1 && count($storage) !== 1;
    $details = route('product.show', ['product' => $product, 'variant' => $option['storage'] ?? null]);
    $displayName = trim(explode('|', $product->name)[0]) ?: $product->name;
    $avgRating = $product->average_rating;
    $revCount = $product->reviews_count;
    $filledStars = $revCount > 0 ? max(1, min(5, (int) round($avgRating))) : 0;
@endphp
<article class="product-card" data-card="{{ $product->slug }}">
    <a href="{{ $details }}" class="product-thumb">
        @if($product->thumbnail)
            <img src="{{ asset($product->thumbnail) }}" alt="{{ $product->name }}" loading="lazy" decoding="async">
        @else
            <span class="thumb-brand">{{ $product->brand?->name ?? 'TECHZONE' }}</span>
        @endif
        @if($discount > 0)
            <span class="badge-sale">-{{ $discount }}%</span>
        @endif
        @if($available < 1)
            <span class="badge-out">Hết hàng</span>
        @endif
    </a>
    <div class="product-body">
        <a class="product-name" href="{{ $details }}" title="{{ $product->name }}">{{ $displayName }}</a>
        @if($hasStorageOptions)
            <div class="product-card-storages">
                @foreach($product->storageOptions() as $opt)
                    <a class="storage-pill {{ $option['storage'] === $opt['storage'] ? 'chosen' : '' }}" href="{{ route('product.show', ['product' => $product, 'variant' => $opt['storage']]) }}">{{ $opt['storage'] }}</a>
                @endforeach
            </div>
        @else
            <div class="product-meta">{{ $product->category?->name }}</div>
        @endif
        @isset($recommendation)<p class="advisor-note">{{ $recommendation }}</p>@endisset
        <a href="{{ $details }}#danh-gia" class="product-card-rating" title="{{ $revCount > 0 ? 'Đánh giá '.$avgRating.'/5 ('.$revCount.' nhận xét)' : 'Đánh giá sản phẩm này' }}">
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
            @if($choose)
                <span class="price-prefix">Giá từ:</span>
            @endif
            <strong>{{ number_format($price, 0, ',', '.') }}₫</strong>
            @if(!$choose && $original > $price)
                <s>{{ number_format($original, 0, ',', '.') }}₫</s>
            @endif
        </div>
        @if($choose)
            <a class="btn btn-outline btn-block" href="{{ $details }}">Chọn phiên bản</a>
        @else
        <form method="POST" action="{{ route('cart.add', $product) }}">
            @csrf
            <input type="hidden" name="quantity" value="1">
            @if($hasStorageOptions)
                <input type="hidden" name="variant" value="{{ $option['storage'] }}">
            @endif
            <button type="submit" class="btn btn-outline btn-block" @disabled($available < 1)>
                {{ $available < 1 ? 'Tạm hết hàng' : 'Thêm vào giỏ' }}
            </button>
        </form>
        @endif
        @include('partials.compare-action', ['capacity' => $option['storage'] ?? null, 'detail' => false])
    </div>
</article>
