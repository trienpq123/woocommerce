<div class="left-sidenav">
    <div class="main-icon-menu">
        <nav class="nav">
            <a href="#users" class="nav-link leftmenu-sm-item bg-pink shadow-pink active"
                data-toggle="tooltip-custom" data-placement="right" title="" data-original-title="{{__('admin.menu.user.pages')}}">
                <svg class="nav-svg" version="1.1" id="Layer_1" xmlns="http://www.w3.org/2000/svg"
                    xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 512 512"
                    style="enable-background:new 0 0 512 512;" xml:space="preserve">
                    <g>
                        <path
                            d="M184,448h48c4.4,0,8-3.6,8-8V72c0-4.4-3.6-8-8-8h-48c-4.4,0-8,3.6-8,8v368C176,444.4,179.6,448,184,448z" />
                        <path class="svg-primary"
                            d="M88,448H136c4.4,0,8-3.6,8-8V296c0-4.4-3.6-8-8-8H88c-4.4,0-8,3.6-8,8V440C80,444.4,83.6,448,88,448z" />
                        <path class="svg-primary" d="M280.1,448h47.8c4.5,0,8.1-3.6,8.1-8.1V232.1c0-4.5-3.6-8.1-8.1-8.1h-47.8c-4.5,0-8.1,3.6-8.1,8.1v207.8
                            C272,444.4,275.6,448,280.1,448z" />
                        <path d="M368,136.1v303.8c0,4.5,3.6,8.1,8.1,8.1h47.8c4.5,0,8.1-3.6,8.1-8.1V136.1c0-4.5-3.6-8.1-8.1-8.1h-47.8
                            C371.6,128,368,131.6,368,136.1z" />
                    </g>
                </svg>
            </a><!--end MetricaAnalytic-->
        </nav><!--end nav-->
    </div><!--end main-icon-menu-->

    <div class="main-menu-inner">
        <div class="menu-body slimscroll">
            <div id="users" class="main-icon-menu-pane active">
                <ul class="nav metismenu" id="main_menu_side_nav">
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="dripicons-mail"></i><span class="w-100">{{__('admin.menu.user.title')}}</span><span class="menu-arrow"><i class="mdi mdi-chevron-right"></i></span></a>
                        <ul class="nav-second-level" aria-expanded="false">
                            <li><a href="{{route('admin.user.index')}}">{{__('admin.menu.user.list')}}</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#"><i class="dripicons-mail"></i><span class="w-100">{{__('admin.menu.role.title')}}</span><span class="menu-arrow"><i class="mdi mdi-chevron-right"></i></span></a>
                        <ul class="nav-second-level" aria-expanded="false">
                            <li><a href="{{route('admin.role.index')}}">{{__('admin.menu.role.position')}}</a></li>
                            <li><a href="{{route('admin.permission.index')}}">{{__('admin.menu.role.permission')}}</a></li>
                        </ul>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.category.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.category.title')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.article.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.article.title')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.dashboard-widgets.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.dashboard_widget.title')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.menu-widget.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.menus_widget')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.topic.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.topic')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.banner.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.banner')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.products.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.product')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.orders.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.order')}}</a>
                    </li>
                    <li>
                        <a class="nav-link" href="{{route('admin.attribute.index')}}"><i class="dripicons-conversation"></i>{{__('admin.menu.attribute')}}</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>