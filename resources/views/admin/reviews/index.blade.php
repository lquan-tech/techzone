@extends('layouts.admin')

@section('title', 'Quản lý đánh giá')

@section('content')
    <div class="admin-head">
        <div>
            <h1>Đánh giá sản phẩm</h1>
            <p class="admin-sub">{{ $reviews->total() }} đánh giá · Nhận xét của khách vãng lai cần duyệt trước khi hiển thị.</p>
        </div>

        <form method="GET" action="{{ route('admin.reviews.index') }}" class="admin-tools">
            <select name="rating" aria-label="Số sao">
                <option value="">Tất cả số sao</option>
                @for($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}" @selected((string) request('rating') === (string) $star)>{{ $star }} sao ({{ str_repeat('★', $star) }})</option>
                @endfor
            </select>
            <label><input type="checkbox" name="hidden" value="1" @checked(request()->boolean('hidden'))> Chờ duyệt / đã ẩn</label>
            <button class="btn btn-primary">Lọc</button>
        </form>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="table admin-table">
                <thead>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Khách hàng</th>
                    <th>Đánh giá</th>
                    <th>Nhận xét</th>
                    <th>Ngày gửi</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($reviews as $review)
                    <tr>
                        <td>
                            @if($review->product)
                                <a href="{{ route('product.show', $review->product) }}#danh-gia" target="_blank" rel="noopener">
                                    <strong>{{ $review->product->name }}</strong>
                                </a>
                            @else
                                <span class="admin-muted">Sản phẩm đã xoá</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $review->name }}</strong>
                            @if($review->user)
                                <br><span class="admin-muted">{{ $review->user->email }}</span>
                            @endif
                        </td>
                        <td>
                            <span style="color:#f59e0b;font-weight:700;white-space:nowrap;">
                                {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                            </span>
                            <span class="admin-muted">({{ $review->rating }}/5)</span>
                        </td>
                        <td style="max-width:340px;">
                            {{ $review->comment ?: '—' }}
                        </td>
                        <td class="admin-muted">{{ $review->created_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                        <td>
                            @if($review->is_approved)
                                <span class="status-pill" style="background:#ecfdf5;color:#065f46;">Hiển thị</span>
                            @else
                                <span class="status-pill" style="background:#fef2f2;color:#991b1b;">Chưa hiển thị</span>
                            @endif
                        </td>
                        <td style="white-space:nowrap;text-align:right;">
                            <form method="POST" action="{{ route('admin.reviews.toggle', $review) }}" style="display:inline;">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline" style="padding:6px 10px;font-size:12.5px;">
                                    {{ $review->is_approved ? 'Ẩn' : 'Duyệt' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" style="display:inline;" data-confirm="Bạn có chắc muốn xoá đánh giá này?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="admin-remove" title="Xoá đánh giá">×</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="admin-muted" style="text-align:center;padding:24px;">Chưa có đánh giá nào.</td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        {{ $reviews->links('pagination.shop') }}
    </div>
@endsection
