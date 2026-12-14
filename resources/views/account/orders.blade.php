@extends('layouts.app')

@section('title', 'Đơn hàng của tôi — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <a href="{{ route('account.profile') }}">Tài khoản</a>
            <span>/</span>
            <span>Đơn hàng của tôi</span>
        </nav>

        <div class="account-layout order-history">
            <aside class="account-sidebar">
                <div class="account-profile-card">
                    <div class="account-avatar" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr(trim(auth()->user()->name), 0, 1)) ?: 'U' }}
                    </div>
                    <h2 class="account-name">{{ auth()->user()->name }}</h2>
                    <span class="account-email">{{ auth()->user()->email }}</span>
                    <span class="account-role-badge {{ auth()->user()->isAdmin() ? 'role-admin' : '' }}">
                        {{ auth()->user()->isAdmin() ? 'Quản trị viên' : 'Khách hàng' }}
                    </span>
                </div>

                <nav class="account-nav-menu">
                    <a href="{{ route('account.profile') }}" class="account-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>Hồ sơ cá nhân</span>
                    </a>
                    <a href="{{ route('account.orders') }}" class="account-nav-link active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                        <span>Đơn hàng của tôi</span>
                        @if($orders->total() > 0)
                            <span class="badge-count">{{ $orders->total() }}</span>
                        @endif
                    </a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="account-nav-link" style="color:var(--brand)">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
                            <span>Trang quản trị (Admin)</span>
                        </a>
                    @endif
                    <div class="account-nav-divider"></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="account-nav-link account-nav-logout">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                            <span>Đăng xuất</span>
                        </button>
                    </form>
                </nav>
            </aside>

            <div class="account-main">
                <section class="account-card">
                    <div class="account-card-header">
                        <div>
                            <h1>Đơn hàng của tôi</h1>
                            <p class="cart-sub">Theo dõi tình trạng các đơn hàng đã đặt tại TECHZONE.</p>
                        </div>
                    </div>

                    @if($orders->isEmpty())
                        <div class="empty" style="border:0;padding:40px 0">
                            <h2>Bạn chưa có đơn hàng nào</h2>
                            <p class="cart-sub">Khám phá các sản phẩm công nghệ hot tại cửa hàng và đặt mua ngay hôm nay.</p>
                            <a href="{{ route('home') }}" class="btn btn-primary" style="margin-top:12px">Mua sắm ngay</a>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table account-orders">
                                <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Ngày đặt</th>
                                    <th>Sản phẩm</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($orders as $order)
                                    <tr>
                                        <td><strong>{{ $order->code }}</strong></td>
                                        <td>{{ $order->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                                        <td>
                                            @foreach($order->items as $item)
                                                <div>{{ $item->product_name }} × {{ $item->quantity }}</div>
                                            @endforeach
                                        </td>
                                        <td><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></td>
                                        <td><span class="status-pill">{{ $order->statusLabel() }}</span><br><small>{{ $order->paymentLabel() }}</small></td>
                                        <td><a href="{{ route('checkout.success', $order->code) }}" class="link-button" aria-label="Chi tiết đơn {{ $order->code }}">Chi tiết →</a></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{ $orders->links('pagination.shop') }}
                    @endif
                </section>
            </div>
        </div>
    </div>
@endsection
