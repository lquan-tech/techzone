<div class="option-row">
    @foreach(['storage'=>'Dung lượng','price'=>'Giá gốc','sale_price'=>'Giá ưu đãi','stock'=>'Tồn kho'] as $key => $label)
        <label class="form-field">{{ $label }}
            <input type="{{ $key === 'storage' ? 'text' : 'number' }}" name="variants[{{ $i }}][{{ $key }}]"
                placeholder="{{ $key === 'storage' ? '256GB' : '' }}" value="{{ $option[$key] ?? '' }}" @required($key !== 'sale_price')>
        </label>
    @endforeach
    <button type="button" class="btn btn-outline danger" data-remove-option>Bỏ</button>
</div>
