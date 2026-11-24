@extends('layouts.customer')

@section('title', 'Buat akun')
@section('content')
    <section class="auth-wrap"><div class="container">
        <div class="auth-card">
            <span class="eyebrow">Mulai perjalananmu</span><h1>Buat akun baru.</h1><p class="text-muted small">Simpan detail booking dan pantau persiapannya di satu tempat.</p>
            <form method="POST" action="{{ route('register.store') }}">
                @csrf
                <div class="form-control"><label for="name">Nama lengkap</label><input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>@error('name')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="phone">Nomor HP / WhatsApp</label><input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" required>@error('phone')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="password">Kata sandi (minimal 8 karakter)</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>@error('password')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required></div>
                <label class="check-row" style="margin-bottom: 18px"><input type="checkbox" name="terms" value="1" required><span>Saya menyetujui <a style="text-decoration: underline" href="{{ route('cancellation-policy') }}">kebijakan pembatalan</a> dan ketentuan layanan.</span></label>
                <button class="button button-full" type="submit">Daftar</button>
            </form>
            <div class="auth-links"><span>Sudah punya akun?</span><a href="{{ route('login') }}">Masuk di sini</a></div>
        </div>
    </div></section>
@endsection
