@extends('layouts.app')
@section('title', 'Chọn laptop theo ngân sách — TECHZONE')
@section('content')
<div class="container page tools-page">
    <nav class="breadcrumb"><a href="{{ route('home') }}">Trang chủ</a> / Chọn laptop</nav>
    <section class="tool-panel">
        <span class="tool-kicker">TƯ VẤN CHỌN MÁY</span>
        <h1>Bạn cần laptop để làm gì?</h1>
        <p>Đặt giới hạn chi tiêu để tìm các mẫu còn hàng, rồi so sánh cấu hình trước khi mua.</p>
        <form method="GET" class="tool-form" action="{{ route('advisor') }}">
            <label class="form-field">Nhu cầu
                <select name="need">@foreach($needs as $key => $label)<option value="{{ $key }}" @selected($key === $need)>{{ $label }}</option>@endforeach</select>
            </label>
            <label class="form-field">Ngân sách tối đa (triệu đồng)<input type="number" min="1" max="200" required name="budget" value="{{ $budget }}"></label>
            <label class="form-field">Ưu tiên
                <select name="priority">@foreach($priorities as $key => $label)<option value="{{ $key }}" @selected($key === $priority)>{{ $label }}</option>@endforeach</select>
            </label>
            <button class="btn btn-primary">Tìm máy phù hợp</button>
        </form>
    </section>
    <div class="tools-heading">
        <div><h2>{{ $needs[$need] }} · tối đa {{ $budget }} triệu</h2>
            <p>{{ match ($priority) {
                'battery' => 'Xếp theo dung lượng pin (Wh). Thời gian sử dụng còn phụ thuộc màn hình và tác vụ.',
                'performance' => 'Ưu tiên GPU rời, tiếp đến là dung lượng RAM. Cùng cấu hình ưu tiên giá thấp.',
                default => 'Ưu tiên mẫu có giá thấp nhất trong nhóm còn hàng.'
            } }}</p>
        </div>
        @if($products->isNotEmpty())
            <div class="advisor-actions">
                @if($products->count() > 1)
                    <form action="{{ route('advisor.compare') }}" method="post">
                        @csrf
                        @foreach($products as $product)<input type="hidden" name="products[]" value="{{ $product->id }}">@endforeach
                        <button class="btn btn-primary">So sánh {{ $products->count() }} máy này</button>
                    </form>
                @endif
                <button class="btn btn-outline" data-advisor-products="{{ $products->pluck('id')->implode(',') }}" data-ask-advisor="Tư vấn laptop {{ $need === 'all' ? '' : $needs[$need] }} tối đa {{ $budget }} triệu, ưu tiên {{ mb_strtolower($priorities[$priority]) }}. Giải thích ưu và nhược điểm theo cấu hình.">Hỏi trợ lý TECHZONE</button>
            </div>
        @endif
    </div>
    @if($products->isNotEmpty())
        <div class="product-grid advisor-grid">
            @foreach($products as $product)
                @include('partials.product-card', ['product'=>$product, 'recommendation'=>$notes[$product->id]])
            @endforeach
        </div>
        <a class="tool-more" href="{{ route('category.show', ['category'=>'laptop'] + $criteria) }}">Xem danh mục với bộ lọc này →</a>
    @else
        <div class="empty">Chưa có máy còn hàng phù hợp. Hãy tăng ngân sách hoặc chọn “Mọi nhu cầu”.</div>
    @endif
</div>
@endsection
