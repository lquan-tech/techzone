@extends('layouts.admin')
@section('title', 'Danh mục, thương hiệu & mã giảm giá')
@section('content')
    <div class="admin-head"><h1>Danh mục, thương hiệu & mã giảm giá</h1></div>
    <div class="admin-stack">
        @foreach(['coupons'=>'Mã giảm giá', 'categories'=>'Danh mục', 'brands'=>'Thương hiệu'] as $type => $heading)
            <section class="admin-card">
                <h2 class="admin-h2">{{ $heading }}</h2>
                @foreach(collect([null])->concat($$type) as $entry)
                    <details class="catalog-entry">
                        <summary>
                            {{ $entry?->name ?? $entry?->code ?? '+ Thêm mới' }}
                            @if($entry && !$entry->is_active) · Đã tắt @endif
                            @if($type === 'coupons' && $entry) · {{ $entry->used_count }} lượt dùng @endif
                        </summary>
                        <form method="post" action="{{ route('admin.catalog.save', [$type, $entry?->id]) }}" class="form-grid">
                            @csrf
                            @if($type === 'coupons')
                                <label class="form-field">Mã<input name="code" value="{{ $entry?->code }}" required @readonly($entry)></label>
                                <label class="form-field">Loại giảm
                                    <select name="type"><option value="fixed">Số tiền (₫)</option><option value="percent" @selected($entry?->type === 'percent')>Phần trăm</option></select>
                                </label>
                                @foreach(['value'=>'Giá trị giảm','min_order'=>'Đơn tối thiểu','max_discount'=>'Giảm tối đa','usage_limit'=>'Số lượt'] as $field => $label)
                                    <label class="form-field">{{ $label }}<input type="number" name="{{ $field }}" value="{{ isset($entry->$field) ? (int) $entry->$field : ($field === 'min_order' ? 0 : '') }}"></label>
                                @endforeach
                                @foreach(['starts_at'=>'Bắt đầu','ends_at'=>'Hết hạn'] as $field => $label)
                                    <label class="form-field">{{ $label }} (giờ Việt Nam)<input type="datetime-local" name="{{ $field }}" value="{{ $entry?->$field?->timezone('Asia/Ho_Chi_Minh')->format('Y-m-d\TH:i') }}"></label>
                                @endforeach
                            @else
                                <label class="form-field">Tên<input name="name" value="{{ $entry?->name }}" required></label>
                                @if($type === 'categories')
                                    <label class="form-field">Danh mục cha
                                        <select name="parent_id"><option value="">Cấp cao nhất</option>
                                            @foreach($categories->whereNull('parent_id') as $root)
                                                @if($entry?->id !== $root->id)
                                                    <option value="{{ $root->id }}" @selected($entry?->parent_id === $root->id)>{{ $root->name }}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </label>
                                @endif
                            @endif
                            <label><input type="checkbox" value="1" name="is_active" @checked($entry?->is_active ?? true)> Hoạt động</label>
                            <div><button class="btn btn-primary">Lưu</button></div>
                        </form>
                        @if($entry)
                            <form method="post" action="{{ route('admin.catalog.destroy',[$type,$entry->id]) }}">
                                @csrf @method('DELETE')
                                <button class="btn btn-outline danger">Xoá {{ $entry->name ?? $entry->code }}</button>
                            </form>
                        @endif
                    </details>
                @endforeach
            </section>
        @endforeach
    </div>
@endsection
