@extends('layouts.app')
@section('title', 'So sánh sản phẩm — TECHZONE')
@section('content')
<div class="container page tools-page">
    <nav class="breadcrumb"><a href="{{ route('home') }}">Trang chủ</a> / So sánh</nav>
    <div class="tools-heading">
        <div><h1>So sánh sản phẩm</h1><p>Chọn tối đa 3 mẫu. Giá và tồn kho tính theo phiên bản đã chọn.</p></div>
        @if($items->count() < 3)<a class="btn btn-primary" href="{{ route('search') }}">+ Chọn thêm sản phẩm</a>@endif
    </div>
    @if($items->isEmpty())
        <div class="empty"><h2>Chưa chọn sản phẩm</h2><p>Bấm “+ So sánh” dưới mỗi sản phẩm để xem cấu hình cạnh nhau.</p></div>
    @else
        @if($items->count() > 1)
            <label class="only-differences"><input type="checkbox" data-differences> Chỉ hiện điểm khác biệt</label>
        @endif
        @if($items->count() === 3)<span class="compare-scroll">Vuốt ngang bảng để xem cả 3 máy →</span>@endif
        <div class="table-responsive panel comparison" tabindex="0" role="region" aria-label="Bảng so sánh cấu hình">
            <table class="specs-table">
                <thead>
                    <tr><th scope="col">Mẫu máy</th>
                        @foreach($items as $entry)
                            @php
                                $product = $entry['product'];
                                $capacity = $entry['offer']['storage'];
                            @endphp
                            <th scope="col">
                                <form method="post" action="{{ route('compare.remove', $product->id) }}">@csrf @method('DELETE')<button class="link-button">Bỏ chọn ×</button></form>
                                <a href="{{ route('product.show', ['product'=>$product,'variant'=>$capacity]) }}">
                                    @if($product->thumbnail)<img src="{{ asset($product->thumbnail) }}" alt="">@endif
                                    {{ $product->name }} {{ $capacity }}
                                </a>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    <tr><th scope="row">Giá bán</th>
                        @foreach($items as $entry)
                            <td><strong>{{ number_format($entry['offer']['final_price'], 0, ',', '.') }}₫</strong><br>{{ $entry['offer']['stock'] ? 'Còn '.$entry['offer']['stock'].' sản phẩm' : 'Hết hàng' }}</td>
                        @endforeach
                    </tr>
                    @if($items->count() > 1)
                        <tr @if($items->max('offer.final_price') == $lowest) data-same @endif>
                            <th scope="row">Chênh lệch</th>
                            @foreach($items as $entry)
                                <td>{{ $entry['offer']['final_price'] == $lowest ? 'Thấp nhất' : '+'.number_format($entry['offer']['final_price'] - $lowest, 0, ',', '.').'₫' }}</td>
                            @endforeach
                        </tr>
                    @endif
                    @foreach(collect(['Hãng','Bảo hành'])->merge($labels)->unique() as $label)
                        @php
                            $values = $items->map(fn ($entry) => match ($label) {
                                'Hãng' => $entry['product']->brand?->name,
                                'Bảo hành' => $entry['product']->warranty_months.' tháng',
                                'Bộ nhớ' => $entry['offer']['storage'] ?? $entry['product']->specs[$label] ?? null,
                                default => $entry['product']->specs[$label] ?? null,
                            });
                        @endphp
                        <tr @if($values->unique()->count() === 1) data-same @endif>
                            <th scope="row">{{ $label }}</th>
                            @foreach($values as $value)<td>{{ is_scalar($value) ? $value : '—' }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
