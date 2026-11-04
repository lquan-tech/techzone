@extends('layouts.app')

@section('title', 'Đăng nhập — TECHZONE')

@section('content')
    <div class="container auth-wrap">
        <div class="auth-card">
            <h1>Đăng nhập</h1>
            <p class="sub">Theo dõi đơn hàng và lưu thông tin giao hàng của bạn.</p>

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="form-field" style="margin-bottom:14px">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                </div>

                <div class="form-field" style="margin-bottom:14px">
                    <label for="password">Mật khẩu</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>

                <label style="display:flex;gap:8px;align-items:center;font-size:13px;color:#475569">
                    <input type="checkbox" name="remember" value="1" style="accent-color:var(--brand)">
                    Ghi nhớ đăng nhập
                </label>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Đăng nhập</button>
            </form>

            @include('partials.social-login')

            <p class="auth-alt">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký ngay</a></p>

            <div class="auth-demo">
                <strong>Tài khoản demo:</strong><br>
                Khách: khach@techzone.test / Khach@12345<br>
                Quản trị: admin@techzone.test / Admin@12345
            </div>
        </div>
    </div>
@endsection
