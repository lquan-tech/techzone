@extends('layouts.app')

@section('title', 'Đơn '.$order->code.' · '.$order->statusLabel().' — TECHZONE')
@push('meta')
    <meta name="robots" content="noindex,nofollow">
@endpush

@section('content')
    <div class="container page">
        <div class="panel order-detail" style="max-width:820px;margin:0 auto">
            <div style="text-align:center;margin-bottom:22px">
                @if($order->status !== 'cancelled')<div style="font-size:42px">✓</div>@endif
                <h1 style="font-size:24px">{{ $order->status === 'pending' ? 'Đặt hàng thành công' : $order->statusLabel() }}</h1>
                <p class="cart-sub">{{ $order->paymentLabel() }} @if($order->tracking_number) · Vận đơn: {{ $order->tracking_number }} @endif</p>
            </div>

            <div class="table-responsive">
                <table class="table table-kv">
                    <tbody>
                    <tr>
                        <th>Mã đơn hàng</th>
                        <td><strong>{{ $order->code }}</strong></td>
                    </tr>
                    <tr>
                        <th>Trạng thái</th>
                        <td><span class="status-pill">{{ $order->statusLabel() }}</span></td>
                    </tr>
                    <tr>
                        <th>Ngày đặt</th>
                        <td>{{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                    </tr>
                    <tr>
                        <th>Người nhận</th>
                        <td>{{ $order->customer_name }} · {{ $order->phone }}</td>
                    </tr>
                    <tr>
                        <th>Địa chỉ</th>
                        <td>{{ $order->address }}, {{ $order->ward }} {{ $order->district }} {{ $order->province }}</td>
                    </tr>
                    <tr>
                        <th>Thanh toán</th>
                        <td>{{ $order->paymentMethodLabel() }}</td>
                    </tr>
                    </tbody>
                </table>
            </div>

            <h2 style="font-size:17px;margin:22px 0 10px">Sản phẩm</h2>
            <div class="table-responsive">
                <table class="table order-lines">
                    <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Đơn giá</th>
                        <th>SL</th>
                        <th style="text-align:right">Thành tiền</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td data-label="Đơn giá">{{ number_format((float) $item->price, 0, ',', '.') }}₫</td>
                            <td data-label="Số lượng">{{ $item->quantity }}</td>
                            <td data-label="Thành tiền" style="text-align:right">{{ number_format((float) $item->subtotal, 0, ',', '.') }}₫</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:16px;margin-left:auto;max-width:320px">
                <div class="summary-line"><span>Tạm tính</span><strong>{{ number_format((float) $order->subtotal, 0, ',', '.') }}₫</strong></div>
                @if((float) $order->discount > 0)
                    <div class="summary-line"><span>Giảm giá ({{ $order->coupon_code }})</span><strong>-{{ number_format((float) $order->discount, 0, ',', '.') }}₫</strong></div>
                @endif
                <div class="summary-line"><span>Phí giao hàng</span><strong>{{ (float) $order->shipping_fee > 0 ? number_format((float) $order->shipping_fee, 0, ',', '.').'₫' : 'Miễn phí' }}</strong></div>
                <div class="summary-line total"><span>Tổng cộng</span><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></div>
            </div>

            @if($order->payment_method === 'bank' && $order->canPay())
                <div class="bank-transfer" data-payment-watch data-until="{{ $order->expires_at?->timestamp }}">
                    <h2>Thanh toán bằng VietQR</h2>
                    @if($order->expires_at)
                        <p>Giữ hàng đến {{ $order->expires_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }} (giờ Việt Nam).</p>
                    @endif

                    @if($vietQrUrl)
                        <div class="vietqr-grid">
                            <img src="{{ $vietQrUrl }}" alt="Mã VietQR thanh toán đơn {{ $order->code }}" loading="lazy">

                            <div class="vietqr-info">
                                <p><span>Ngân hàng (BIN)</span><strong>{{ $vietQrBank['bank_id'] }}</strong></p>
                                <p><span>Số tài khoản</span><strong>{{ $vietQrBank['account_no'] }}</strong></p>
                                <p><span>Chủ tài khoản</span><strong>{{ $vietQrBank['account_name'] }}</strong></p>
                                <p><span>Số tiền</span><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></p>
                                <p><span>Nội dung chuyển khoản</span><strong>Thanh toan don {{ $order->code }}</strong></p>
                            </div>
                        </div>

                        <p class="hint">
                            Mở ứng dụng ngân hàng, quét mã và chuyển đúng số tiền/nội dung.
                            Trạng thái thanh toán sẽ tự cập nhật khi TECHZONE ghi nhận tiền.
                        </p>
                    @else
                        <p>Chưa cấu hình tài khoản VietQR. Nhân viên sẽ gửi thông tin tài khoản sau khi xác nhận đơn hàng.</p>
                    @endif
                </div>
            @elseif($order->expires_at && !$order->expires_at->isFuture() && $order->payment_status === 'unpaid')
                <p class="alert alert-error">Đã hết thời gian giữ hàng. Vui lòng không chuyển khoản cho đơn này.</p>
            @endif

            <div style="text-align:center;margin-top:26px">
                <a href="{{ route('home') }}" class="btn btn-primary">Tiếp tục mua sắm</a>
                @auth
                    <a href="{{ route('account.orders') }}" class="btn btn-outline">Xem đơn hàng của tôi</a>
                @endauth
            </div>
        </div>
    </div>
@endsection
