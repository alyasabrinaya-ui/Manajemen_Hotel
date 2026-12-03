@extends('layouts.hotel')
@section('title', 'Tambah akun staf')
@section('content')
<div class="panel form-panel">
    <h1>Tambah akun staf</h1>
    <p class="muted">Data ini digunakan untuk membuat akun awal. Setelah akun dibuat, nama, email, dan kata sandi hanya dapat diubah oleh pemilik akun melalui Profil.</p>
    <form class="stack" method="POST" action="{{ route('admin.staf.store') }}">
        @csrf
        <x-field name="name" label="Nama lengkap" required />
        <x-field name="email" label="Email" type="email" required />
        <x-field name="role" label="Peran" type="select" required>
            <option value="">Pilih peran</option>
            @foreach (['admin', 'resepsionis'] as $role)
                <option value="{{ $role }}" @selected(old('role') === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </x-field>
        <x-field name="password" label="Kata sandi (minimal 12 karakter)" type="password" minlength="12" autocomplete="new-password" required />
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" autocomplete="new-password" required />
        <div class="inline-group"><button class="button">Buat akun staf</button><a class="text-link" href="{{ route('admin.staf.index') }}">Kembali</a></div>
    </form>
</div>
@endsection
