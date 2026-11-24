@extends('layouts.customer')

@section('title', 'Pembayaran DP')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Booking {{ $booking->booking_code }}</span><h1>Pembayaran DP</h1><p>Unggah bukti transfer untuk mengirim pembayaran kepada tim kami.</p></div></section>
    <section class="section"><div class="container grid grid-2" style="align-items: start">
        <div class="content-card">
            <span class="eyebrow">Transfer bank (simulasi)</span>
            <h2 style="font-size: 1.8rem">Informasi pembayaran</h2>
            <div class="payment-box">
                <span class="small text-muted">Bank BCA · a.n. DiNikahan Wedding</span>
                <span class="bank-number">123 456 7890</span>
                <span class="small text-muted">Nomor rekening contoh untuk simulasi. Jangan transfer ke rekening ini.</span>
            </div>
            <div class="booking-summary" style="margin-top: 15px">
                <div class="summary-row"><span>Paket</span><strong>{{ $booking->package->name }}</strong></div>
                <div class="summary-row"><span>Total paket</span><strong>Rp {{ number_format($booking->total_price, 0, ',', '.') }}</strong></div>
                <div class="summary-row total"><span>DP (30%)</span><strong>Rp {{ number_format($payment?->amount ?? 0, 0, ',', '.') }}</strong></div>
            </div>
            <p class="small text-muted" style="margin: 12px 0 0">Pembayaran dilakukan manual. Setelah bukti dikirim, tim akan melakukan verifikasi.</p>
        </div>
        <div class="content-card">
            <span class="eyebrow">Batas pembayaran 24 jam</span>
            <div class="countdown" data-countdown="{{ $booking->payment_deadline?->toIso8601String() }}">--:--:--</div>
            <p class="small text-muted">Jika waktu habis, booking kedaluwarsa otomatis dan tanggal kembali tersedia.</p>
            <form method="POST" action="{{ route('payments.upload', $booking) }}" enctype="multipart/form-data">
                @csrf
                <div class="form-control"><label for="proof">Bukti transfer (JPG, PNG, atau PDF; maks. 5 MB)</label><input id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.pdf" required>@error('proof')<span class="form-error">{{ $message }}</span>@enderror</div>
                <button class="button button-full" type="submit">Kirim bukti transfer</button>
            </form>
            <p class="small text-muted" style="margin-top: 14px">Salah memilih paket atau tanggal? <a href="{{ route('bookings.show', $booking) }}" style="text-decoration: underline">Kembali ke detail booking</a></p>
        </div>
    </div></section>
@endsection
