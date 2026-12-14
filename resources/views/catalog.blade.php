@extends('layouts.app')
@php
    $heading = $category?->name ?? ($term !== '' ? 'Kết quả cho “'.$term.'”' : 'Tất cả sản phẩm');
@endphp
@section('title', $heading.' — TECHZONE')

@section('content')
<div class="container page">
    <nav class="breadcrumb"><a href="{{ route('home') }}">Trang chủ</a><span>/</span><span>{{ $category?->name ?? 'Tìm kiếm' }}</span></nav>
    <div class="toolbar listing-head">
        <div><h1>{{ $heading }}</h1><span class="cart-sub">{{ $products->total() }} sản phẩm phù hợp</span></div>
        <form method="GET" action="{{ url()->current() }}" class="sort-form">
            @foreach(request()->except(['sort','page']) as $key => $values)
                @foreach((array) $values as $value)
                    <input type="hidden" name="{{ $key }}{{ is_array($values) ? '[]' : '' }}" value="{{ $value }}">
                @endforeach
            @endforeach
            <label for="sort">Sắp xếp</label>
            <select id="sort" name="sort" data-auto-submit>
                @foreach(['newest'=>'Mới nhất','price_asc'=>'Giá thấp → cao','price_desc'=>'Giá cao → thấp','bestseller'=>'Bán chạy','top_rated'=>'Đánh giá cao'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('sort', 'newest') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <noscript><button class="btn btn-outline">Áp dụng</button></noscript>
        </form>
    </div>
    @include('partials.config-filter', $priceSlider)
    @if($products->count())
        <div class="product-grid">
            @foreach($products as $product)
                @include('partials.product-card', compact('product'))
            @endforeach
        </div>
        {{ $products->links('pagination.shop') }}
    @else
        <div class="empty">
            <h2>Chưa có sản phẩm phù hợp</h2>
            <p>Thử bỏ một bộ lọc hoặc tìm theo tên máy ngắn hơn.</p>
            <a href="{{ url()->current() }}" class="btn btn-primary">Xem tất cả</a>
        </div>
    @endif
</div>
@endsection
