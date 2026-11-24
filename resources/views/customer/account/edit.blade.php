@extends('layouts.customer')

@section('title', 'Profil saya')
@section('content')
    <section class="page-heading"><div class="container"><span class="eyebrow">Akun saya</span><h1>Profil & preferensi</h1><p>Pastikan detail kontakmu benar agar tim kami dapat menghubungi untuk persiapan acara.</p></div></section>
    <section class="section"><div class="container grid grid-2" style="align-items: start">
        <div class="content-card">
            <h2 style="font-size: 1.8rem">Informasi profil</h2>
            <form method="POST" action="{{ route('account.update') }}">
                @csrf @method('PUT')
                <div class="form-control"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>@error('name')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>@error('email')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="phone">Nomor HP / WhatsApp</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" autocomplete="tel" required>@error('phone')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="address">Alamat</label><textarea id="address" name="address" autocomplete="street-address">{{ old('address', $user->address) }}</textarea>@error('address')<span class="form-error">{{ $message }}</span>@enderror</div>
                <button class="button" type="submit">Simpan perubahan</button>
            </form>
        </div>
        <aside class="content-card">
            <span class="eyebrow">Perjalanan kalian</span><h2 style="font-size: 1.8rem">Satu langkah lebih dekat.</h2><p class="text-muted">Lihat status booking, tenggat pembayaran, dan detail acara kapan saja.</p>
            <a class="button button-outline button-full" href="{{ route('bookings.index') }}">Lihat riwayat booking</a>
            <form method="POST" action="{{ route('logout') }}" style="margin-top: 12px">@csrf<button class="button button-quiet button-full" type="submit">Keluar dari akun</button></form>
        </aside>
    </div></section>
@endsection
