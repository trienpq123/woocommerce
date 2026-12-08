<div class="topbar">

  <!-- LOGO -->
  <div class="topbar-left">
      <a href="{{ url('/admin') }}" class="logo">
          <span>
              <img src="{{ asset('admin/assets/images/logo-sm.png') }}" alt="logo-small" class="logo-sm">
          </span>
          <span>
              <img src="{{ asset('admin/assets/images/logo-dark.png') }}" alt="logo-large" class="logo-lg">
          </span>
          <span>
              <img src="{{ asset('admin/assets/images/logo.png') }}" alt="logo-large" class="logo-light">
          </span>
      </a>
  </div>
  <!--end logo-->
  <!-- Navbar -->
  <nav class="navbar-custom">
      <ul class="list-unstyled topbar-nav float-right mb-0"> 
          <li class="hidden-sm">
              <a class="nav-link dropdown-toggle waves-effect waves-light" data-toggle="dropdown" href="javascript: void(0);" role="button" aria-haspopup="false" aria-expanded="false">
                  {{Config::get('app.supported_locales.'.App::getLocale())}} <img src="{{ asset('admin/assets/images/flags/us_flag.jpg') }}" class="ml-2" height="16" alt=""> <i class="mdi mdi-chevron-down"></i> 
              </a>
              <div class="dropdown-menu dropdown-menu-right">
                  <a class="dropdown-item" href=""><span> {{__('admin.locale.vi')}} </span><img src="https://www.google.com/url?sa=i&url=https%3A%2F%2Fflagdownload.com%2Fflag-of-vietnam%2F&psig=AOvVaw2r9nVpTtoNsB3_h339JSmY&ust=1746776210889000&source=images&cd=vfe&opi=89978449&ved=0CBQQjRxqFwoTCLjBqM-uk40DFQAAAAAdAAAAABAE" alt="" class="ml-2 float-right" height="14"></a>
                  <a class="dropdown-item" href=""><span> {{__('admin.locale.en')}} </span><img src="{{ asset('admin/assets/images/flags/us_flag.jpg') }}"  alt="" class="ml-2 float-right" height="14"></a>
              </div>
          </li>

          <li class="dropdown notification-list">
              <a class="nav-link dropdown-toggle arrow-none waves-light waves-effect" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false" id="notif-bell">
                  <i class="dripicons-bell noti-icon"></i>
                  <span class="badge badge-danger badge-pill noti-icon-badge" id="notif-count" style="display:none;">0</span>
              </a>
              <div class="dropdown-menu dropdown-menu-right dropdown-lg">
                  <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                      <h6 class="mb-0 font-weight-bold">Thông báo</h6>
                      <a href="javascript:void(0);" class="text-muted small" id="btn-mark-all-read">Đánh dấu tất cả đã đọc</a>
                  </div>
                  <div class="slimscroll notification-list" style="max-height:320px;overflow-y:auto;" id="notif-list">
                      <div class="text-center py-3 text-muted small" id="notif-empty">Không có thông báo mới</div>
                  </div>
                  <a href="{{ route('admin.notifications.index') }}" class="dropdown-item text-center text-primary border-top py-2">
                      Xem tất cả <i class="fi-arrow-right"></i>
                  </a>
              </div>
          </li>

          <li class="dropdown">
              <a class="nav-link dropdown-toggle waves-effect waves-light nav-user" data-toggle="dropdown" href="#" role="button" aria-haspopup="false" aria-expanded="false">
                  <img src="{{ asset('admin/assets/images/users/user-4.jpg') }}" alt="profile-user" class="rounded-circle"> 
                  <span class="ml-1 nav-user-name hidden-sm">Amelia <i class="mdi mdi-chevron-down"></i> </span>
              </a>
              <div class="dropdown-menu dropdown-menu-right">
                  <a class="dropdown-item" href="{{route('admin.profile.index')}}"><i class="dripicons-user text-muted mr-2"></i> {{__('admin.profile.profile')}}</a>                  <a class="dropdown-item" href="{{route('admin.setting.index')}}"><i class="dripicons-gear text-muted mr-2"></i> Settings</a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item" href="#"><i class="dripicons-exit text-muted mr-2"></i> Logout</a>
              </div>
          </li>
      </ul><!--end topbar-nav-->

      <ul class="list-unstyled topbar-nav mb-0">
          <li>
              <button class="button-menu-mobile nav-link waves-effect waves-light">
                  <i class="dripicons-menu nav-icon"></i>
              </button>
          </li>
          <li class="hide-phone app-search">
              <form role="search" class="" action="{{route('search')}}">
                  <input type="search" placeholder="Search..." class="form-control">
                  <a href=""><i class="fas fa-search"></i></a>
              </form>
              <!-- results products -->
               
              <!-- end results -->
          </li>
      </ul>
  </nav>
  <!-- end navbar-->
</div>

<script>
(function () {
    const unreadUrl   = "{{ route('admin.notifications.unread') }}";
    const readUrl     = "{{ url('admin/notifications') }}";
    const readAllUrl  = "{{ route('admin.notifications.read-all') }}";
    const csrfToken   = $('meta[name="csrf-token"]').attr('content');

    function timeAgo(dateStr) {
        const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
        if (diff < 60)   return diff + 's trước';
        if (diff < 3600) return Math.floor(diff/60) + ' phút trước';
        if (diff < 86400)return Math.floor(diff/3600) + ' giờ trước';
        return Math.floor(diff/86400) + ' ngày trước';
    }

    function renderNotifications(data) {
        const $list  = $('#notif-list');
        const $count = $('#notif-count');
        const $empty = $('#notif-empty');

        if (data.count > 0) {
            $count.text(data.count > 99 ? '99+' : data.count).show();
        } else {
            $count.hide();
        }

        if (!data.notifications || data.notifications.length === 0) {
            $empty.show();
            return;
        }
        $empty.hide();

        $list.find('.notify-item').remove();

        data.notifications.forEach(function (n) {
            const unreadClass = n.is_read ? '' : 'font-weight-bold bg-light';
            const item = `
                <a href="${n.url || 'javascript:void(0)'}"
                   class="dropdown-item notify-item ${unreadClass}"
                   data-id="${n.id}"
                   onclick="markRead(${n.id}, this)">
                    <div class="notify-icon ${n.color}"><i class="${n.icon}"></i></div>
                    <p class="notify-details mb-0">${n.title}
                        <small class="text-muted d-block">${n.body || ''}</small>
                        <small class="text-muted">${timeAgo(n.created_at)}</small>
                    </p>
                </a>`;
            $list.append(item);
        });
    }

    window.markRead = function (id, el) {
        $.post(readUrl + '/' + id + '/read', { _token: csrfToken });
        $(el).removeClass('font-weight-bold bg-light');
        const $count = $('#notif-count');
        const cur = parseInt($count.text()) || 0;
        if (cur > 1) $count.text(cur - 1);
        else $count.hide();
    };

    $('#btn-mark-all-read').on('click', function () {
        $.post(readAllUrl, { _token: csrfToken }, function () {
            $('#notif-count').hide();
            $('#notif-list .notify-item').removeClass('font-weight-bold bg-light');
        });
    });

    function fetchNotifications() {
        $.getJSON(unreadUrl, renderNotifications).fail(function () {});
    }

    // Fetch ngay khi load + poll mỗi 30s
    fetchNotifications();
    setInterval(fetchNotifications, 30000);
})();
</script>
