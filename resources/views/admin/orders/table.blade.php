<div class="table-responsive">
    <table class="table admin-table">
        <thead><tr><th>Đơn hàng</th><th>Khách hàng</th><th>Tổng cộng</th><th>Trạng thái</th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td><a class="admin-back" href="{{ route('admin.orders.show', $order) }}">{{ $order->code }}</a><br>
                    <small>{{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</small></td>
                <td>{{ $order->customer_name }}<br><small>{{ $order->phone }}</small></td>
                <td><b>{{ number_format($order->total, 0, ',', '.') }}₫</b><br><small>{{ $order->payment_method === 'bank' ? 'VietQR' : 'COD' }}</small></td>
                <td><span class="status-pill">{{ $order->statusLabel() }}</span><br><small>{{ $order->paymentLabel() }}</small></td>
            </tr>
        @empty
            <tr><td colspan="4">Chưa có đơn hàng.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
