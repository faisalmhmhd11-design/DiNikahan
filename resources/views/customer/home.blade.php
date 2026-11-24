@extends('layouts.customer')

@section('title', 'Wedding yang terasa seperti kisahmu')
@section('meta_description', 'Temukan paket wedding, cek tanggal, dan rencanakan perayaan cinta bersama DiNikahan.')

@section('content')
    <section class="hero">
        <div class="hero-content">
            <span class="eyebrow">Hari istimewa, cerita selamanya</span>
            <h1>Rayakan cinta dengan cara yang paling kamu.</h1>
            <p>Dari momen akad yang intim hingga perayaan bersama semua orang tersayang. Kami bantu setiap detail terasa lebih mudah.</p>
            <div class="hero-actions">
                <a class="button button-rose" href="{{ route('bookings.create') }}">Booking sekarang <span aria-hidden="true">→</span></a>
                <a class="button button-outline" href="{{ route('packages.index') }}">Jelajahi paket</a>
            </div>
            <div class="trust-row"><span>Tim berpengalaman</span><span>Paket transparan</span><span>Perencanaan personal</span></div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Mengapa DiNikahan</span>
                <h2>Hari bahagia, tanpa repot memikirkan semuanya sendiri.</h2>
                <p>Kami hadir untuk menemani persiapan, supaya kamu punya lebih banyak waktu menikmati perjalanan menuju hari istimewa.</p>
            </div>
            <div class="grid grid-3">
                <article class="feature-tile"><span class="feature-icon">✿</span><h3>Detail yang diperhatikan</h3><p>Setiap elemen dirancang agar selaras dengan cerita dan gaya kalian.</p></article>
                <article class="feature-tile"><span class="feature-icon">♡</span><h3>Tim yang hangat</h3><p>Koordinasi personal dari konsultasi awal hingga acara selesai.</p></article>
                <article class="feature-tile"><span class="feature-icon">✦</span><h3>Harga transparan</h3><p>Fasilitas dan kapasitas paket bisa dilihat sebelum kamu memilih.</p></article>
            </div>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Paket pilihan</span>
                <h2>Temukan paket yang pas untuk hari kalian.</h2>
                <p>Pilihan layanan yang bisa menjadi awal dari perayaan impianmu.</p>
            </div>
            <div class="grid grid-3">
                @forelse ($packages as $package)
                    @include('customer.partials.package-card', ['package' => $package])
                @empty
                    <p class="empty-state">Paket pilihan sedang diperbarui. Silakan lihat semua paket.</p>
                @endforelse
            </div>
            <div style="margin-top: 25px; text-align: center"><a class="button button-outline" href="{{ route('packages.index') }}">Lihat semua paket</a></div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-heading">
                <span class="eyebrow">Sedikit cerita</span>
                <h2>Momen indah dari hari-hari istimewa.</h2>
                <p>Inspirasi dekorasi, venue, dan dokumentasi untuk perayaanmu.</p>
            </div>
            <div class="gallery-grid">
                @foreach ($gallery as $item)
                    <a class="gallery-item" href="{{ route('gallery') }}"><img src="{{ $item->image_url }}" alt="{{ $item->title }}" loading="lazy" decoding="async"><span class="gallery-caption">{{ $item->title }}</span></a>
                @endforeach
            </div>
            <div style="margin-top: 22px; text-align: center"><a class="button button-quiet" href="{{ route('gallery') }}">Jelajahi galeri</a></div>
        </div>
    </section>

    <section class="section section-soft">
        <div class="container">
            <div class="section-heading"><span class="eyebrow">Kata mereka</span><h2>Cerita bahagia yang kami temani.</h2></div>
            <div class="grid grid-3">
                @foreach ($testimonials as $testimonial)
                    <article class="quote-card"><span class="stars" aria-label="Rating {{ $testimonial->rating }} dari 5">★★★★★</span><blockquote>“{{ $testimonial->quote }}”</blockquote><strong>{{ $testimonial->customer_name }}</strong><small>{{ $testimonial->event_label }}</small></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="callout">
                <div><h2>Siap mulai merencanakan?</h2><p>Cek tanggal dan temukan paket yang paling cocok untuk kalian.</p></div>
                <a class="button" href="{{ route('bookings.create') }}">Booking sekarang <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>
@endsection
