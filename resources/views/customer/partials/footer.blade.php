<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="{{ route('home') }}" aria-label="DiNikahan">
                    <img class="brand-logo" src="{{ asset('images/dinikahan-logo.png') }}" alt="DiNikahan">
                </a>
                <p style="max-width: 370px; margin-top: 13px">Membantu merayakan kisah cinta dengan perencanaan yang hangat, rapi, dan terasa personal.</p>
            </div>
            <div>
                <h3>Jelajahi</h3>
                <div class="footer-links">
                    <a href="{{ route('packages.index') }}">Paket wedding</a>
                    <a href="{{ route('gallery') }}">Galeri</a>
                    <a href="{{ route('about') }}">Tentang kami</a>
                </div>
            </div>
            <div>
                <h3>Bantuan</h3>
                <div class="footer-links">
                    <a href="{{ route('faq') }}">FAQ</a>
                    <a href="{{ route('contact') }}">Kontak</a>
                    <a href="{{ route('cancellation-policy') }}">Kebijakan pembatalan</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">© {{ date('Y') }} DiNikahan. Setiap kisah, dirayakan dengan sepenuh hati.</div>
    </div>
</footer>
