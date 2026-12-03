@extends('layouts.hotel')
@section('title', 'Masuk')
@section('content')
<div class="narrow panel auth-panel">
    <span class="eyebrow">{{ config('hotel.nama') }}</span>
    <h1>Masuk</h1>
    <form class="stack" method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="login" label="Email atau nomor HP" required autocomplete="username" :value="old('login', old('email'))" />
        <x-field name="password" label="Kata sandi" type="password" required autocomplete="current-password" />
        <label class="checkbox"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="button button-gold">Masuk</button>
    </form>
    <p>Belum punya akun? <a class="text-link" href="{{ route('register') }}">Daftar sebagai tamu</a></p>
</div>
@endsection