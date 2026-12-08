<div class="menu-widget__megamenu">
    <div class="menu-widget__megamenu-header">
        <div>
            <span class="menu-widget__eyebrow">Mega Menu</span>
            <div class="menu-widget__title">{{ $item['label'] }}</div>
        </div>
        <a href="{{ $item['url'] ?? '#' }}" class="menu-widget__cta">
            Xem tat ca
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <div class="menu-widget__megamenu-grid">
        @foreach($item['children'] as $column)
            <div class="menu-widget__column">
                <div class="menu-widget__column-head">
                    @if(!empty($column['icon']))
                        <span class="menu-widget__column-icon">
                            <i class="{{ $column['icon'] }}"></i>
                        </span>
                    @endif
                    <div>
                        <a href="{{ $column['url'] ?? '#' }}" class="menu-widget__column-title">
                            {{ $column['label'] }}
                        </a>
                        <span class="menu-widget__column-meta">Danh muc</span>
                    </div>
                </div>

                @if(!empty($column['children']))
                    <ul class="menu-widget__column-links">
                        @foreach($column['children'] as $child)
                            <li>
                                <a href="{{ $child['url'] ?? '#' }}" target="{{ $child['target'] ?? '_self' }}" class="menu-widget__column-link">
                                    <span>{{ $child['label'] }}</span>
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>
</div>
