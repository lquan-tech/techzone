@extends('layouts.admin')
@section('title', $product->exists ? 'Chỉnh sửa sản phẩm' : 'Thêm sản phẩm')
@section('content')
    <div class="admin-head">
        <div><a class="admin-back" href="{{ route('admin.products.index') }}">← Sản phẩm</a><h1>@yield('title')</h1></div>
        @if($product->exists)<a class="btn btn-outline" href="{{ route('admin.products.images',$product) }}">Quản lý ảnh</a>@endif
    </div>
    <form action="{{ $product->exists ? route('admin.products.update',$product) : route('admin.products.store') }}" method="post" class="admin-stack">
        @csrf
        @if($product->exists)
            @method('PUT')
            <input type="hidden" name="version" value="{{ old('version', $version) }}">
        @endif
        <div class="admin-grid-2">
            <section class="admin-card form-grid">
                <label class="form-field full">Tên sản phẩm<input name="name" required value="{{ old('name', $product->name) }}"></label>
                <label class="form-field">SKU<input name="sku" required value="{{ old('sku', $product->sku) }}"></label>
                <label class="form-field">Đường dẫn<input name="slug" placeholder="Tạo từ tên sản phẩm" value="{{ old('slug', $product->slug) }}"></label>
                <label class="form-field">Danh mục
                    <select name="category_id" required>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id',$product->category_id) == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field">Thương hiệu
                    <select name="brand_id">
                        <option value="">Chưa chọn</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(old('brand_id',$product->brand_id) == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="form-field full">Giới thiệu ngắn<textarea name="short_description" rows="2">{{ old('short_description', $product->short_description) }}</textarea></label>
                <label class="form-field full">Mô tả (văn bản)<textarea name="description" rows="5">{{ old('description', $product->plainDescription()) }}</textarea></label>
            </section>
            <section class="admin-card form-grid">
                @foreach(['price'=>'Giá gốc (₫)','sale_price'=>'Giá ưu đãi (₫)','stock'=>'Kho chung','warranty_months'=>'Bảo hành (tháng)'] as $key => $label)
                    <label class="form-field">{{ $label }}
                        <input type="number" name="{{ $key }}" min="0" value="{{ old($key, isset($product->$key) ? (int)$product->$key : '') }}" @required($key !== 'sale_price')>
                    </label>
                @endforeach
                <label><input type="checkbox" name="is_active" value="1" @checked(old('name') ? old('is_active') : $product->is_active)> Hiển thị</label>
                <label><input type="checkbox" name="is_featured" value="1" @checked(old('name') ? old('is_featured') : $product->is_featured)> Nổi bật</label>
                @php
                    $specs = collect($product->specs)->filter(fn ($v) => is_scalar($v))->map(fn ($v, $k) => "$k: $v")->implode("\n");
                @endphp
                <label class="form-field full">Thông số · mỗi dòng một cặp
                    <textarea name="attributes" rows="9" placeholder="RAM: 16GB">{{ old('attributes', $specs) }}</textarea>
                </label>
            </section>
        </div>
        <section class="admin-card">
            <div class="admin-head">
                <div><h2 class="admin-h2">Phiên bản dung lượng</h2><p class="admin-sub">Nếu có phiên bản, giá bán lấy theo từng dòng. Kho chung là giới hạn cho toàn bộ phiên bản.</p></div>
                <button type="button" class="btn btn-outline" data-add-option>+ Phiên bản</button>
            </div>
            <div data-options class="admin-stack">
                @foreach(old('variants', $product->specs['storage_options'] ?? []) as $i => $option)
                    @include('admin.products.variant')
                @endforeach
            </div>
            <p class="admin-sub" data-stock-summary role="status"></p>
            <template id="variant-row">@include('admin.products.variant', ['i'=>'INDEX','option'=>[]])</template>
        </section>
        <div><button class="btn btn-primary">Lưu sản phẩm</button></div>
    </form>
    @if($product->exists)
        <details class="admin-delete"><summary>Xoá sản phẩm</summary>
            <form method="post" action="{{ route('admin.products.destroy', $product) }}">
                @csrf @method('DELETE')
                <button class="btn btn-outline danger">Xoá vĩnh viễn {{ $product->name }}</button>
            </form>
        </details>
    @endif
@endsection
