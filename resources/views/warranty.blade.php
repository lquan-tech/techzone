@extends('layouts.app')
@section('title','Tra cứu bảo hành — TECHZONE')
@section('content')
<div class="container page tools-page narrow-tool">
    <nav class="breadcrumb"><a href="{{ route('home') }}">Trang chủ</a> / Bảo hành</nav>
    <section class="tool-panel">
        <span class="tool-kicker">HỖ TRỢ SAU MUA</span>
        <h1>Tra cứu bảo hành</h1>
        <p>Dùng số serial hoặc IMEI trên tem máy, hộp sản phẩm hoặc trong mục thông tin thiết bị.</p>
        <form method="POST" class="tool-form" action="{{ route('warranty.lookup') }}">
            @csrf
            <label class="form-field">Serial / IMEI<input name="serial" autocomplete="off" placeholder="Nhập 5–64 ký tự" minlength="5" maxlength="64" required></label>
            <button class="btn btn-primary">Tra cứu</button>
        </form>
    </section>
    @if($checked)
        <section role="status" class="panel">
            @if($warranty)
                <h2>{{ $warranty->item->product_name }}</h2>
                <p>{{ $warranty->ends_on->toDateString() >= now('Asia/Ho_Chi_Minh')->toDateString() ? 'Còn bảo hành' : 'Đã hết bảo hành' }} · {{ $warranty->starts_on->format('d/m/Y') }} – {{ $warranty->ends_on->format('d/m/Y') }}</p>
            @else
                <h2>Chưa tìm thấy thông tin bảo hành</h2>
                <p>Kiểm tra lại số máy. Bảo hành hiển thị sau khi cửa hàng xác nhận giao hàng và đăng ký thiết bị.</p>
            @endif
        </section>
    @endif
</div>
@endsection
