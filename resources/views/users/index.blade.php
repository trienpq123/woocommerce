<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'HoangHaMobile')</title>
  @yield('head')
  <script src="https://cdn.tailwindcss.com"></script>
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('users/assets/css/common.css') }}">
  <link rel="stylesheet" href="{{ asset('users/assets/css/brand-theme.css') }}">
  <link rel="stylesheet" href="{{ asset('users/assets/css/menu-widget.css') }}">
  @stack('styles')
  <style>
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
    }
  </style>

</head>

<body class="brand-storefront antialiased">
  <div class="brand-shell">
  @include('users.components.header')

  @include('users.layouts.nav')

  @yield('content')

  @include('users.components.footer')

  @if (config('ai.enabled') && config('ai.chat.enabled'))
    @include('users.partials.ai-chat')
  @endif

  {{-- Auth modal (guest login popup) --}}
  @include('users.partials.auth-modal')

  {{-- jquery --}}
  <script src="{{ asset('users/assets/js/jquery.min.js') }}"></script>
  <script src="{{ asset('users/assets/js/menu-widget.js') }}"></script>
  <script type="module" src="{{ asset('users/assets/js/common/index.js') }}"></script>
  @stack('scripts')
</div>
</body>

</html>
