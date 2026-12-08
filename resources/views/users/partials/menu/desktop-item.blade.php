@php
    $layout = $item['layout'] ?? 'default';
    $hasChildren = ! empty($item['children']);
    $isMegaMenu = (bool) ($item['is_megamenu'] ?? ($layout === 'megamenu'));
@endphp

<li class="menu-widget__item shrink-0 {{ $hasChildren ? 'has-children' : '' }} {{ $isMegaMenu ? 'is-megamenu' : '' }}">
    <a href="{{ $item['url'] ?? '#' }}" target="{{ $item['target'] ?? '_self' }}" class="menu-widget__link">
        @if(!empty($item['icon']))
            <i class="{{ $item['icon'] }}"></i>
        @endif
        <span>{{ $item['label'] }}</span>
        @if($hasChildren)
            <i class="fas fa-chevron-down menu-widget__chevron"></i>
        @endif
    </a>

    @if($hasChildren && $isMegaMenu)
        @include('users.partials.menu.megamenu-panel', ['item' => $item])
    @elseif($hasChildren)
        @include('users.partials.menu.dropdown-panel', ['items' => $item['children'], 'level' => 0])
    @endif
</li>
