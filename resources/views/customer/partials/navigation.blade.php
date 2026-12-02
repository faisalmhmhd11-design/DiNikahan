<header class="header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="DiNikahan">
            <img class="brand-logo" src="{{ asset('images/dinikahan-logo.png') }}" alt="DiNikahan">
        </a>
        <nav class="desktop-nav" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
            <a href="{{ route('packages.index') }}" class="{{ request()->routeIs('packages.*') ? 'is-active' : '' }}" @if (request()->routeIs('packages.*')) aria-current="page" @endif>Paket</a>
            <a href="{{ route('gallery') }}" class="{{ request()->routeIs('gallery') ? 'is-active' : '' }}" @if (request()->routeIs('gallery')) aria-current="page" @endif>Galeri</a>
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'is-active' : '' }}" @if (request()->routeIs('about')) aria-current="page" @endif>Tentang</a>
            <a href="{{ route('faq') }}" class="{{ request()->routeIs('faq') ? 'is-active' : '' }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
        </nav>
        <div class="header-actions">
            @auth
                @if (auth()->user()->isVendor())
                    <a class="button button-outline button-small" href="{{ route('vendor.dashboard') }}">Dashboard</a>
                @else
                    <a class="header-icon-button" href="{{ route('cart.index') }}" aria-label="Keranjang" title="Keranjang">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M3 3h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6"></path>
                            <circle cx="10" cy="20" r="1"></circle>
                            <circle cx="18" cy="20" r="1"></circle>
                        </svg>
                    </a>
                    <a class="button button-outline button-small" href="{{ route('account.edit') }}">Akun</a>
                @endif
            @else
                <a class="header-icon-button" href="{{ route('cart.index') }}" aria-label="Keranjang" title="Keranjang">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 3h2l2.4 11.2a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L21 7H6"></path>
                        <circle cx="10" cy="20" r="1"></circle>
                        <circle cx="18" cy="20" r="1"></circle>
                    </svg>
                </a>
                <a class="button button-outline button-small" href="{{ route('login') }}">Masuk</a>
            @endauth
            <button class="menu-toggle" type="button" aria-expanded="false" aria-label="Buka menu" data-menu-toggle>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16"></path>
                </svg>
            </button>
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
            @if (auth()->user()->isVendor())
                <a href="{{ route('vendor.dashboard') }}">Dashboard vendor</a>
            @else
                <a href="{{ route('cart.index') }}">Keranjang acara</a>
                <a href="{{ route('account.edit') }}">Profil saya</a>
                <a href="{{ route('bookings.index') }}">Riwayat booking</a>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-quiet button-small" type="submit">Keluar</button></form>
        @else
            <a href="{{ route('register') }}">Buat akun</a>
        @endauth
    </nav>
</header>
<nav class="bottom-nav" aria-label="Navigasi bawah">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><span>⌂</span><span>Beranda</span></a>
    <a href="{{ route('packages.index') }}" class="{{ request()->routeIs('packages.*') ? 'active' : '' }}"><span>♡</span><span>Paket</span></a>
    @if (auth()->check() && auth()->user()->isVendor())
        <a href="{{ route('vendor.dashboard') }}" class="{{ request()->routeIs('vendor.*') ? 'active' : '' }}"><span>▣</span><span>Dashboard</span></a>
        <form method="POST" action="{{ route('logout') }}" class="bottom-nav-action">@csrf<button type="submit"><span>↪</span><span>Keluar</span></button></form>
    @else
        <a href="{{ auth()->check() ? route('bookings.index') : route('bookings.create') }}" class="{{ request()->routeIs('bookings.*', 'payments.*') ? 'active' : '' }}"><span>▣</span><span>Booking</span></a>
        <a href="{{ auth()->check() ? route('account.edit') : route('login') }}" class="{{ request()->routeIs('account.*', 'login', 'register') ? 'active' : '' }}"><span>○</span><span>Akun</span></a>
    @endif
</nav>
