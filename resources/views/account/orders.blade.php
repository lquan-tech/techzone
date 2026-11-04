@extends('layouts.app')

@section('title', 'Đơn hàng của tôi — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>Đơn hàng của tôi</span>
        </nav>

        <div class="panel">
            <h1 style="font-size:20px;margin-bottom:14px">Đơn hàng của {{ auth()->user()->name }}</h1>

            @if($orders->isEmpty())
                <div class="empty" style="border:0;padding:30px 0">
                    <h2>Bạn chưa có đơn hàng nào</h2>
                    <a href="{{ route('home') }}" class="btn btn-primary">Mua sắm ngay</a>
                </div>
            @else
                <table class="table">
                    <thead>
                    <tr>
                        <th>Mã đơn</th>
                        <th>Ngày đặt</th>
                        <th>Sản phẩm</th>
                        <th>Tổng tiền</th>
                        <th>Trạng thái</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td><strong>{{ $order->code }}</strong></td>
                            <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $order->items->sum('quantity') }} sản phẩm</td>
                            <td>{{ number_format((float) $order->total, 0, ',', '.') }}₫</td>
                            <td><span class="status-pill">{{ $order->statusLabel() }}</span></td>
                            <td><a href="{{ route('checkout.success', $order->code) }}" class="link-button">Chi tiết</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>

                {{ $orders->links('pagination.shop') }}
            @endif
        </div>
    </div>
@endsection
