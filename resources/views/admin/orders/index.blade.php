@extends('layouts.admin')
@section('title','Đơn hàng')
@section('content')
    <div class="admin-head"><h1>Đơn hàng ({{ $orders->total() }})</h1><a class="btn btn-outline" href="{{ route('admin.orders.transfers') }}">Đối soát chuyển khoản</a></div>
    <form method="get" class="admin-tools">
        <input type="search" aria-label="Tìm đơn" name="q" value="{{ request('q') }}" placeholder="Mã đơn, khách, SĐT, giao dịch">
        <select aria-label="Trạng thái đơn" name="status">
            <option value="">Mọi trạng thái</option>
            @foreach(\App\Models\Order::STATUSES as $key => $label)
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <select aria-label="Thanh toán" name="payment">
            <option value="">Mọi thanh toán</option>
            @foreach(['paid'=>'Đã thu','unpaid'=>'Chưa thu','refund_pending'=>'Chờ hoàn tiền','refunded'=>'Đã hoàn tiền'] as $key => $label)
                <option value="{{ $key }}" @selected(request('payment') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary">Lọc đơn</button>
        <a class="admin-back" href="{{ route('admin.orders.index') }}">Bỏ lọc</a>
    </form>
    <section class="admin-card">
        @include('admin.orders.table')
        {{ $orders->links('pagination.shop') }}
    </section>
@endsection
