@extends('layouts.admin')
@section('title', 'Tổng quan')
@section('content')
    <div class="admin-head">
        <div><h1>Tổng quan cửa hàng</h1><p class="admin-sub">Cập nhật lúc {{ now('Asia/Ho_Chi_Minh')->format('H:i · d/m/Y') }}</p></div>
        <a class="btn btn-primary" href="{{ route('admin.products.create') }}">+ Thêm sản phẩm</a>
    </div>
    <div class="metrics">
        <div class="admin-card primary-metric">Doanh thu 30 ngày<strong>{{ number_format($revenue, 0, ',', '.') }}₫</strong><small>Đơn đã giao và thu đủ, gồm phí giao hàng</small></div>
        <a class="admin-card" href="{{ route('admin.orders.index', ['status'=>'pending']) }}">Chờ xác nhận<strong>{{ $pending }}</strong><small>Xử lý đơn →</small></a>
        <a class="admin-card" href="{{ route('admin.orders.index', ['payment'=>'refund_pending']) }}">Chờ hoàn tiền<strong>{{ $refunds }}</strong><small>Xem đơn cần hoàn →</small></a>
    </div>
    <div class="admin-card conversion-card">
        <div class="admin-head">
            <h2 class="admin-h2">Chuyển đổi · 30 ngày</h2>
            <a href="{{ route('admin.orders.transfers') }}" class="admin-back">{{ $unmatched }} giao dịch cần đối soát →</a>
        </div>
        <div class="conversion-grid">
            @foreach(['Phiên truy cập' => $visits->visits, 'Xem máy' => $visits->views, 'Thêm giỏ hàng' => $visits->carts, 'Vào thanh toán' => $visits->checkouts, 'Đặt đơn' => $visits->orders] as $label => $value)
                <div>{{ $label }}<strong>{{ $value }}</strong><progress max="{{ max(1,$visits->visits) }}" value="{{ $value }}" aria-label="{{ $label }}"></progress></div>
            @endforeach
        </div>
        <p class="admin-sub">Tỷ lệ phiên đặt đơn: {{ $visits->visits ? number_format(100*$visits->orders/$visits->visits, 1, ',', '.').'%' : '—' }} · Mỗi phiên tính một lần ở từng bước, kể cả đơn huỷ. Không tính quản trị viên.</p>
        <div class="table-responsive">
            <table class="table admin-table conversion-rates">
                <thead><tr><th>Thiết bị</th>@foreach(array_keys(reset($rates)) as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($rates as $device => $columns)
                        <tr>
                            <th scope="row">{{ $device }}</th>
                            @foreach($columns as [$count, $total])
                                <td>
                                    @if($total)
                                        <b>{{ number_format($count * 100 / $total, 1, ',', '.') }}%</b> <small>({{ $count }}/{{ $total }})</small>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="admin-grid-2">
        <section class="admin-card">
            <div class="admin-head"><h2 class="admin-h2">Đơn gần đây</h2><a class="admin-back" href="{{ route('admin.orders.index') }}">Tất cả →</a></div>
            @include('admin.orders.table')
        </section>
        <div class="admin-stack">
            <section class="admin-card">
                <div class="admin-head"><h2 class="admin-h2">Sắp hết hàng</h2><a class="admin-back" href="{{ route('admin.products.index',['low'=>1]) }}">Kho hoặc phiên bản ≤ {{ \App\Models\Product::LOW_STOCK }} →</a></div>
                @forelse($low as $product)
                    <a class="metric-row" href="{{ route('admin.products.edit',$product) }}">
                        <span>{{ $product->name }}@if($labels = $product->lowStorageLabels())<br><small>{{ $labels }}</small>@endif</span>
                        <b>{{ $product->hasStorageOptions() ? 'Chung: ' : '' }}{{ $product->stock }}</b>
                    </a>
                @empty
                    <p class="admin-sub">Không có mẫu nào sắp hết hàng.</p>
                @endforelse
            </section>
            <section class="admin-card">
                <h2 class="admin-h2">Bán chạy · 30 ngày</h2>
                @forelse($top as $line)
                    <div class="metric-row">{{ $line->product_name }}<b>{{ $line->units }}</b></div>
                @empty
                    <p class="admin-sub">Chưa có đơn hoàn thành trong kỳ.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
