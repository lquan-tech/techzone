@extends('layouts.admin')
@section('title', $order->code)
@section('content')
    <div class="admin-head">
        <div><a class="admin-back" href="{{ route('admin.orders.index') }}">← Đơn hàng</a><h1>{{ $order->code }}</h1></div>
        <span class="status-pill">{{ $order->statusLabel() }} · {{ $order->paymentLabel() }}</span>
    </div>
    <div class="admin-grid-2">
        <div class="admin-stack">
            <section class="admin-card">
                <h2 class="admin-h2">Chi tiết đơn</h2>
                @foreach($order->items as $item)
                    <div class="metric-row">
                        <span>{{ $item->product_name }} × {{ $item->quantity }}<br><small>{{ $item->sku }} · {{ number_format($item->price, 0, ',', '.') }}₫ / sản phẩm</small></span>
                        <b>{{ number_format($item->subtotal, 0, ',', '.') }}₫</b>
                    </div>
                @endforeach
                <div class="metric-row">Giảm giá {{ $order->coupon_code }}<span>−{{ number_format($order->discount, 0, ',', '.') }}₫</span></div>
                <div class="metric-row">Phí giao hàng<span>{{ number_format($order->shipping_fee, 0, ',', '.') }}₫</span></div>
                <div class="metric-row">{{ $order->paymentMethodLabel() }}<b>{{ number_format($order->total, 0, ',', '.') }}₫</b></div>
                @if($order->payment_reference)<p>Giao dịch: {{ $order->payment_reference }}</p>@endif
                @if($order->expires_at)<p>Hạn chuyển khoản: {{ $order->expires_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</p>@endif
            </section>
            @if($order->status === 'completed')
                <section class="admin-card">
                    <h2 class="admin-h2">Bảo hành theo máy</h2>
                    @foreach($order->items as $line)
                        <p>{{ $line->product_name }} · {{ $line->warranty_months ?? 0 }} tháng · {{ $line->warranties->count() }}/{{ $line->quantity }} máy</p>
                        @foreach($line->warranties as $warranty)
                            <form method="post" class="metric-row" action="{{ route('admin.warranty.destroy', [$order,$warranty]) }}">
                                @csrf @method('DELETE')
                                <span>{{ $warranty->serial }} · đến {{ $warranty->ends_on->format('d/m/Y') }}</span>
                                <button class="link-button">Gỡ số máy</button>
                            </form>
                        @endforeach
                        @if($line->warranty_months && $line->warranties->count() < $line->quantity)
                            <form method="post" class="admin-tools" action="{{ route('admin.warranty.store',$order) }}">
                                @csrf
                                <input type="hidden" name="item" value="{{ $line->id }}">
                                <input type="search" name="serial" aria-label="Serial hoặc IMEI" required placeholder="Serial / IMEI">
                                <button class="btn btn-outline">Đăng ký</button>
                            </form>
                        @endif
                    @endforeach
                </section>
            @endif
            <section class="admin-card">
                <h2 class="admin-h2">Giao đến</h2>
                <p>{{ $order->customer_name }} · {{ $order->phone }} · {{ $order->email }}</p>
                <p>{{ collect([$order->address,$order->ward,$order->district,$order->province])->filter()->implode(', ') }}</p>
                @if($order->note)<p>Ghi chú: {{ $order->note }}</p>@endif
                @if($order->tracking_number)<p>Vận đơn: {{ $order->tracking_number }}</p>@endif
            </section>
        </div>
        <div class="admin-stack">
            @if($actions)
                <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="admin-card admin-stack">
                    @csrf @method('PATCH')
                    <h2 class="admin-h2">Xử lý đơn</h2>
                    @if(isset($actions['shipping']))
                        <label class="form-field">Mã vận đơn<input name="tracking" maxlength="100"></label>
                    @endif
                    @if(isset($actions['paid']) || isset($actions['refunded']))
                        <label class="form-field">Mã giao dịch thu / hoàn tiền<input name="reference" maxlength="90"></label>
                        <p class="admin-sub">Chỉ ghi nhận khi đã đối chiếu giao dịch. Nút xác nhận không chuyển tiền.</p>
                    @endif
                    @foreach($actions as $key => $label)
                        <button class="btn {{ $key === 'cancelled' ? 'btn-outline danger' : 'btn-primary' }}" name="action" value="{{ $key }}">{{ $label }}</button>
                    @endforeach
                </form>
            @endif
            <section class="admin-card">
                <h2 class="admin-h2">Lịch sử xử lý</h2>
                @foreach($history as $record)
                    <div class="metric-row">
                        <span>{{ (\App\Models\Order::STATUSES + ['created'=>'Đặt hàng','paid'=>'Đã thu tiền','expired'=>'Hết hạn','refunded'=>'Đã hoàn tiền','warranty'=>'Đăng ký bảo hành'])[Str::after($record->action, 'order.')] ?? $record->action }}
                        <br><small>{{ $record->user_id ? 'Tài khoản #'.$record->user_id : 'Hệ thống / khách' }} {{ $record->meta['reference'] ?? '' }}</small>
                        @foreach($record->meta['stock'] ?? [] as $movement)
                            <br><small>#{{ $movement['product_id'] }} · Kho {{ $movement['before'] }} → {{ $movement['after'] }}
                                @if(isset($movement['variant_before']))
                                    · {{ $movement['variant'] }}: {{ $movement['variant_before'] }} → {{ $movement['variant_after'] }}
                                @endif
                            </small>
                        @endforeach
                        </span>
                        <small>{{ $record->created_at->timezone('Asia/Ho_Chi_Minh')->format('H:i d/m/Y') }}</small>
                    </div>
                @endforeach
            </section>
        </div>
    </div>
@endsection
