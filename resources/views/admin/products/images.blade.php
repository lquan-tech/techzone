@extends('layouts.admin')

@section('title', 'Ảnh — '.$product->name)

@section('content')
    <div class="admin-head">
        <div>
            <a class="admin-back" href="{{ route('admin.products.index') }}">← Danh sách sản phẩm</a>
            <h1>{{ $product->name }}</h1>
            <p class="admin-sub">{{ $product->brand?->name }} · {{ $product->category?->name }} · slug: <code>{{ $product->slug }}</code></p>
        </div>
        <a class="btn btn-outline" href="{{ route('product.show', $product) }}" target="_blank" rel="noopener">Xem trên shop ↗</a>
    </div>

    <div class="admin-grid-2">
        <div class="admin-card">
            <h2 class="admin-h2">Ảnh hiện tại ({{ $product->images->count() }})</h2>

            @if($product->images->isEmpty())
                <p class="admin-muted">Chưa có ảnh. Tải ảnh thật ở khung bên cạnh.</p>
            @else
                <div class="admin-image-grid">
                    @foreach($product->images as $image)
                        <figure class="admin-image">
                            <img src="{{ asset($image->path) }}" alt="">
                            <figcaption>
                                <span>{{ $loop->iteration }}</span>
                                @if($product->thumbnail === $image->path)
                                    <span class="admin-pill">Ảnh đại diện</span>
                                @endif
                                <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="admin-remove" aria-label="Xoá ảnh">×</button>
                                </form>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="admin-card">
            <h2 class="admin-h2">Tải ảnh thật lên</h2>

            <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data">
                @csrf
                <div class="admin-drop">
                    <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/avif" multiple required>
                    <p class="admin-muted">Chọn tối đa 10 ảnh (JPG/PNG/WebP/AVIF, ≤ 4MB mỗi ảnh).</p>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Tải lên</button>
            </form>

            <div class="admin-note">
                <strong>Lưu ý nguồn ảnh</strong>
                <ul>
                    <li>Dùng ảnh do bạn tự chụp, hoặc ảnh được <b>nhà phân phối / hãng</b> cấp phép cho đại lý.</li>
                    <li>Không lấy ảnh từ website shop khác khi chưa có quyền — có rủi ro bản quyền.</li>
                    <li>Ảnh được tự chuẩn hoá về WebP, tối đa 1400px, tự tạo ảnh đại diện nếu chưa có.</li>
                    <li>Tên file gợi ý khi nhập hàng loạt: <code>{{ $product->slug }}-1.jpg</code>, <code>{{ $product->slug }}-2.jpg</code>.</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
