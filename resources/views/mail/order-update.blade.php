<!doctype html>
<html lang="vi">
<body style="font-family:Arial,sans-serif;line-height:1.6;color:#16253b;background:#f4f7fb;padding:20px">
<div style="max-width:540px;margin:auto;background:white;padding:24px;border-radius:16px">
    <strong style="color:#1252ab">TECHZONE</strong>
    <h1 style="font-size:21px">Đơn hàng {{ $code }}</h1>
    <p>{{ $status }} · {{ $payment }}</p>
    <p>Tổng cộng: <strong>{{ number_format($total,0,',','.') }}₫</strong></p>
    @if($tracking)<p>Mã vận đơn: {{ $tracking }}</p>@endif
    <p><a href="{{ $link }}" style="color:#1252ab">Xem chi tiết và trạng thái mới nhất →</a></p>
    <small>Với đơn khách vãng lai, liên kết cá nhân có hiệu lực 7 ngày. Vui lòng giữ riêng liên kết này.</small>
</div>
</body>
</html>
