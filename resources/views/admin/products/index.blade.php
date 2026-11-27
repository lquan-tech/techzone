@extends('layouts.admin')

@section('title', 'Sản phẩm')

@section('content')
    <div class="admin-head">
        <div>
            <h1>Sản phẩm</h1>
            <p class="admin-sub">{{ $products->total() }} sản phẩm · quản lý ảnh hiển thị</p>
        </div>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                <tr>
                    <th style="width:72px">Ảnh</th>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá bán</th>
                    <th>Đánh giá</th>
                    <th>Kho</th>
                    <th>Ảnh</th>
                    <th></th>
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
                            <span class="admin-muted">{{ $product->slug }}</span>
                        </td>
                        <td>{{ $product->category?->name }}</td>
                        <td>{{ number_format($product->final_price, 0, ',', '.') }}₫</td>
                        <td>
                            @if($product->reviews_count > 0)
                                <span style="color:#f59e0b;font-weight:700;">★ {{ number_format($product->average_rating, 1) }}</span>
                                <span class="admin-muted">({{ $product->reviews_count }})</span>
                            @else
                                <span class="admin-muted">—</span>
                            @endif
                        </td>
                        <td>{{ $product->stock }}</td>
                        <td>{{ $product->images_count }}</td>
                        <td><a class="btn btn-outline" href="{{ route('admin.products.images', $product) }}">Quản lý ảnh</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links('pagination.shop') }}
    </div>
@endsection
