<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Quản trị') — TECHZONE</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=1" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=1" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=4">
    <script src="{{ asset('js/admin.js') }}?v=1" defer></script>
</head>
<body class="admin-body">
<header class="admin-bar">
    <div class="container admin-bar-inner">
        <a class="admin-logo" href="{{ route('admin.dashboard') }}">TECH<span>ZONE</span> <span>Admin</span></a>

        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])>Tổng quan</a>
            <a href="{{ route('admin.orders.index') }}" @class(['active' => request()->routeIs('admin.orders.*')])>Đơn hàng</a>
            <a href="{{ route('admin.products.index') }}" class="@if(request()->routeIs('admin.products.*')) active @endif">Sản phẩm</a>
            <a href="{{ route('admin.catalog.index') }}" @class(['active' => request()->routeIs('admin.catalog.*')])>Danh mục & hãng</a>
            <a href="{{ route('admin.reviews.index') }}" class="@if(request()->routeIs('admin.reviews.*')) active @endif">Đánh giá</a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener">Xem shop ↗</a>
        </nav>

        <div class="admin-user">
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="link-button">Đăng xuất</button>
            </form>
        </div>
    </div>
</header>

<main class="container admin-main">
    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
</body>
</html>
