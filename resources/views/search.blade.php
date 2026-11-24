@extends('layouts.app')

@section('title', $term !== '' ? 'Tìm kiếm: '.$term : 'Tất cả sản phẩm')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>{{ $term !== '' ? 'Tìm kiếm' : 'Sản phẩm' }}</span>
        </nav>

        @include('partials.config-filter')

        <div class="toolbar">
            <div>
                <h1>{{ $term !== '' ? 'Kết quả cho “'.$term.'”' : 'Tất cả sản phẩm' }}</h1>
                <span class="cart-sub">{{ $products->total() }} sản phẩm</span>
            </div>
        </div>

        @if($products->isEmpty())
            <div class="empty">
                <h2>Không tìm thấy sản phẩm</h2>
                <p>Thử từ khoá ngắn hơn, ví dụ “dell”, “macbook” hoặc “gaming”.</p>
                <a href="{{ route('home') }}" class="btn btn-primary">Về trang chủ</a>
            </div>
        @else
            <div class="product-grid">
                @foreach($products as $product)
                    @include('partials.product-card', ['product' => $product])
                @endforeach
            </div>

            {{ $products->links('pagination.shop') }}
        @endif
    </div>
@endsection
