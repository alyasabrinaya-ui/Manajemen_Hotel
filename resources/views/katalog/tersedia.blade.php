@extends('layouts.hotel')
@section('main-class', 'main-availability')

@section('title', 'Cari Kamar')

@section('content')
@php
    $sebagaiAdmin = auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi');
    $adaTanggal = $hasil !== null;
    $fmt = fn ($t) => \Illuminate\Support\Carbon::parse($t)->locale('id')->translatedFormat('D, j M Y');
@endphp

<ol class="alur" aria-label="Langkah reservasi">
    <li class="{{ $adaTanggal ? '' : 'aktif' }}">Pilih tanggal</li>
    <li class="{{ $adaTanggal ? 'aktif' : '' }}">Pilih kamar</li>
    <li>Isi form &amp; pilihan</li>
    <li>Masuk / daftar</li>
    <li>Pembayaran</li>
</ol>

@if ($adaTanggal)
    <div class="ringkas-tanggal" id="hasil">
        <div>
            <span class="eyebrow">Tanggal menginap</span>
            <p>
                <strong>{{ $fmt($data['tanggal_check_in']) }}</strong>
                <span aria-hidden="true">→</span>
                <strong>{{ $fmt($data['tanggal_check_out']) }}</strong>
                <span class="muted">· {{ $malam }} malam</span>
            </p>
        </div>
        <a class="aruna-action aruna-action--navy aruna-action--compact"
   href="{{ route('katalog.tersedia', array_filter(['tipe_kamar_id' => $data['tipe_kamar_id'] ?? null])) }}">
    Ubah tanggal <span aria-hidden="true">→</span>
    </a>
    </div>

    <div class="spread section-heading">
        <h2>Kamar yang tersedia</h2>
        <span class="muted">{{ $hasil->count() }} tipe tersedia</span>
    </div>

    <div class="room-grid">
        @forelse ($hasil as $item)
            <x-kartu-kamar :tipe="$item['tipe']">
                <p><span class="status status-success">Tersedia</span> <span class="muted">· {{ $item['sisa'] }} kamar tersisa</span></p>
                <p><strong>Mulai Rp {{ number_format((float) $item['biaya']['total'], 0, ',', '.') }}</strong> <span class="muted">untuk {{ $malam }} malam</span></p>
                <p class="muted">Sarapan &amp; preferensi smoking dipilih di form reservasi.</p>

                @unless ($sebagaiAdmin)
                    <form method="GET" action="{{ route('reservasi.ringkasan') }}" class="stack">
                        <input type="hidden" name="tipe_kamar_id" value="{{ $item['tipe']->id }}">
                        <input type="hidden" name="tanggal_check_in" value="{{ $data['tanggal_check_in'] }}">
                        <input type="hidden" name="tanggal_check_out" value="{{ $data['tanggal_check_out'] }}">
                        @if (isset($data['jumlah_tamu']))
                            <input type="hidden" name="jumlah_tamu" value="{{ $data['jumlah_tamu'] }}">
                        @endif
                        <input type="hidden" name="jumlah_kamar" value="{{ $data['jumlah_kamar'] ?? 1 }}">
                        <button class="aruna-action aruna-action--gold aruna-action--full"
                            type="submit">
                        Pilih kamar ini <span aria-hidden="true">→</span>
                    </button>
                    </form>
                @endunless
            </x-kartu-kamar>
        @empty
            <p class="empty">Tidak ada kamar yang tersedia untuk tanggal tersebut. Coba tanggal lain.</p>
        @endforelse
    </div>
@else
    <div class="section-title">
        <span class="eyebrow">{{ config('hotel.nama') }}</span>
        <h1>Cari kamar</h1>
        <p>Klik tanggal check-in, lalu tanggal check-out pada kalender. Kamar yang tersedia langsung ditampilkan. Anda belum perlu masuk.</p>
    </div>
@endif

@unless ($adaTanggal)
<section class="section">
    <x-kalender-ketersediaan :tipe-kamars="$tipeKamars" :tipe-id="request('tipe_kamar_id')" />
</section>
@endunless
@endsection