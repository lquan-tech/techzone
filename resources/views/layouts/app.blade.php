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
    <meta property="og:type" content="{{ request()->routeIs('product.show') ? 'product' : 'website' }}">
    <meta property="og:description" content="@yield('meta_description', 'TECHZONE • Chọn thiết bị phù hợp với bạn.')">
    @stack('meta')
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=1" type="image/x-icon">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=1" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v=4">
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v=1">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <div class="header-left">
            <button type="button" class="menu-toggle" data-menu-toggle aria-label="Mở menu">
                <span></span><span></span><span></span>
            </button>
            <a href="{{ route('home') }}" class="logo">TECH<span>ZONE</span></a>
        </div>

        <form class="search-form" method="GET" action="{{ route('search') }}" role="search">
            <input id="search_product" type="search" name="q" maxlength="150" autocomplete="off" value="{{ request('q') }}" placeholder="Tìm máy, hãng, cấu hình…" aria-label="Tìm kiếm sản phẩm">
            <button type="submit">Tìm kiếm</button>
        </form>

        <div class="header-right">
            <div class="header-account">
                @auth
                    <div class="user-menu-wrap" data-user-menu-wrap>
                        <button type="button" class="btn-header-user" data-user-menu-btn aria-expanded="false" aria-label="Menu tài khoản">
                            <span class="user-avatar-badge">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="user-display-name">{{ Str::limit(auth()->user()->name, 16) }}</span>
                            <svg class="chevron-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        <div class="user-dropdown-menu" data-user-dropdown-menu>
                            <div class="user-dropdown-header">
                                <strong>{{ auth()->user()->name }}</strong>
                                <span>{{ auth()->user()->email }}</span>
                            </div>
                            <div class="user-dropdown-divider"></div>
                            <a href="{{ route('account.profile') }}" class="user-dropdown-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                <span>Hồ sơ cá nhân</span>
                            </a>
                            <a href="{{ route('account.orders') }}" class="user-dropdown-item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                                <span>Đơn hàng của tôi</span>
                            </a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="user-dropdown-item" style="color:var(--brand)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
                                    <span>Trang quản trị (Admin)</span>
                                </a>
                            @endif
                            <div class="user-dropdown-divider"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="user-dropdown-item user-dropdown-logout">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <div class="header-auth-buttons">
                        <a href="{{ route('login') }}" class="btn-header-login">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn-header-register">Đăng ký</a>
                    </div>
                    <a href="{{ route('login') }}" class="btn-header-user-mobile" aria-label="Đăng nhập tài khoản" title="Đăng nhập">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                    </a>
                @endauth
            </div>

            <a class="header-cart" href="{{ route('cart.index') }}" title="Xem giỏ hàng">
                <span class="cart-icon-wrap" aria-hidden="true">
                    <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="cart-badge">{{ $cartCount }}</span>
                </span>
                <span class="cart-info">
                    <span class="cart-label">Giỏ hàng</span>
                    <strong>{{ $cartCount }} sản phẩm</strong>
                </span>
            </a>
        </div>
    </div>

    <nav class="cat-nav" data-mobile-nav>
        <div class="container cat-nav-inner">
            <div class="mobile-nav-account">
                @auth
                    <div class="mobile-user-card">
                        <span class="user-avatar-badge">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <div class="mobile-user-details">
                            <strong>{{ auth()->user()->name }}</strong>
                            <span>{{ auth()->user()->email }}</span>
                        </div>
                    </div>
                    <div class="mobile-account-links">
                        <a href="{{ route('account.profile') }}" class="mobile-account-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span>Hồ sơ cá nhân</span>
                        </a>
                        <a href="{{ route('account.orders') }}" class="mobile-account-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                            <span>Đơn hàng của tôi</span>
                        </a>
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="mobile-account-link" style="color:var(--brand)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
                                <span>Trang quản trị (Admin)</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="mobile-account-link mobile-logout-action">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                <span>Đăng xuất</span>
                            </button>
                        </form>
                    </div>
                @else
                    <div class="mobile-guest-auth">
                        <a href="{{ route('login') }}" class="btn-mobile-login">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn-mobile-register">Đăng ký</a>
                    </div>
                @endauth
            </div>

            <div class="mobile-nav-heading">Danh mục sản phẩm</div>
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
            <div class="nav-item nav-shopping"><a href="{{ route('advisor') }}">Chọn laptop</a></div>
            <div class="nav-item"><a href="{{ route('compare') }}">So sánh @if(session('comparison'))({{ count(session('comparison')) }})@endif</a></div>
            <div class="nav-item"><a href="{{ route('warranty') }}">Bảo hành</a></div>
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
            <p class="footer-text">Laptop, MacBook, điện thoại và thiết bị công nghệ. Giao hàng toàn quốc.</p>
            <ul class="footer-links">
                @if($contact = config('services.shop.phone'))
                    <li>Hỗ trợ: <a href="tel:{{ preg_replace('/[^\d+]/', '', $contact) }}">{{ $contact }}</a></li>
                @endif
                @if($email = config('services.shop.email'))
                    <li><a href="mailto:{{ $email }}">{{ $email }}</a></li>
                @endif
                <li><a href="{{ route('advisor') }}">Tư vấn theo ngân sách</a></li>
                <li><a href="{{ route('warranty') }}">Tra cứu bảo hành theo serial / IMEI</a></li>
                <li><a href="{{ route('policies') }}">Giao hàng, thanh toán và đổi trả</a></li>
            </ul>
        </div>
        <div>
            <h2>Danh mục</h2>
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

<script src="{{ asset('js/site.js') }}?v=4" defer></script>
<script src="{{ asset('js/store.js') }}?v=1" defer></script>
<script src="{{ asset('js/assistant.js') }}?v=2" defer></script>
</body>
</html>
