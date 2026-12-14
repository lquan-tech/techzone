@extends('layouts.app')
@section('title', 'Chính sách bán hàng — TECHZONE')
@section('content')
<div class="container page tools-page narrow-tool">
    <nav class="breadcrumb"><a href="{{ route('home') }}">Trang chủ</a> / Chính sách</nav>
    <section class="panel">
        <h1>Chính sách bán hàng</h1>
        <h2>Giao hàng</h2>
        <p>Miễn phí giao hàng khi tạm tính đạt 5.000.000₫ trước giảm giá. Đơn dưới mức này có phí giao hàng 50.000₫.</p>
        <h2>Thanh toán</h2>
        <p>Thanh toán khi nhận hàng hoặc chuyển khoản theo hướng dẫn trên đơn. Đơn chuyển khoản giữ hàng 30 phút. Không chuyển khoản sau thời hạn này.</p>
        <h2>Đổi hàng và bảo hành</h2>
        <p>Đổi trong 7 ngày nếu có lỗi nhà sản xuất. Giữ mã đơn và số serial / IMEI để đối chiếu. Thời hạn bảo hành theo từng sản phẩm và tính từ ngày hoàn thành đơn.</p>
        <a class="btn btn-outline" href="{{ route('warranty') }}">Tra cứu bảo hành</a>
    </section>
</div>
@endsection
