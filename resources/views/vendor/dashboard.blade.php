@extends('layouts.vendor')

@section('title', 'Dashboard Vendor')
@section('content')
    <section class="page-heading">
        <div class="container">
            <span class="eyebrow">Portal vendor</span>
            <h1>Permintaan booking</h1>
            <p>Tinjau permintaan untuk paket yang ditugaskan kepada akun Anda, lalu pilih terima atau tolak.</p>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <div class="vendor-stats">
                <article class="vendor-stat-card"><span>Menunggu keputusan</span><strong>{{ $bookingCounts->pending_count }}</strong></article>
                <article class="vendor-stat-card"><span>Diterima</span><strong>{{ $bookingCounts->approved_count }}</strong></article>
                <article class="vendor-stat-card"><span>Ditolak</span><strong>{{ $bookingCounts->rejected_count }}</strong></article>
            </div>

            <div class="vendor-section-heading">
                <div><span class="eyebrow">Kelola ketersediaan</span><h2>Paket saya</h2></div>
            </div>
            @if ($packages->isNotEmpty())
                <div class="vendor-package-list">
                    @foreach ($packages as $package)
                        <article class="vendor-package-card">
                            <div>
                                <h3>{{ $package->name }}</h3>
                                <span class="status {{ $package->is_active ? 'status-active' : 'status-inactive' }}">
                                    {{ $package->is_active ? 'Tersedia' : 'Tidak tersedia' }}
                                </span>
                            </div>
                            <form method="POST" action="{{ route('vendor.packages.availability.update', $package) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_active" value="{{ $package->is_active ? '0' : '1' }}">
                                <button class="button button-outline button-small" type="submit">
                                    {{ $package->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <h3>Belum ada paket yang ditugaskan.</h3>
                    <p>Hubungi pengelola untuk menugaskan paket ke akun vendor Anda.</p>
                </div>
            @endif

            <div class="vendor-section-heading">
                <div><span class="eyebrow">Perlu ditinjau</span><h2>Pesanan masuk</h2></div>
            </div>

            @if ($pendingBookings->isNotEmpty())
                <div class="vendor-booking-list">
                    @foreach ($pendingBookings as $booking)
                        <article class="vendor-booking-card">
                            <div class="vendor-booking-heading">
                                <div>
                                    <span class="eyebrow">{{ $booking->booking_code }}</span>
                                    <h3>{{ $booking->package->name }}</h3>
                                </div>
                                <strong class="vendor-booking-date">{{ $booking->event_date->translatedFormat('d F Y') }}</strong>
                            </div>
                            <div class="vendor-booking-details">
                                <div><span>Nama pemesan</span><strong>{{ $booking->customer_name }}</strong></div>
                                <div><span>Telepon</span><strong>{{ $booking->customer_phone }}</strong></div>
                                <div><span>Email</span><strong>{{ $booking->customer_email }}</strong></div>
                                <div><span>Jumlah tamu</span><strong>{{ number_format($booking->guest_count) }} orang</strong></div>
                                <div><span>Lokasi acara</span><strong>{{ $booking->venue_address }}</strong></div>
                                <div><span>Tema</span><strong>{{ $booking->theme ?: 'Belum ditentukan' }}</strong></div>
                            </div>
                            @if ($booking->addons->isNotEmpty())
                                <p class="small"><strong>Layanan tambahan:</strong> {{ $booking->addons->pluck('name')->join(', ') }}</p>
                            @endif
                            @if ($booking->additional_notes)
                                <p class="small"><strong>Catatan:</strong> {{ $booking->additional_notes }}</p>
                            @endif
                            <p class="vendor-booking-total">Total: Rp {{ number_format($booking->total_price, 0, ',', '.') }}</p>
                            <div class="vendor-booking-actions">
                                <form method="POST" action="{{ route('vendor.bookings.approve', $booking) }}">
                                    @csrf
                                    <button class="button" type="submit">Terima permintaan</button>
                                </form>
                                <form method="POST" action="{{ route('vendor.bookings.reject', $booking) }}" onsubmit="return confirm('Tolak permintaan booking ini?')">
                                    @csrf
                                    <button class="button button-quiet" type="submit">Tolak</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="pagination">{{ $pendingBookings->links() }}</div>
            @else
                <div class="empty-state">
                    <h3>Tidak ada permintaan yang menunggu.</h3>
                    <p>Permintaan baru untuk paket Anda akan muncul di halaman ini.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
