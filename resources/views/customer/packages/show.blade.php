@extends('layouts.customer')

@section('title', $package->name)
@section('meta_description', $package->short_description)
@section('content')
    <section class="page-heading"><div class="container"><a class="small text-muted" href="{{ route('packages.index') }}">← Semua paket</a><h1>{{ $package->name }}</h1><p>{{ $package->short_description }}</p></div></section>
    <section class="section"><div class="container grid grid-2" style="align-items: start">
        <div><img class="image-cover" src="{{ $package->cover_image_url }}" alt="{{ $package->name }}" fetchpriority="high"><div class="content-card" style="margin-top: 16px"><span class="eyebrow">Tentang paket</span><p style="margin: 9px 0 0">{{ $package->description }}</p></div></div>
        <div>
            <div class="content-card">
                <span class="eyebrow">Harga mulai</span><div class="price">Rp {{ number_format($package->price, 0, ',', '.') }} <small>/ acara</small></div>
                <p class="text-muted small">Kapasitas hingga {{ number_format($package->guest_capacity) }} tamu</p>
                <h3>Yang termasuk</h3>
                <ul class="feature-list">
                    @foreach ($package->features as $feature)
                        <li>{{ $feature->name }}</li>
                    @endforeach
                </ul>
                @if ($package->vendor?->isVendor())
                    <a class="button button-full" href="{{ route('bookings.create', ['package' => $package->slug]) }}">Pilih tanggal & booking</a>
                @else
                    <span class="button button-quiet button-full" aria-disabled="true">Paket belum tersedia untuk booking</span>
                @endif
                <p class="small text-muted" style="margin: 12px 0 0; text-align: center">Butuh bantuan? <a href="{{ route('contact') }}" style="color: var(--burgundy-dark); text-decoration: underline">Konsultasi dengan tim</a></p>
            </div>
            @if ($package->terms)
                <div class="content-card" style="margin-top: 15px"><h3>Syarat & ketentuan</h3><p class="text-muted small" style="margin: 0">{{ $package->terms }}</p></div>
            @endif
        </div>
    </div></section>
@endsection
