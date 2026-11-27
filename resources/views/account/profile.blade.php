@extends('layouts.app')

@section('title', 'Hồ sơ tài khoản — TECHZONE')

@section('content')
    <div class="container page">
        <nav class="breadcrumb">
            <a href="{{ route('home') }}">Trang chủ</a>
            <span>/</span>
            <span>Tài khoản</span>
            <span>/</span>
            <span>Hồ sơ cá nhân</span>
        </nav>

        <div class="account-layout">
            <aside class="account-sidebar">
                <div class="account-profile-card">
                    <div class="account-avatar" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) ?: 'U' }}
                    </div>
                    <h2 class="account-name">{{ $user->name }}</h2>
                    <span class="account-email">{{ $user->email }}</span>
                    <span class="account-role-badge {{ $user->isAdmin() ? 'role-admin' : '' }}">
                        {{ $user->isAdmin() ? 'Quản trị viên' : 'Khách hàng' }}
                    </span>
                </div>

                <div class="account-stats-grid">
                    <div class="account-stat-box">
                        <strong>{{ $stats['total_orders'] }}</strong>
                        <span>Đơn hàng</span>
                    </div>
                    <div class="account-stat-box">
                        <strong>{{ $stats['total_reviews'] }}</strong>
                        <span>Đánh giá</span>
                    </div>
                </div>

                <nav class="account-nav-menu">
                    <a href="{{ route('account.profile') }}" class="account-nav-link active">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>Hồ sơ cá nhân</span>
                    </a>
                    <a href="{{ route('account.orders') }}" class="account-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
                        <span>Đơn hàng của tôi</span>
                        @if($stats['total_orders'] > 0)
                            <span class="badge-count">{{ $stats['total_orders'] }}</span>
                        @endif
                    </a>
                    @if($user->isAdmin())
                        <a href="{{ route('admin.products.index') }}" class="account-nav-link" style="color:var(--brand)">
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
                            <h2>Thông tin cá nhân</h2>
                            <p class="cart-sub">Quản lý và cập nhật thông tin liên hệ của bạn.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('account.profile.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="form-field">
                                <label for="profile_name">Họ và tên <span style="color:var(--red)">*</span></label>
                                <input type="text" id="profile_name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
                            </div>

                            <div class="form-field">
                                <label for="profile_email">Địa chỉ Email</label>
                                <input type="email" id="profile_email" value="{{ $user->email }}" disabled style="background:#f1f5f9;cursor:not-allowed">
                                <span class="hint">Email định danh tài khoản, không thể thay đổi.</span>
                            </div>

                            <div class="form-field">
                                <label for="profile_phone">Số điện thoại</label>
                                <input type="text" id="profile_phone" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="Ví dụ: 0912 345 678" maxlength="20">
                            </div>

                            <div class="form-field">
                                <label>Ngày tham gia</label>
                                <input type="text" value="{{ $stats['member_since'] }}" disabled style="background:#f1f5f9;cursor:not-allowed">
                            </div>
                        </div>

                        <div style="margin-top:20px;text-align:right">
                            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                        </div>
                    </form>
                </section>

                <section class="account-card" style="margin-top:24px">
                    <div class="account-card-header">
                        <div>
                            <h2>Đổi mật khẩu</h2>
                            <p class="cart-sub">Cập nhật mật khẩu để bảo vệ an toàn cho tài khoản.</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('account.password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="form-field full">
                                <label for="current_password">Mật khẩu hiện tại <span style="color:var(--red)">*</span></label>
                                <input type="password" id="current_password" name="current_password" required autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại">
                            </div>

                            <div class="form-field">
                                <label for="password">Mật khẩu mới <span style="color:var(--red)">*</span></label>
                                <input type="password" id="password" name="password" required autocomplete="new-password" placeholder="Tối thiểu 6 ký tự">
                            </div>

                            <div class="form-field">
                                <label for="password_confirmation">Xác nhận mật khẩu mới <span style="color:var(--red)">*</span></label>
                                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password" placeholder="Nhập lại mật khẩu mới">
                            </div>
                        </div>

                        <div style="margin-top:20px;text-align:right">
                            <button type="submit" class="btn btn-outline" style="border-color:var(--brand);color:var(--brand)">Cập nhật mật khẩu</button>
                        </div>
                    </form>
                </section>

                @if($recentOrders->isNotEmpty())
                    <section class="account-card" style="margin-top:24px">
                        <div class="account-card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                            <div>
                                <h2>Đơn hàng gần đây</h2>
                                <p class="cart-sub">5 đơn hàng mới nhất bạn đã đặt tại TECHZONE.</p>
                            </div>
                            <a href="{{ route('account.orders') }}" class="link-button" style="font-weight:600">Xem tất cả →</a>
                        </div>

                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                <tr>
                                    <th>Mã đơn</th>
                                    <th>Ngày đặt</th>
                                    <th>Số lượng</th>
                                    <th>Tổng tiền</th>
                                    <th>Trạng thái</th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($recentOrders as $order)
                                    <tr>
                                        <td><strong>{{ $order->code }}</strong></td>
                                        <td>{{ $order->created_at->format('d/m/Y') }}</td>
                                        <td>{{ $order->items->sum('quantity') }} sản phẩm</td>
                                        <td><strong>{{ number_format((float) $order->total, 0, ',', '.') }}₫</strong></td>
                                        <td><span class="status-pill">{{ $order->statusLabel() }}</span></td>
                                        <td><a href="{{ route('checkout.success', $order->code) }}" class="link-button">Chi tiết</a></td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
