@extends('layouts.customer')

@section('title', 'Lupa kata sandi')
@section('content')
    <section class="auth-wrap"><div class="container">
        <div class="auth-card">
            <span class="eyebrow">Pemulihan akun</span><h1>Lupa kata sandi?</h1><p class="text-muted small">Masukkan email akunmu. Jika terdaftar, kami akan mengirim tautan untuk mengatur ulang kata sandi.</p>
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="form-control"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>@error('email')<span class="form-error">{{ $message }}</span>@enderror</div>
                <button class="button button-full" type="submit">Kirim tautan reset</button>
            </form>
            <div class="auth-links"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></div>
        </div>
    </div></section>
@endsection
