@extends('layouts.admin')

@section('title', 'Sản phẩm')

@section('content')
    <div class="admin-head">
        <div>
            <h1>Sản phẩm</h1>
            <p class="admin-sub">{{ $products->total() }} sản phẩm · giá, tồn kho và ảnh</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.products.create') }}">+ Thêm sản phẩm</a>
    </div>
    <form class="admin-tools" method="get">
        <input type="search" name="q" value="{{ request('q') }}" aria-label="Tìm sản phẩm" placeholder="Tìm theo tên hoặc SKU">
        <label><input type="checkbox" value="1" name="low" @checked(request('low'))> Kho hoặc phiên bản ≤ {{ \App\Models\Product::LOW_STOCK }}</label>
        <button class="btn btn-primary">Tìm sản phẩm</button>
    </form>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table admin-table admin-inventory">
                <thead>
                <tr>
                    <th style="width:72px">Ảnh</th>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th>Đánh giá</th>
                    <th>Kho</th>
                    <th>Số ảnh</th>
                    <th>Thao tác</th>
                </tr>
                </thead>
                <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>
                            @if($product->thumbnail)
                                <img class="admin-thumb" src="{{ asset($product->thumbnail) }}" alt="">
                            @else
                                <span class="admin-thumb admin-thumb-empty">—</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $product->name }}</strong><br>
                            <span class="admin-muted">{{ $product->sku }} {{ $product->is_active ? '' : '· Đang ẩn' }}</span>
                        </td>
                        <td>{{ $product->category?->name }}</td>
                        <td>{{ number_format($product->startingPrice(), 0, ',', '.') }}₫</td>
                        <td>
                            @if($product->reviews_count > 0)
                                <span style="color:#f59e0b;font-weight:700;">★ {{ number_format($product->average_rating, 1) }}</span>
                                <span class="admin-muted">({{ $product->reviews_count }})</span>
                            @else
                                <span class="admin-muted">—</span>
                            @endif
                        </td>
                        <td>
                            {{ $product->hasStorageOptions() ? 'Chung: ' : '' }}{{ $product->stock }}
                            @if($labels = $product->lowStorageLabels())<br><small>{{ $labels }}</small>@endif
                        </td>
                        <td>{{ $product->images_count }}</td>
                        <td>
                            <a class="admin-back" href="{{ route('admin.products.edit', $product) }}">Chỉnh sửa</a><br>
                            <a class="admin-back" href="{{ route('admin.products.images', $product) }}">Quản lý ảnh</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links('pagination.shop') }}
    </div>
@endsection
