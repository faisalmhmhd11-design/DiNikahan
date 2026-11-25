@extends('layouts.customer')

@section('title', 'Detail booking '.$booking->booking_code)
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Booking {{ $booking->booking_code }}</span><h1>Detail acara</h1><p>Semua informasi dan status persiapan di satu tempat.</p></div></section>
    <section class="section"><div class="container grid grid-2" style="align-items: start">
        <div class="content-card">
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 18px"><h2 style="margin: 0; font-size: 1.8rem">{{ $booking->package->name }}</h2>@include('customer.partials.status-badge', ['status' => $booking->status])</div>
            <div class="booking-detail-grid">
                <div class="detail-line"><span>Kode booking</span><strong>{{ $booking->booking_code }}</strong></div>
                <div class="detail-line"><span>Tanggal acara</span><strong>{{ $booking->event_date->translatedFormat('l, d F Y') }}</strong></div>
                <div class="detail-line"><span>Nama</span><strong>{{ $booking->customer_name }}</strong></div>
                <div class="detail-line"><span>Nomor HP</span><strong>{{ $booking->customer_phone }}</strong></div>
                <div class="detail-line"><span>Jumlah tamu</span><strong>{{ number_format($booking->guest_count) }} orang</strong></div>
                <div class="detail-line"><span>Lokasi</span><strong>{{ $booking->venue_address }}</strong></div>
                <div class="detail-line"><span>Tema</span><strong>{{ $booking->theme ?: 'Belum ditentukan' }}</strong></div>
                <div class="detail-line"><span>Biaya tambahan</span><strong>Rp {{ number_format($booking->additional_cost, 0, ',', '.') }}</strong></div>
                <div class="detail-line"><span>Total harga</span><strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong></div>
            </div>
            @if ($booking->addons->isNotEmpty())
                <p class="small"><strong>Tambahan:</strong> {{ $booking->addons->pluck('name')->join(', ') }}</p>
            @endif
            @if ($booking->additional_notes)<p class="small text-muted">Catatan: {{ $booking->additional_notes }}</p>@endif
            @if ($booking->payments->whereNotNull('proof_path')->count())
                @foreach ($booking->payments->whereNotNull('proof_path') as $payment)
                    <a class="button button-quiet button-small" href="{{ route('payments.proof', [$booking, $payment]) }}">Unduh bukti transfer</a>
                @endforeach
            @endif
        </div>
        <aside class="content-card">
            <span class="eyebrow">Langkah berikutnya</span><h2 style="font-size: 1.8rem">Status permintaan</h2>
            @if ($booking->status === 'pending_vendor_approval')
                <p class="text-muted small">Permintaan sudah masuk dan sedang ditinjau vendor. Kamu belum perlu membayar; tanggal belum ditahan sampai vendor menyetujui.</p>
            @elseif ($booking->status === 'approved')
                @if ($booking->vendor_approved_at && $booking->reserved_date)
                    <p class="text-muted small">Vendor menyetujui permintaan dan tanggal ditahan. Selesaikan DP sebelum {{ $booking->vendor_approved_at->copy()->addHours(24)->translatedFormat('d M Y, H:i') }} WIB.</p>
                    <form method="POST" action="{{ route('payments.start', $booking) }}">
                        @csrf
                        <button class="button button-full" type="submit">Lanjutkan pembayaran DP</button>
                    </form>
                @else
                    <p class="text-muted small">Status persetujuan tercatat, tetapi penahanan tanggal belum lengkap. Silakan hubungi vendor.</p>
                @endif
            @elseif ($booking->status === 'rejected')
                <p class="text-muted small">Vendor belum dapat menerima permintaan ini. Silakan hubungi tim kami untuk membahas pilihan lain.</p>
            @elseif ($booking->status === 'pending_payment')
                <p class="text-muted small">Lengkapi DP sebesar 30% sebelum tenggat agar tanggal tetap ditahan.</p>
                <a class="button button-full" href="{{ route('payments.show', $booking) }}">Lanjutkan pembayaran DP</a>
                @if ($booking->payment_deadline)<p class="small text-muted" style="margin: 12px 0 0">Batas bayar: {{ $booking->payment_deadline->translatedFormat('d M Y, H:i') }} WIB</p>@endif
            @elseif ($booking->status === 'deposit_paid')
                <p class="text-muted small">Bukti transfer telah diterima dan menunggu verifikasi tim kami.</p>
            @elseif ($booking->status === 'confirmed')
                <p class="text-muted small">Booking telah dikonfirmasi. Tim kami akan menghubungi untuk koordinasi berikutnya.</p>
            @elseif ($booking->status === 'expired')
                <p class="text-muted small">Batas waktu pembayaran telah berakhir dan tanggal kembali tersedia.</p>
            @elseif ($booking->status === 'cancelled')
                <p class="text-muted small">Booking ini telah dibatalkan.</p>
            @endif
            @if (in_array($booking->status, ['pending_vendor_approval', 'approved', 'pending_payment', 'deposit_paid', 'confirmed'], true) && ($booking->event_date->isFuture() || $booking->event_date->isToday()))
                <div style="margin-top: 19px; padding-top: 17px; border-top: 1px solid var(--line)">
                    <p class="small text-muted">Pembatalan kurang dari 30 hari sebelum acara menyebabkan DP hangus.</p>
                    <form method="POST" action="{{ route('bookings.cancel', $booking) }}" onsubmit="return confirm('Yakin ingin membatalkan booking ini?')">
                        @csrf
                        <div class="form-control"><label for="cancellation_reason">Alasan pembatalan (opsional)</label><textarea id="cancellation_reason" name="cancellation_reason" rows="2"></textarea></div>
                        <button class="button button-quiet button-small" type="submit">Batalkan booking</button>
                    </form>
                </div>
            @endif
        </aside>
    </div></section>
@endsection
