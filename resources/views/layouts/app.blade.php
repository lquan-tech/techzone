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

        <a class="header-cart" href="{{ route('cart.index') }}" title="Xem giỏ hàng">
            <span class="cart-icon-wrap" aria-hidden="true">
                <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
            </span>
            <span class="cart-info">
                <span class="cart-label">Giỏ hàng</span>
                <strong>{{ $cartCount }} sản phẩm</strong>
            </span>
        </a>

        <div class="header-account">
            @auth
                <div class="header-user">
                    <span class="small">Xin chào, <strong>{{ auth()->user()->name }}</strong></span>
                    <div style="display:flex;gap:6px;align-items:center;font-size:12px;margin-top:2px">
                        <a href="{{ route('account.orders') }}" style="color:var(--brand);font-weight:600">Đơn hàng</a>
                        <span style="color:#cbd5e1">·</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="link-button">Đăng xuất</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="header-auth-buttons">
                    <a href="{{ route('login') }}" class="btn-header-login">Đăng nhập</a>
                    <a href="{{ route('register') }}" class="btn-header-register">Đăng ký</a>
                </div>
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
        </div>
        <div>
            <h4>Danh mục</h4>
            <ul class="footer-links">
                @foreach($navCategories->take(5) as $category)
                    <li><a href="{{ route('category.show', $category) }}">{{ $category->name }}</a></li>
                @endforeach
            </ul>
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
