@php
    $isNested = ($level ?? 0) > 0;
@endphp

<div class="menu-widget__dropdown {{ $isNested ? 'menu-widget__dropdown--nested' : '' }}">
    <ul class="menu-widget__dropdown-list">
        @foreach($items as $child)
            <li class="menu-widget__submenu-item {{ !empty($child['children']) ? 'has-children' : '' }}">
                <a href="{{ $child['url'] ?? '#' }}" target="{{ $child['target'] ?? '_self' }}" class="menu-widget__submenu-link">
                    <span>
                        @if(!empty($child['icon']))
                            <i class="{{ $child['icon'] }}"></i>
                        @endif
                        <span>{{ $child['label'] }}</span>
                    </span>
                    @if(!empty($child['children']))
                        <i class="fas fa-chevron-right"></i>
                    @endif
                </a>

                @if(!empty($child['children']))
                    @include('users.partials.menu.dropdown-panel', ['items' => $child['children'], 'level' => ($level ?? 0) + 1])
                @endif
            </li>
        @endforeach
    </ul>
</div>
