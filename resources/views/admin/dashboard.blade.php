@extends('layouts.hotel')

@section('title', 'Dashboard')

@section('content')

@php
    $rp = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
@endphp

<div class="admin-dashboard">
    <header class="admin-page-header dashboard-header">
        <div>
            <span class="eyebrow">ADMIN</span>
            <p class="admin-date">{{ config('hotel.nama') }} <span aria-hidden="true">·</span> {{ today()->format('d M Y') }}</p>
            <h1>Dashboard</h1>
            <p class="admin-page-description">Pendapatan, kondisi kamar, dan jumlah tamu hotel.</p>
        </div>
        <div class="dashboard-header-note">
            <span class="dashboard-note-label">LOGIN SEBAGAI</span>
            <strong>{{ auth()->user()->name }}</strong>
            <span>Admin</span>
        </div>
    </header>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">PENDAPATAN</span>
                <h2>Pendapatan</h2>
                <p class="muted">Hanya pembayaran yang sudah dicek resepsionis.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card">
                <span class="metric-label">Pendapatan hari ini</span>
                <strong>{{ $rp($pendapatan['hari_ini']) }}</strong>
                <span class="metric-footnote">Pembayaran valid hari ini</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Pendapatan bulan ini</span>
                <strong>{{ $rp($pendapatan['bulan_ini']) }}</strong>
                <span class="metric-footnote">Sejak awal bulan</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Total pembayaran valid</span>
                <strong>{{ $rp($pendapatan['total']) }}</strong>
                <span class="metric-footnote">Semua pembayaran valid</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Jumlah transaksi bulan ini</span>
                <strong>{{ $transaksiBulan }}</strong>
                <span class="metric-footnote">Pembayaran valid</span>
            </article>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">KAMAR</span>
                <h2>Kamar &amp; okupansi</h2>
                <p class="muted">Status semua kamar saat ini. Okupansi = kamar terisi dibagi kamar yang tidak sedang perawatan.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card"><span class="metric-label">Total kamar</span><strong>{{ $totalKamar }}</strong><span class="metric-footnote">Semua kamar</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Kosong</span><strong>{{ $statusKamar['tersedia'] }}</strong><span class="metric-footnote">Siap dipesan</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Terisi</span><strong>{{ $statusKamar['terisi'] }}</strong><span class="metric-footnote">Sedang ditempati tamu</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Dibersihkan</span><strong>{{ $statusKamar['dibersihkan'] }}</strong><span class="metric-footnote">Sedang dibersihkan</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Perawatan</span><strong>{{ $statusKamar['perawatan'] }}</strong><span class="metric-footnote">Tidak bisa dipesan</span></article>
            <article class="panel metric metric-card metric-card-highlight"><span class="metric-label">Okupansi</span><strong>{{ number_format($okupansi, 1, ',', '.') }}%</strong><span class="metric-footnote">Kamar terisi saat ini</span></article>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">HARI INI</span>
                <h2>Tamu hari ini</h2>
                <p class="muted">Check-in dan check-out dicatat oleh resepsionis.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card"><span class="metric-label">Check-in hari ini</span><strong>{{ $ringkas['check_in_hari_ini'] }}</strong><span class="metric-footnote">Tamu yang sudah check-in</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Check-out hari ini</span><strong>{{ $ringkas['check_out_hari_ini'] }}</strong><span class="metric-footnote">Tamu yang sudah check-out</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Sedang menginap</span><strong>{{ $ringkas['sedang_menginap'] }}</strong><span class="metric-footnote">Tamu yang masih di hotel</span></article>
        </div>
    </section>

    <section class="admin-section admin-analytics-grid">
        <article class="panel admin-chart-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">PENDAPATAN</span><h2>Pendapatan 7 hari terakhir</h2></div>
            </div>
            <div class="chart-7">
                @foreach ($grafik as $titik)
                    <div class="col">
                        <span class="chart-value">{{ $titik['nilai'] > 0 ? number_format($titik['nilai'] / 1000, 0, ',', '.') . 'rb' : '0' }}</span>
                        <i style="height: {{ round($titik['nilai'] / $maksGrafik * 100) }}%"></i>
                        <span class="muted chart-label">{{ $titik['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </article>

        <article class="panel admin-breakdown-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">RESERVASI</span><h2>Reservasi per status</h2></div>
            </div>
            @foreach ($statusReservasi as $status => $jumlah)
                <div class="bar-row">
                    <span>{{ \App\Models\Reservasi::LABEL_STATUS[$status] }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ round($jumlah / $maksStatusReservasi * 100) }}%"></span></span>
                    <b>{{ $jumlah }}</b>
                </div>
            @endforeach
        </article>
    </section>

    <section class="admin-section admin-analytics-grid">
        <article class="panel admin-breakdown-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">TAMBAHAN</span><h2>Sarapan &amp; smoking room bulan ini</h2></div>
            </div>
            <p class="muted stat-note">Dari {{ $jumlahBulan }} reservasi yang pembayarannya sudah dikonfirmasi bulan ini.</p>
            @foreach ($tambahan as $nama => $jumlah)
                <div class="bar-row">
                    <span>{{ $nama }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $jumlahBulan > 0 ? round($jumlah / $jumlahBulan * 100) : 0 }}%"></span></span>
                    <b>{{ $jumlah }}</b>
                </div>
            @endforeach
            <p class="admin-panel-total"><strong>Pendapatan sarapan (sudah dibayar):</strong> {{ $rp($pendapatanTambahan) }}</p>
        </article>

        <article class="panel admin-breakdown-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">KAMAR</span><h2>Pemesanan per tipe kamar</h2></div>
            </div>
            <p class="muted stat-note">Jumlah pesanan bulan ini.</p>
            @forelse ($perTipe as $tipe)
                <div class="bar-row">
                    <span>{{ $tipe->nama_tipe }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ round($tipe->dipesan / $maksTipe * 100) }}%"></span></span>
                    <b>{{ $tipe->dipesan }}</b>
                </div>
            @empty
                <p class="empty">Belum ada tipe kamar.</p>
            @endforelse
        </article>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div><span class="eyebrow">AKUN</span><h2>Pengguna</h2><p class="muted">Jumlah akun menurut perannya.</p></div>
        </div>
        <div class="metric-grid">
            @foreach ($pengguna as $peran => $jumlah)
                <article class="panel metric metric-card"><span class="metric-label">{{ $peran }}</span><strong>{{ $jumlah }}</strong><span class="metric-footnote">Akun</span></article>
            @endforeach
        </div>
    </section>
</div>
@endsection