<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fffdfa">
    <title>@yield('title', 'Dashboard Vendor') | DiNikahan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="vendor-header">
        <div class="container vendor-header-inner">
            <a class="brand" href="{{ route('vendor.dashboard') }}" aria-label="DiNikahan Vendor">
                <img class="brand-logo" src="{{ asset('images/dinikahan-logo.png') }}" alt="DiNikahan">
            </a>
            <div class="vendor-header-actions">
                <span class="small">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="button button-quiet button-small" type="submit">Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <main class="page-main">
        @include('customer.partials.flash')
        @yield('content')
    </main>
</body>
</html>
