@php
    $hasChildren = ! empty($item['children']);
@endphp

@if($hasChildren)
    <div class="menu-widget__mobile-panel {{ ($depth ?? 0) === 0 ? 'is-open' : '' }}">
        <button type="button" class="menu-widget__mobile-trigger" data-menu-mobile-trigger aria-expanded="{{ ($depth ?? 0) === 0 ? 'true' : 'false' }}">
            <span class="flex items-center gap-3">
                @if(!empty($item['icon']))
                    <i class="{{ $item['icon'] }}"></i>
                @endif
                <span>{{ $item['label'] }}</span>
            </span>
            <i class="fas fa-chevron-down menu-widget__chevron"></i>
        </button>

        <div class="menu-widget__mobile-children">
            @foreach($item['children'] as $child)
                @include('users.partials.menu.mobile-item', ['item' => $child, 'depth' => ($depth ?? 0) + 1])
            @endforeach
        </div>
    </div>
@else
    <a href="{{ $item['url'] ?? '#' }}" target="{{ $item['target'] ?? '_self' }}"
        class="menu-widget__mobile-leaf">
        <span class="flex items-center gap-3">
            @if(!empty($item['icon']))
                <i class="{{ $item['icon'] }}"></i>
            @endif
            <span>{{ $item['label'] }}</span>
        </span>
        <i class="fas fa-arrow-up-right-from-square"></i>
    </a>
@endif
