@extends('layouts.customer')

@section('title', 'Riwayat booking')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Akun saya</span><h1>Riwayat booking</h1><p>Pantau setiap langkah persiapan hari istimewamu.</p></div></section>
    <section class="section"><div class="container">
        @if ($bookings->count())
            <div class="booking-list">
                @foreach ($bookings as $booking)
                    <article class="booking-list-card">
                        <div>
                            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 9px"><h3>{{ $booking->package->name }}</h3>@include('customer.partials.status-badge', ['status' => $booking->status])</div>
                            <p class="text-muted small" style="margin: 4px 0">Kode {{ $booking->booking_code }}</p>
                            <div class="booking-meta"><span>◷ {{ $booking->event_date->translatedFormat('d F Y') }}</span><span>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span></div>
                        </div>
                        <a class="button button-outline button-small" href="{{ route('bookings.show', $booking) }}">Lihat detail</a>
                    </article>
                @endforeach
            </div>
            <div class="pagination">{{ $bookings->links() }}</div>
        @else
            <div class="empty-state"><h3>Belum ada booking.</h3><p>Mulai dari memilih paket dan tanggal acara yang tersedia.</p><a class="button" href="{{ route('bookings.create') }}">Mulai booking</a></div>
        @endif
    </div></section>
@endsection
