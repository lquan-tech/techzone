@extends('layouts.app')

@section('title', $category->name.' — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>{{ $category->name }}</span>
        </nav>

        <div class="catalog-layout">
            <aside class="sidebar {{ (count($filters['brand']) > 0 || $filters['price']) ? 'is-open' : '' }}" data-filter-sidebar>
                @php
                    $activeFiltersCount = count($filters['brand']) + ($filters['price'] ? 1 : 0);
                @endphp
                <button type="button" class="sidebar-toggle-btn" data-filter-toggle aria-expanded="{{ $activeFiltersCount > 0 ? 'true' : 'false' }}">
                    <span class="sidebar-toggle-title">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:16px;height:16px">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <span>Bộ lọc sản phẩm</span>
                        @if($activeFiltersCount > 0)
                            <span class="badge-filter-count">{{ $activeFiltersCount }}</span>
                        @endif
                    </span>
                    <svg class="chevron-icon sidebar-chevron" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <form method="GET" action="{{ route('category.show', $category) }}" class="sidebar-form">
                    <h3 class="sidebar-heading">Bộ lọc</h3>

                    @if($brands->isNotEmpty())
                        <div class="filter-group">
                            <h3>Thương hiệu</h3>
                            @foreach($brands as $brand)
                                <label>
                                    <input type="checkbox" name="brand[]" value="{{ $brand->slug }}"
                                        @checked(in_array($brand->slug, $filters['brand'], true))>
                                    {{ $brand->name }}
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div class="filter-group">
                        <h3>Khoảng giá</h3>
                        @foreach([
                            '0-10000000' => 'Dưới 10 triệu',
                            '10000000-20000000' => '10 – 20 triệu',
                            '20000000-30000000' => '20 – 30 triệu',
                            '30000000-999999999' => 'Trên 30 triệu',
                        ] as $value => $label)
                            <label>
                                <input type="radio" name="price" value="{{ $value }}"
                                    @checked($filters['price'] === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>

                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Áp dụng</button>
                        <a href="{{ route('category.show', $category) }}" class="btn btn-outline">Xoá</a>
                    </div>
                </form>
            </aside>

            <section class="catalog-main-content">
                @include('partials.config-filter')

                <div class="toolbar">
                    <div>
                        <h1>{{ $category->name }}</h1>
                        <span class="cart-sub">{{ $products->total() }} sản phẩm phù hợp</span>
                    </div>
                    <form method="GET" action="{{ route('category.show', $category) }}" class="sort-form">
                        @foreach(request()->except(['sort', 'page']) as $k => $v)
                            @if(is_array($v))
                                @foreach($v as $subV)
                                    <input type="hidden" name="{{ $k }}[]" value="{{ $subV }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                            @endif
                        @endforeach
                        <label for="sort">Sắp xếp</label>
                        <select id="sort" name="sort" onchange="this.form.submit()">
                            <option value="newest" @selected($filters['sort'] === 'newest')>Mới nhất</option>
                            <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Giá thấp → cao</option>
                            <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Giá cao → thấp</option>
                            <option value="bestseller" @selected($filters['sort'] === 'bestseller')>Bán chạy</option>
                            <option value="top_rated" @selected($filters['sort'] === 'top_rated')>Đánh giá cao</option>
                        </select>
                    </form>
                </div>

                @if($products->isEmpty())
                    <div class="empty">
                        <h2>Chưa có sản phẩm phù hợp</h2>
                        <p>Thử bỏ bộ lọc hoặc chọn danh mục khác.</p>
                        <a href="{{ route('category.show', $category) }}" class="btn btn-primary">Xoá bộ lọc</a>
                    </div>
                @else
                    <div class="product-grid">
                        @foreach($products as $product)
                            @include('partials.product-card', ['product' => $product])
                        @endforeach
                    </div>

                    {{ $products->links('pagination.shop') }}
                @endif
            </section>
        </div>
    </div>
@endsection
