@extends('layouts.hotel')
@section('title', 'Beranda')
@section('main-class', 'main-wide')
@section('content')
@php $sebagaiAdmin = auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi'); @endphp

<section class="hero-lux">
    <img src="{{ asset('images/hero.jpg') }}" alt="Area penginapan {{ config('hotel.nama') }}" fetchpriority="high" width="1500" height="1500">
    <div class="hero-lux-copy">
        <span class="eyebrow">{{ config('hotel.nama') }}</span>
        <h1>Singgah Nyaman, Serasa di Rumah.</h1>
        <p>Temukan kamar yang nyaman untuk beristirahat, lihat ketersediaan, lalu pesan dengan mudah.</p>
        <a class="button button-gold button-large" href="#kalender">Lihat Kalender Ketersediaan</a>
    </div>
</section>

@unless ($sebagaiAdmin)
<form class="search-bar" method="GET" action="{{ route('katalog.tersedia') }}">
    <x-field name="tanggal_check_in" label="Check-in" type="date" :value="today()->toDateString()" :min="today()->toDateString()" required />
    <x-field name="tanggal_check_out" label="Check-out" type="date" :value="today()->addDay()->toDateString()" :min="today()->addDay()->toDateString()" required />
    <x-field name="jumlah_tamu" label="Jumlah tamu" type="number" value="2" min="1" max="1000" required />
    <x-field
            name="jumlah_kamar"
            label="Jumlah kamar"
            type="number"
            :value="request('jumlah_kamar', 1)"
            min="1"
            max="100"
            required
        />
    <x-field name="tipe_kamar_id" label="Tipe kamar" type="select">
        <option value="">Semua tipe</option>
        @foreach ($daftarTipe as $tipe)
            <option value="{{ $tipe->id }}">{{ $tipe->nama_tipe }}</option>
        @endforeach
    </x-field>
    <button class="button button-gold button-large">Cari Kamar</button>
</form>
@endunless

<section class="section" id="katalog">
    <div class="section-title">
        <span class="eyebrow">Kamar &amp; Suite</span>
        <h2>Pilihan kamar kami</h2>
        <p>Setiap tipe kamar dirancang untuk kenyamanan, dari kamar ringkas hingga suite keluarga.</p>
    </div>
    <form class="filters" method="GET" action="{{ route('home') }}#katalog">
        <x-field name="tipe_kamar_id" label="Tipe kamar" type="select">
            <option value="">Semua tipe</option>
            @foreach ($daftarTipe as $tipe)
                <option value="{{ $tipe->id }}" @selected((string) $tipe->id === request('tipe_kamar_id'))>{{ $tipe->nama_tipe }}</option>
            @endforeach
        </x-field>
        <x-field name="harga_min" label="Harga minimum (Rp)" type="number" :value="request('harga_min')" min="0" placeholder="Tanpa minimum" />
        <x-field name="harga_max" label="Harga maksimum (Rp)" type="number" :value="request('harga_max')" min="0" placeholder="Tanpa maksimum" />
        <x-field name="kapasitas" label="Jumlah tamu" type="number" :value="request('kapasitas')" min="1" placeholder="Semua kapasitas" />
        <button class="button">Terapkan</button>
    </form>
    <div class="room-grid">
        @forelse ($tipeKamars as $tipe)
            <x-kartu-kamar :tipe="$tipe"><p class="amenities">{{ $tipe->fasilitas }}</p></x-kartu-kamar>
        @empty
            <p class="empty">Tidak ada tipe kamar untuk filter tersebut.</p>
        @endforelse
    </div>
    {{ $tipeKamars->fragment('katalog')->links() }}
</section>

<section class="section" id="kalender">
    <div class="section-title">
        <span class="eyebrow">Ketersediaan</span>
        <h2>Kalender ketersediaan kamar</h2>
        <p>Pilih tipe kamar, telusuri bulan, lalu klik tanggal untuk melihat jumlah kamar yang tersedia.</p>
    </div>
    <x-kalender-ketersediaan :tipe-kamars="$daftarTipe" />
</section>

<section class="section">
    <div class="section-title">
        <span class="eyebrow">Cara memesan</span>
        <h2>Pemesanan yang sederhana</h2>
    </div>
    <ol class="alur">
        <li>Lihat kamar &amp; kalender</li>
        <li>Pilih tanggal &amp; tamu</li>
        <li>Pilih kamar</li>
        <li>Masuk / daftar</li>
        <li>Konfirmasi &amp; bayar</li>
        <li>Unggah bukti bayar</li>
        <li>Check-in</li>
    </ol>
</section>
@endsection