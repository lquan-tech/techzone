@php
    $chosen = array_key_exists($product->id, session('comparison', []));
@endphp
<form class="compare-action" method="POST" action="{{ route('compare.add', $product) }}">
    @csrf
    @if($capacity)
        <input type="hidden" name="variant" value="{{ $capacity }}" @if($detail) data-compare-variant @endif>
    @endif
    <button type="submit" class="link-button" aria-label="So sánh {{ $product->name }}">{{ $chosen ? '✓ Đã chọn so sánh' : '+ So sánh' }}</button>
</form>
