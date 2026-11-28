<header class="header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="DiNikahan">
            <img class="brand-logo" src="{{ asset('images/dinikahan.jpg') }}" alt="DiNikahan">
        </a>
        <nav class="desktop-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}">Beranda</a>
            <a href="{{ route('packages.index') }}">Paket</a>
            <a href="{{ route('gallery') }}">Galeri</a>
            <a href="{{ route('about') }}">Tentang</a>
            <a href="{{ route('faq') }}">FAQ</a>
        </nav>
        <div class="header-actions">
            @auth
                <a class="button button-outline button-small" href="{{ route('cart.index') }}">Keranjang</a>
            @else
                <a class="button button-outline button-small" href="{{ route('login') }}">Masuk</a>
            @endauth
            <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Buka menu" data-menu-toggle>☰</button>
        </div>
    </div>
    <nav class="mobile-menu" aria-label="Menu seluler" data-mobile-menu>
        <a href="{{ route('home') }}">Beranda</a>
        <a href="{{ route('packages.index') }}">Paket wedding</a>
        <a href="{{ route('gallery') }}">Galeri</a>
        <a href="{{ route('about') }}">Tentang Kami</a>
        <a href="{{ route('faq') }}">FAQ</a>
        <a href="{{ route('contact') }}">Kontak</a>
        @auth
            <a href="{{ route('cart.index') }}">Keranjang acara</a>
            <a href="{{ route('account.edit') }}">Profil saya</a>
            <a href="{{ route('bookings.index') }}">Riwayat booking</a>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-quiet button-small" type="submit">Keluar</button></form>
        @else
            <a href="{{ route('register') }}">Buat akun</a>
        @endauth
    </nav>
</header>
<nav class="bottom-nav" aria-label="Navigasi bawah">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><span>⌂</span><span>Beranda</span></a>
    <a href="{{ route('packages.index') }}" class="{{ request()->routeIs('packages.*') ? 'active' : '' }}"><span>♡</span><span>Paket</span></a>
    <a href="{{ auth()->check() ? route('bookings.index') : route('bookings.create') }}" class="{{ request()->routeIs('bookings.*', 'payments.*') ? 'active' : '' }}"><span>▣</span><span>Booking</span></a>
    <a href="{{ auth()->check() ? route('account.edit') : route('login') }}" class="{{ request()->routeIs('account.*', 'login', 'register') ? 'active' : '' }}"><span>○</span><span>Akun</span></a>
</nav>
