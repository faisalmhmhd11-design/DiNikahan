@extends('layouts.customer')

@section('title', 'Keranjang acara')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Rencana acara</span><h1>Keranjang acara</h1><p>Kumpulkan satu atau beberapa acara, lalu kirim semuanya untuk ditinjau vendor.</p></div></section>
    <section class="section"><div class="container">
        @error('cart')<p class="form-error" role="alert">{{ $message }}</p>@enderror
        @if ($cartItems->isNotEmpty())
            <div class="booking-list">
                @foreach ($cartItems as $cartItem)
                    <article class="booking-list-card">
                        <div>
                            <h3>{{ $cartItem->package->name }}</h3>
                            <div class="booking-meta">
                                <span>◷ {{ $cartItem->event_date->translatedFormat('d F Y') }}</span>
                                <span>{{ number_format($cartItem->guest_count) }} tamu</span>
                            </div>
                            <p class="small text-muted" style="margin: 8px 0">Lokasi: {{ $cartItem->venue_address }}</p>
                            @if ($cartItem->addons->isNotEmpty())
                                <p class="small text-muted" style="margin: 0 0 8px">Tambahan: {{ $cartItem->addons->pluck('name')->join(', ') }}</p>
                            @endif
                            <strong>Rp {{ number_format($cartItem->total_price, 0, ',', '.') }}</strong>
                        </div>
                        <form method="POST" action="{{ route('cart.items.destroy', $cartItem) }}">
                            @csrf
                            @method('DELETE')
                            <button class="button button-quiet button-small" type="submit">Hapus</button>
                        </form>
                    </article>
                @endforeach
            </div>

            <div class="content-card" style="margin-top: 20px">
                <div class="summary-row total"><span>Total semua acara</span><strong>Rp {{ number_format($cartItems->sum('total_price'), 0, ',', '.') }}</strong></div>
                <p class="small text-muted">Mengirim keranjang hanya membuat permintaan persetujuan. Kamu belum membayar dan tanggal belum ditahan sampai vendor menyetujui.</p>
                <form method="POST" action="{{ route('cart.submit') }}">
                    @csrf
                    <label class="check-row" style="margin: 14px 0">
                        <input type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                        <span>Saya menyetujui <a href="{{ route('cancellation-policy') }}" style="text-decoration: underline">kebijakan pembatalan</a> dan memahami bahwa pembayaran hanya dilakukan setelah persetujuan vendor.</span>
                    </label>
                    @error('terms')<span class="form-error">{{ $message }}</span>@enderror
                    <div class="step-actions">
                        <a class="button button-outline" href="{{ route('bookings.create') }}">Tambah acara lain</a>
                        <button class="button" type="submit">Kirim ke vendor untuk disetujui</button>
                    </div>
                </form>
            </div>
        @else
            <div class="empty-state">
                <h3>Keranjang masih kosong.</h3>
                <p>Pilih paket, tanggal, dan layanan tambahan. Kamu bisa menambahkan beberapa acara sebelum mengirim permintaan.</p>
                <a class="button" href="{{ route('bookings.create') }}">Pilih paket</a>
            </div>
        @endif
    </div></section>
@endsection
