@extends('layouts.hotel')
@section('main-class', 'main-availability')
@section('title', 'Cari Kamar')

@section('content')
@php
    $sebagaiAdmin = auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi');
    $pilihan = fn ($kunci) => (bool) ($data[$kunci] ?? false);
@endphp

<ol class="alur" aria-label="Langkah reservasi">
    <li class="aktif">Pilih tanggal &amp; tamu</li>
    <li class="{{ $hasil !== null ? 'aktif' : '' }}">Pilih kamar</li>
    <li>Masuk / daftar</li>
    <li>Data tamu &amp; konfirmasi</li>
    <li>Pembayaran</li>
</ol>

<div class="section-title">
    <span class="eyebrow">{{ config('hotel.nama') }}</span>
    <h1>Cari kamar</h1>
    <p>Pilih tanggal menginap, jumlah tamu, preferensi smoking, dan sarapan. Semua kamar sudah dilengkapi pemandangan; Anda belum perlu masuk untuk melihat harga.</p>
</div>

<form class="filters" method="GET" action="{{ route('katalog.tersedia') }}">
    <x-field name="tanggal_check_in" label="Check-in" type="date"
        :value="$data['tanggal_check_in'] ?? request('tanggal_check_in', today()->toDateString())"
        :min="today()->toDateString()" required />
    <x-field name="tanggal_check_out" label="Check-out" type="date"
        :value="$data['tanggal_check_out'] ?? request('tanggal_check_out', today()->addDay()->toDateString())"
        :min="today()->addDay()->toDateString()" required />
    <x-field name="jumlah_tamu" label="Jumlah tamu" type="number"
        :value="$data['jumlah_tamu'] ?? request('jumlah_tamu', 1)" min="1" max="1000" required />
    <x-field name="jumlah_kamar" label="Jumlah kamar" type="number"
        :value="$data['jumlah_kamar'] ?? request('jumlah_kamar', 1)" min="1" max="100" required />

    <x-field name="merokok" label="Preferensi kamar" type="select">
        <option value="0" @selected(! $pilihan('merokok'))>Non-smoking</option>
        <option value="1" @selected($pilihan('merokok'))>Smoking</option>
    </x-field>

    <x-field name="sarapan" label="Sarapan" type="select">
        <option value="0" @selected(! $pilihan('sarapan'))>Tanpa sarapan</option>
        <option value="1" @selected($pilihan('sarapan'))>Dengan sarapan</option>
    </x-field>


    <x-field name="tipe_kamar_id" label="Tipe kamar" type="select">
        <option value="">Semua tipe</option>
        @foreach ($tipeKamars as $tipe)
            <option value="{{ $tipe->id }}" @selected((string) $tipe->id === (string) ($data['tipe_kamar_id'] ?? request('tipe_kamar_id', '')))>{{ $tipe->nama_tipe }}</option>
        @endforeach
    </x-field>

    <button class="button button-gold" type="submit">Cari Kamar</button>
</form>

@if ($hasil !== null)
    <div class="spread section-heading">
    <h2>Kamar yang tersedia</h2>
    <span class="muted">
        {{ $malam }} malam ·
        {{ $data['jumlah_tamu'] }} tamu ·
        {{ $data['jumlah_kamar'] ?? 1 }} kamar dipilih
    </span>
    </div>

    <div class="room-grid {{ $hasil->count() === 1 ? 'room-grid-single' : '' }}">
    @forelse ($hasil as $item)
            <x-kartu-kamar :tipe="$item['tipe']">
                <p><span class="status status-success">Tersedia</span> <span class="muted">· {{ $item['sisa'] }} kamar tersisa</span></p>
                <p><strong>Total {{ $malam }} malam:</strong> Rp {{ number_format((float) $item['biaya']['total'], 0, ',', '.') }}</p>
                <p class="muted">
                    {{ $pilihan('merokok') ? 'Smoking' : 'Non-smoking' }}
                    · {{ $pilihan('sarapan') ? 'Dengan sarapan' : 'Tanpa sarapan' }}
                    · Pemandangan tersedia
                </p>

                @unless ($sebagaiAdmin)
                    <form method="GET" action="{{ route('reservasi.ringkasan') }}" class="stack">
                        <input type="hidden" name="tipe_kamar_id" value="{{ $item['tipe']->id }}">
                        <input type="hidden" name="tanggal_check_in" value="{{ $data['tanggal_check_in'] }}">
                        <input type="hidden" name="tanggal_check_out" value="{{ $data['tanggal_check_out'] }}">
                        <input type="hidden" name="jumlah_tamu" value="{{ $data['jumlah_tamu'] }}">
                        <input type="hidden" name="jumlah_kamar" value="{{ $data['jumlah_kamar'] ?? 1 }}">
                        <input type="hidden" name="merokok" value="{{ $pilihan('merokok') ? 1 : 0 }}">
                        <input type="hidden" name="sarapan" value="{{ $pilihan('sarapan') ? 1 : 0 }}">
                        <button class="button button-gold" type="submit">Pilih Kamar Ini</button>
                    </form>
                @endunless
            </x-kartu-kamar>
        @empty
            <p class="empty">Tidak ada kamar yang tersedia untuk tanggal dan jumlah tamu tersebut. Coba tanggal lain pada kalender di bawah.</p>
        @endforelse
    </div>
@endif


@if ($hasil === null)
    <section class="section">
        <div class="section-title">
            <span class="eyebrow">Kalender</span>
            <h2>Cari tanggal yang tersedia</h2>
        </div>

        <x-kalender-ketersediaan
            :tipe-kamars="$tipeKamars"
            :tipe-id="$data['tipe_kamar_id'] ?? request('tipe_kamar_id')"
        />
    </section>
@endif

@endsection