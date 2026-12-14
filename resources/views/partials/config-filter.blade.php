@php
    $currentDevice = $deviceType ?? 'laptop';
    if (isset($brands) && $brands->isNotEmpty()) {
        $filterDefinitions = array_values(array_filter($filterDefinitions, fn ($g) => $g['key'] !== 'brand'));
        array_unshift($filterDefinitions, ['key' => 'brand', 'label' => 'Thương hiệu', 'options' => $brands->map(fn ($b) => ['value' => $b->slug, 'label' => $b->name])]);
    }
@endphp

<div class="config-filter-wrapper is-collapsed" data-config-filter>
    {{-- Header thanh tiêu đề chính: Tiêu đề + Badge + Nút Thu gọn / Mở rộng --}}
    <div class="cfg-main-header" data-cfg-main-toggle>
        <div class="cfg-main-title-wrap">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" class="cfg-main-icon" aria-hidden="true">
                <line x1="4" y1="21" x2="4" y2="14"></line>
                <line x1="4" y1="10" x2="4" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="12"></line>
                <line x1="12" y1="8" x2="12" y2="3"></line>
                <line x1="20" y1="21" x2="20" y2="16"></line>
                <line x1="20" y1="12" x2="20" y2="3"></line>
                <line x1="1" y1="14" x2="7" y2="14"></line>
                <line x1="9" y1="8" x2="15" y2="8"></line>
                <line x1="17" y1="16" x2="23" y2="16"></line>
            </svg>
            <span class="cfg-main-title">Bộ lọc sản phẩm</span>
            @if(!empty($activeFilterChips))
                <span class="cfg-main-badge" title="Đang lọc {{ count($activeFilterChips) }} tiêu chí">{{ count($activeFilterChips) }}</span>
            @endif
        </div>

        <button type="button" class="cfg-toggle-collapse-btn" aria-label="Thu gọn hoặc mở rộng bộ lọc" aria-expanded="false" aria-controls="filter-panel">
            <span class="cfg-toggle-collapse-text">Mở rộng</span>
            <svg class="cfg-main-chevron" viewBox="0 0 20 20" fill="currentColor" width="16" height="16" aria-hidden="true">
                <path fill-rule="evenodd" d="M14.77 12.79a.75.75 0 01-1.06-.02L10 8.832 6.29 12.77a.75.75 0 11-1.08-1.04l4.25-4.5a.75.75 0 011.08 0l4.25 4.5a.75.75 0 01-.02 1.06z" clip-rule="evenodd" />
            </svg>
        </button>
    </div>

    {{-- Phần tags đang lọc luôn hiển thị bên dưới header nếu có --}}
    @if(!empty($activeFilterChips))
        <div class="cfg-active-bar-always">
            <div class="cfg-chips-row">
                @foreach($activeFilterChips as $chip)
                    <a href="{{ $chip['url'] }}" class="cfg-active-chip" title="Bỏ chọn {{ $chip['label'] }}">
                        <span>{{ $chip['label'] }}</span>
                        <span class="cfg-chip-x" aria-hidden="true">&times;</span>
                    </a>
                @endforeach
                <a href="{{ isset($category) ? route('category.show', $category) : route('search', ['q' => request('q')]) }}" class="cfg-btn-clear-all">
                    Xoá bộ lọc
                </a>
            </div>
        </div>
    @endif

    {{-- Phần thân có thể thu gọn / mở rộng --}}
    <div class="cfg-collapsible-body" id="filter-panel" data-cfg-body>
        <div class="quick-prices">
            @foreach(['0-10000000' => 'Đến 10 triệu', '10000000-20000000' => '10 – 20 triệu', '20000000-30000000' => '20 – 30 triệu', '30000000-' => 'Từ 30 triệu'] as $range => $label)
                <a class="cfg-pill-btn {{ request('price') === $range ? 'is-selected' : '' }}" href="{{ url()->current().'?'.http_build_query(array_merge(request()->except(['page','price_min','price_max']), ['price' => $range])) }}">{{ $label }}</a>
            @endforeach
        </div>
        {{-- Thanh điều khiển: Hướng dẫn & Khoảng giá trượt --}}
        <div class="cfg-top-bar">
            <div class="cfg-active-tags-zone">
                @if(empty($activeFilterChips))
                    <div class="cfg-chips-placeholder">
                        <span class="cfg-hint-text">Chọn thông số bên dưới để lọc nhanh sản phẩm phù hợp</span>
                    </div>
                @endif
            </div>

        {{-- Thanh trượt giá kép chuẩn theo thiết kế --}}
        <div class="cfg-price-slider-zone" data-price-slider>
            <div class="cfg-price-inputs-row">
                <div class="cfg-price-input-box">
                    <label for="cfgPriceMin">Giá từ (₫)</label>
                    <input type="text" inputmode="numeric" form="cfgFilterNativeForm" id="cfgPriceMin" class="cfg-price-display" data-price-min-display value="{{ number_format($minVal, 0, ',', '.') }}">
                </div>
                <div class="cfg-price-input-box">
                    <label for="cfgPriceMax">Đến (₫)</label>
                    <input type="text" inputmode="numeric" form="cfgFilterNativeForm" id="cfgPriceMax" class="cfg-price-display" data-price-max-display placeholder="Không giới hạn" value="{{ $maxVal ? number_format($maxVal, 0, ',', '.') : '' }}">
                </div>
            </div>
            <div class="cfg-range-slider-wrap">
                <div class="cfg-slider-track">
                    <div class="cfg-slider-highlight" data-slider-highlight></div>
                </div>
                <input type="range" aria-label="Điều chỉnh giá tối thiểu" class="cfg-range-input cfg-range-min" data-range-min
                       min="0" max="{{ $rangeEnd }}" step="{{ $step }}" value="{{ $minVal }}">
                <input type="range" aria-label="Điều chỉnh giá tối đa" class="cfg-range-input cfg-range-max" data-range-max
                       min="0" max="{{ $rangeEnd }}" step="{{ $step }}" value="{{ $maxVal ?: $rangeEnd }}">
            </div>
            <button type="submit" form="cfgFilterNativeForm" class="btn btn-outline">Áp dụng giá</button>
        </div>
    </div>

    {{-- Lưới các hộp tiêu chí cấu hình --}}
    @if(!empty($filterDefinitions) || $currentDevice === 'all')
        <div class="cfg-groups-grid">
            {{-- Thẻ chọn loại thiết bị (Laptop, Máy PC, Điện thoại) đưa vào trong bảng bộ lọc --}}
            @if(!in_array($currentDevice, ['phu-kien', 'tablet']))
            <div class="cfg-group-card has-active" data-cfg-group="device">
                <button type="button" class="cfg-group-header" aria-expanded="true">
                    <span class="cfg-group-title">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="2" y="3" width="20" height="14" rx="2"/>
                            <line x1="8" y1="21" x2="16" y2="21"/>
                            <line x1="12" y1="17" x2="12" y2="21"/>
                        </svg>
                        Bộ lọc theo thiết bị:
                    </span>
                    <svg class="cfg-group-chevron" viewBox="0 0 20 20" fill="currentColor" width="14" height="14">
                        <path fill-rule="evenodd" d="M14.77 12.79a.75.75 0 01-1.06-.02L10 8.832 6.29 12.77a.75.75 0 11-1.08-1.04l4.25-4.5a.75.75 0 011.08 0l4.25 4.5a.75.75 0 01-.02 1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
                <div class="cfg-pills-wrap">
                    @php
                        $laptopUrl = request('q') ? route('search', array_merge(request()->except(['page']), ['device_type' => 'laptop'])) : route('category.show', 'laptop');
                        $macbookUrl = request('q') ? route('search', array_merge(request()->except(['page']), ['device_type' => 'macbook'])) : route('category.show', 'macbook');
                        $pcUrl = request('q') ? route('search', array_merge(request()->except(['page']), ['device_type' => 'pc'])) : route('category.show', 'pc-man-hinh');
                        $phoneUrl = request('q') ? route('search', array_merge(request()->except(['page']), ['device_type' => 'phone'])) : route('category.show', 'dien-thoai');
                    @endphp
                    <a href="{{ $laptopUrl }}" 
                       class="cfg-pill-btn {{ $currentDevice === 'laptop' ? 'is-selected' : '' }}"
                       aria-current="{{ $currentDevice === 'laptop' ? 'page' : 'false' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:4px;"><rect x="4" y="4" width="16" height="12" rx="1"/><path d="M2 18h20"/><path d="M10 18v2"/><path d="M14 18v2"/></svg>
                        Laptop
                    </a>
                    <a href="{{ $macbookUrl }}" 
                       class="cfg-pill-btn {{ $currentDevice === 'macbook' ? 'is-selected' : '' }}"
                       aria-current="{{ $currentDevice === 'macbook' ? 'page' : 'false' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:4px;"><rect x="3" y="4" width="18" height="12" rx="1"/><path d="M2 18h20"/><circle cx="12" cy="10" r="1.5" fill="currentColor"/></svg>
                        MacBook
                    </a>
                    <a href="{{ $pcUrl }}" 
                       class="cfg-pill-btn {{ $currentDevice === 'pc' ? 'is-selected' : '' }}"
                       aria-current="{{ $currentDevice === 'pc' ? 'page' : 'false' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:4px;"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        Máy PC
                    </a>
                    <a href="{{ $phoneUrl }}" 
                       class="cfg-pill-btn {{ $currentDevice === 'phone' ? 'is-selected' : '' }}"
                       aria-current="{{ $currentDevice === 'phone' ? 'page' : 'false' }}">
                        <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" style="vertical-align:-2px;margin-right:4px;"><rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                        Điện thoại
                    </a>
                </div>
            </div>
            @endif
            @foreach($filterDefinitions as $group)
                @php
                    $groupSelected = (array) request($group['key'], []);
                    $hasActiveInGroup = !empty($groupSelected);
                @endphp
                <div class="cfg-group-card {{ $hasActiveInGroup ? 'has-active' : '' }}" data-cfg-group="{{ $group['key'] }}">
                    <button type="button" class="cfg-group-header" aria-expanded="true">
                        <span class="cfg-group-title">{{ $group['label'] }}</span>
                        <svg class="cfg-group-chevron" viewBox="0 0 20 20" fill="currentColor" width="14" height="14">
                            <path fill-rule="evenodd" d="M14.77 12.79a.75.75 0 01-1.06-.02L10 8.832 6.29 12.77a.75.75 0 11-1.08-1.04l4.25-4.5a.75.75 0 011.08 0l4.25 4.5a.75.75 0 01-.02 1.06z" clip-rule="evenodd" />
                        </svg>
                    </button>
                    <div class="cfg-pills-wrap">
                        @foreach($group['options'] as $opt)
                            @php
                                $isActive = in_array($opt['value'], $groupSelected, true);
                            @endphp
                            <button type="button" 
                                    class="cfg-pill-btn {{ $isActive ? 'is-selected' : '' }}" 
                                    data-filter-key="{{ $group['key'] }}" 
                                    data-filter-value="{{ $opt['value'] }}"
                                    aria-pressed="{{ $isActive ? 'true' : 'false' }}">
                                {{ $opt['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    </div>

    {{-- Form ẩn để đồng bộ tất cả query parameters và submit mượt mà --}}
    <form id="cfgFilterNativeForm" method="GET" action="{{ url()->current() }}" style="display:none;">
        @if(request('q'))
            <input type="hidden" name="q" value="{{ request('q') }}">
        @endif
        @if(request('device_type'))
            <input type="hidden" name="device_type" value="{{ request('device_type') }}">
        @endif
        @if(request('sort'))
            <input type="hidden" name="sort" value="{{ request('sort') }}">
        @endif
        <input type="hidden" name="price_min" id="cfgHiddenPriceMin" value="{{ $minVal ?: '' }}">
        <input type="hidden" name="price_max" id="cfgHiddenPriceMax" value="{{ $maxVal ?: '' }}">

        @foreach(request()->only(['brand','storage','demand','model','cpu_brand','cpu_series','ram_type','ram_size','vga','phone_chip','battery','screen_size']) as $key => $values)
            @foreach((array) $values as $val)
                <input type="hidden" name="{{ $key }}[]" value="{{ $val }}" data-filter-field="{{ $key }}">
            @endforeach
        @endforeach
    </form>
</div>
