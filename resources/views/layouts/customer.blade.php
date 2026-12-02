<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'Rencanakan hari istimewa dengan paket wedding yang transparan dan mudah dibooking di DiNikahan.')">
    <meta name="theme-color" content="#fffdfa">
    <title>@yield('title', 'Wedding Organizer') | DiNikahan</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @include('customer.partials.navigation')
    <main class="page-main">
        @include('customer.partials.flash')
        @yield('content')
    </main>
    @include('customer.partials.footer')
    <a class="whatsapp-float" href="https://wa.me/{{ config('services.whatsapp.number', '6281234567890') }}?text={{ rawurlencode('Halo DiNikahan, saya ingin konsultasi wedding.') }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp">☏</a>
</body>
</html>
