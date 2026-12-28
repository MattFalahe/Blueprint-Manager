<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/blueprint-manager/css/shop.css') }}?v=1">
</head>
<body>
    <header class="shop-top">
        <img src="https://images.evetech.net/corporations/{{ (int) $programme->corporation_id }}/logo?size=128" alt="" width="72" height="72">
        <div>
            <h1>{{ $title }}</h1>
            <p>{{ $corporation }}</p>
        </div>
    </header>
    <main class="shop-main">
        @yield('shop')
    </main>
    <footer class="shop-foot">{{ trans('blueprint-manager::shop.footer') }}</footer>
    @yield('script')
</body>
</html>
