<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TECHZONE — Laptop, MacBook chính hãng')</title>
    <meta name="description" content="@yield('meta_description', 'Hệ thống bán lẻ laptop, MacBook, điện thoại và tablet chính hãng, bảo hành dài, giao hàng toàn quốc.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'TECHZONE')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=1">
</head>
<body>
<div class="topbar">
    <div class="container topbar-inner">
        <span>Miễn phí giao hàng cho đơn từ 5.000.000₫</span>
        <span class="topbar-links">
            <a href="{{ route('account.orders') }}">Đơn hàng của tôi</a>
            <span class="dot">·</span>
            <a href="tel:0898143789">Hotline: 0898 143 789</a>
        </span>
    </div>
</div>

<header class="site-header">
    <div class="container header-inner">
        <button type="button" class="menu-toggle" data-menu-toggle aria-label="Mở menu">
            <span></span><span></span><span></span>
        </button>

        <a href="{{ route('home') }}" class="logo">TECH<span>ZONE</span></a>

        <form class="search-form" method="GET" action="{{ route('search') }}" role="search">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Bạn cần tìm laptop, macbook, điện thoại...?" aria-label="Tìm kiếm sản phẩm">
            <button type="submit">Tìm kiếm</button>
        </form>

        <a class="header-hotline" href="tel:0898143789">
            <span class="small">Hotline CSKH</span>
            <strong>0898 143 789</strong>
        </a>

        <a class="header-cart" href="{{ route('cart.index') }}">
            <span class="small">Giỏ hàng</span>
            <strong>{{ $cartCount }} sản phẩm</strong>
        </a>

        <div class="header-account">
            @auth
                <span class="small">Xin chào</span>
                <strong>{{ auth()->user()->name }}</strong>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="link-button">Đăng xuất</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="small">Đăng nhập</a>
                <a href="{{ route('register') }}"><strong>Đăng ký</strong></a>
            @endauth
        </div>
    </div>

    <nav class="cat-nav" data-mobile-nav>
        <div class="container cat-nav-inner">
            @foreach($navCategories as $category)
                <div class="nav-item {{ $category->children->isNotEmpty() ? 'has-children' : '' }}">
                    <a href="{{ route('category.show', $category) }}">{{ $category->name }}</a>
                    @if($category->children->isNotEmpty())
                        <div class="nav-dropdown">
                            @foreach($category->children as $child)
                                <a href="{{ route('category.show', $child) }}">{{ $child->name }}</a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </nav>
</header>

@if(session('status') || session('error') || $errors->any())
    <div class="container">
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
    </div>
@endif

<main>
    @yield('content')
</main>

@include('partials.assistant')

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="{{ route('home') }}" class="logo logo-light">TECH<span>ZONE</span></a>
            <p class="footer-text">Hệ thống bán lẻ laptop, MacBook, điện thoại và tablet chính hãng. Bảo hành minh bạch, hỗ trợ trả góp 0%.</p>
            <p class="footer-text"><strong>Hotline:</strong> 0898 143 789<br><strong>Email:</strong> cskh@techzone.test</p>
        </div>
        <div>
            <h4>Danh mục</h4>
            <ul class="footer-links">
                @foreach($navCategories->take(5) as $category)
                    <li><a href="{{ route('category.show', $category) }}">{{ $category->name }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <h4>Chính sách</h4>
            <ul class="footer-links">
                <li><a href="#">Bảo hành &amp; đổi trả</a></li>
                <li><a href="#">Vận chuyển</a></li>
                <li><a href="#">Thanh toán</a></li>
                <li><a href="#">Bảo mật thông tin</a></li>
            </ul>
        </div>
        <div>
            <h4>Kết nối</h4>
            <ul class="footer-links">
                <li><a href="#">Facebook</a></li>
                <li><a href="#">YouTube</a></li>
                <li><a href="#">Zalo</a></li>
            </ul>
            <p class="footer-text small">Giấy phép ĐKKD số 0100000000 do Sở KH&amp;ĐT cấp.</p>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">© {{ date('Y') }} TECHZONE. Bảo lưu mọi quyền.</div>
    </div>
</footer>

<script src="{{ asset('js/site.js') }}?v=1" defer></script>
<script src="{{ asset('js/assistant.js') }}?v=1" defer></script>
</body>
</html>
