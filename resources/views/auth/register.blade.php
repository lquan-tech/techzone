@extends('layouts.app')

@section('title', 'Đăng ký — TECHZONE')

@section('content')
    <div class="container auth-wrap">
        <div class="auth-card">
            <h1>Tạo tài khoản</h1>
            <p class="sub">Đăng ký để thanh toán nhanh hơn và theo dõi đơn hàng.</p>

            <form method="POST" action="{{ route('register') }}">
                @csrf

                <div class="form-field" style="margin-bottom:14px">
                    <label for="name">Họ và tên</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus>
                </div>

                <div class="form-field" style="margin-bottom:14px">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username">
                </div>

                <div class="form-field" style="margin-bottom:14px">
                    <label for="phone">Số điện thoại</label>
                    <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" placeholder="0912345678">
                </div>

                <div class="form-field" style="margin-bottom:14px">
                    <label for="password">Mật khẩu</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password">
                    <span class="hint">Tối thiểu 8 ký tự, gồm chữ và số.</span>
                </div>

                <div class="form-field" style="margin-bottom:14px">
                    <label for="password_confirmation">Nhập lại mật khẩu</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary btn-block btn-lg">Tạo tài khoản</button>
            </form>

            @include('partials.social-login')

            <p class="auth-alt">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p>
        </div>
    </div>
@endsection
