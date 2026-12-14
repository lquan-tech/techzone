@extends('layouts.admin')
@section('title', 'Đối soát chuyển khoản')
@section('content')
    <div class="admin-head">
        <div><h1>Đối soát chuyển khoản</h1>
            <p class="admin-sub">Nhập mã đơn để ghi nhận thanh toán đủ tiền cho đơn chuyển khoản còn hạn. Để trống mã nếu chỉ lưu kết quả xử lý.</p>
        </div>
        <a class="btn btn-outline" href="{{ route('admin.orders.transfers', ['all' => request()->boolean('all') ? 0 : 1]) }}">
            {{ request()->boolean('all') ? 'Chỉ xem giao dịch cần kiểm tra' : 'Xem tất cả giao dịch' }}
        </a>
    </div>
    <section class="admin-card">
        @forelse($transfers as $transfer)
            <div class="metric-row">
                <div>
                    <b>{{ $transfer->reference }} · {{ number_format($transfer->amount,0,',','.') }}₫</b>
                    @if($transfer->order_id)
                        <a class="admin-back" href="{{ route('admin.orders.show', $transfer->order_id) }}">{{ $transfer->order_code }} →</a>
                    @else
                        {{ $transfer->order_code }}
                    @endif
                    <p>{{ $transfer->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }} · {{ \App\Models\BankTransfer::RESULTS[$transfer->outcome] }}</p>
                    @if($transfer->resolution)
                        <p>{{ $transfer->resolution }}</p>
                    @elseif($transfer->outcome !== 'matched')
                        <form class="admin-tools" action="{{ route('admin.orders.resolve',$transfer) }}" method="POST">
                            @csrf @method('PATCH')
                            <input type="search" name="order_code" aria-label="Mã đơn để ghi nhận đã thu" maxlength="30" placeholder="Mã đơn để ghi nhận đã thu">
                            <input type="search" name="resolution" aria-label="Kết quả đối soát" required maxlength="255" placeholder="Cách xử lý / mã giao dịch">
                            <button class="btn btn-outline">Xác nhận đối soát</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p>Không có giao dịch trong danh sách này.</p>
        @endforelse
        {{ $transfers->links('pagination.shop') }}
    </section>
@endsection
