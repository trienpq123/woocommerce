@if(!empty($headerMenu))
    <nav class="menu-widget" data-menu-widget>
        <div class="brand-frame menu-widget__inner">
            <div class="menu-widget__bar">
                <div class="menu-widget__headline">
                    <span class="menu-widget__headline-icon">
                        <i class="fas fa-border-all"></i>
                    </span>
                    <div>
                        <span class="menu-widget__headline-caption">Menu Widget</span>
                        <span class="menu-widget__headline-title">Danh muc noi bat</span>
                    </div>
                </div>

                <ul class="menu-widget__list">
                    @foreach($headerMenu as $item)
                        @include('users.partials.menu.desktop-item', ['item' => $item])
                    @endforeach
                </ul>

                <button type="button" class="menu-widget__toggle" data-menu-mobile-toggle aria-expanded="false" aria-label="Mo menu">
                    <i class="fas fa-bars"></i>
                    <span>Danh muc</span>
                </button>
            </div>

            <div class="menu-widget__mobile" data-menu-mobile>
                <div class="menu-widget__mobile-card">
                    <div class="menu-widget__mobile-banner">
                        <span class="menu-widget__headline-caption">Menu Widget</span>
                        <div class="menu-widget__headline-title">Kham pha nhanh danh muc va khuyen mai</div>
                    </div>

                    @foreach($headerMenu as $item)
                        @include('users.partials.menu.mobile-item', ['item' => $item, 'depth' => 0])
                    @endforeach
                </div>
            </div>
        </div>
    </nav>
@endif
