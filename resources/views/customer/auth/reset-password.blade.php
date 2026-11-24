@extends('layouts.customer')

@section('title', 'Atur ulang kata sandi')
@section('content')
    <section class="auth-wrap"><div class="container">
        <div class="auth-card">
            <span class="eyebrow">Keamanan akun</span><h1>Buat kata sandi baru.</h1>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-control"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>@error('email')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="password">Kata sandi baru</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>@error('password')<span class="form-error">{{ $message }}</span>@enderror</div>
                <div class="form-control"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
                <button class="button button-full" type="submit">Simpan kata sandi baru</button>
            </form>
        </div>
    </div></section>
@endsection
