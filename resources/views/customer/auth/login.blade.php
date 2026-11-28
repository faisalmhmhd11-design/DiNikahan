@extends('layouts.customer')

@section('title', 'Masuk')
@section('content')
    <section class="auth-wrap"><div class="container">
        <div class="auth-card">
            <span class="eyebrow">Selamat datang kembali</span><h1>Masuk ke akunmu.</h1><p class="text-muted small">Pelanggan dapat melanjutkan booking; akun vendor akan diarahkan ke dashboard untuk meninjau permintaan.</p>
            <form method="POST" action="{{ route('login.store') }}">
                @csrf
                <div class="form-control"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>@error('email')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" required>@error('password')<span class="form-error">{{ $message }}</span>@enderror</div>
                <label class="check-row" style="margin-bottom: 18px"><input type="checkbox" name="remember" value="1"><span>Ingat saya di perangkat ini</span></label>
                <button class="button button-full" type="submit">Masuk</button>
            </form>
            <div class="auth-links"><a href="{{ route('password.request') }}">Lupa kata sandi?</a><a href="{{ route('register') }}">Buat akun baru</a></div>
        </div>
    </div></section>
@endsection
