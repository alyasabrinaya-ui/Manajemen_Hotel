@extends('layouts.hotel')
@section('title', 'Profil')
@section('content')
<h1>Profil</h1>
<div class="two-column">
    <section class="panel">
        <h2>Informasi akun</h2>
        <form class="stack" method="POST" action="{{ route('profil.update') }}">
            @csrf @method('PATCH')
            <x-field name="name" label="Nama lengkap" :value="$user->name" required />
            @role('tamu')
                <p class="hint">Isi email atau nomor HP (minimal salah satu, boleh keduanya).</p>
                <x-field name="email" label="Email" type="email" :value="$user->email" />
                <x-field name="no_hp" label="Nomor HP" type="tel" :value="$user->no_hp ?? $user->tamu?->no_hp" maxlength="20" placeholder="08xxxxxxxxxx" />
                <x-field name="no_identitas" label="Nomor identitas (NIK 16 digit)" :value="$user->tamu?->no_identitas" maxlength="16" inputmode="numeric" required />
                <x-field name="status_pernikahan" label="Status pernikahan" type="select" required>
                    <option value="">Pilih status</option>
                    @foreach (\App\Support\Kontak::STATUS_PERNIKAHAN as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(old('status_pernikahan', $user->tamu?->status_pernikahan) === $nilai)>{{ $label }}</option>
                    @endforeach
                </x-field>
            @else
                <x-field name="email" label="Email" type="email" :value="$user->email" required />
            @endrole
            <button class="button">Simpan profil</button>
        </form>
    </section>
    <section class="panel">
        <h2>Ubah kata sandi</h2>
        <form class="stack" method="POST" action="{{ route('profil.password') }}">
            @csrf @method('PUT')
            <x-field name="current_password" label="Kata sandi saat ini" type="password" autocomplete="current-password" required />
            <x-field name="password" label="Kata sandi baru" type="password" autocomplete="new-password" minlength="8" required />
            <x-field name="password_confirmation" label="Ulangi kata sandi baru" type="password" autocomplete="new-password" required />
            <button class="button">Simpan kata sandi</button>
        </form>
    </section>
</div>
@endsection