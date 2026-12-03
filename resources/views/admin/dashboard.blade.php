@extends('layouts.hotel')

@section('title', 'Dashboard')

@section('content')

@php
    $rp = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
@endphp

<div class="admin-dashboard">
    <header class="admin-page-header dashboard-header">
        <div>
            <span class="eyebrow">RINGKASAN OPERASIONAL</span>
            <p class="admin-date">{{ config('hotel.nama') }} <span aria-hidden="true">·</span> {{ today()->format('d M Y') }}</p>
            <h1>Dashboard Hotel</h1>
            <p class="admin-page-description">Pantau pendapatan, kondisi kamar, aktivitas menginap, dan performa hotel dalam satu tampilan.</p>
        </div>
        <div class="dashboard-header-note">
            <span class="dashboard-note-label">PANEL ADMINISTRASI</span>
            <strong>{{ config('hotel.nama') }}</strong>
            <span>Ikhtisar kinerja hotel</span>
        </div>
    </header>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">KEUANGAN</span>
                <h2>Pendapatan</h2>
                <p class="muted">Dihitung dari pembayaran yang sudah dikonfirmasi resepsionis.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card">
                <span class="metric-label">Pendapatan hari ini</span>
                <strong>{{ $rp($pendapatan['hari_ini']) }}</strong>
                <span class="metric-footnote">Pembayaran terverifikasi hari ini</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Pendapatan bulan ini</span>
                <strong>{{ $rp($pendapatan['bulan_ini']) }}</strong>
                <span class="metric-footnote">Akumulasi bulan berjalan</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Total pembayaran valid</span>
                <strong>{{ $rp($pendapatan['total']) }}</strong>
                <span class="metric-footnote">Seluruh pembayaran terkonfirmasi</span>
            </article>
            <article class="panel metric metric-card">
                <span class="metric-label">Transaksi valid bulan ini</span>
                <strong>{{ $transaksiBulan }}</strong>
                <span class="metric-footnote">Transaksi terverifikasi</span>
            </article>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">INVENTARIS</span>
                <h2>Kamar &amp; okupansi</h2>
                <p class="muted">Ringkasan kondisi seluruh kamar hotel.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card"><span class="metric-label">Total kamar</span><strong>{{ $totalKamar }}</strong><span class="metric-footnote">Seluruh inventaris kamar</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Tersedia</span><strong>{{ $statusKamar['tersedia'] }}</strong><span class="metric-footnote">Siap menerima tamu</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Terisi</span><strong>{{ $statusKamar['terisi'] }}</strong><span class="metric-footnote">Dipesan atau sedang dipakai</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Dibersihkan</span><strong>{{ $statusKamar['dibersihkan'] }}</strong><span class="metric-footnote">Dalam proses housekeeping</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Perawatan</span><strong>{{ $statusKamar['perawatan'] }}</strong><span class="metric-footnote">Tidak tersedia untuk dipesan</span></article>
            <article class="panel metric metric-card metric-card-highlight"><span class="metric-label">Okupansi</span><strong>{{ number_format($okupansi, 1, ',', '.') }}%</strong><span class="metric-footnote">Persentase kamar terisi</span></article>
        </div>
    </section>

    <section class="admin-section">
        <div class="admin-section-heading">
            <div>
                <span class="eyebrow">AKTIVITAS HARIAN</span>
                <h2>Aktivitas menginap</h2>
                <p class="muted">Statistik harian. Penerimaan, verifikasi pembayaran, check-in, dan check-out ditangani resepsionis.</p>
            </div>
        </div>
        <div class="metric-grid">
            <article class="panel metric metric-card"><span class="metric-label">Check-in tercatat hari ini</span><strong>{{ $ringkas['check_in_hari_ini'] }}</strong><span class="metric-footnote">Kedatangan terjadwal hari ini</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Check-out tercatat hari ini</span><strong>{{ $ringkas['check_out_hari_ini'] }}</strong><span class="metric-footnote">Keberangkatan hari ini</span></article>
            <article class="panel metric metric-card"><span class="metric-label">Sedang menginap</span><strong>{{ $ringkas['sedang_menginap'] }}</strong><span class="metric-footnote">Tamu yang masih berada di hotel</span></article>
        </div>
    </section>

    <section class="admin-section admin-analytics-grid">
        <article class="panel admin-chart-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">TREN KEUANGAN</span><h2>Pendapatan 7 hari terakhir</h2></div>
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
                <div><span class="eyebrow">STATUS</span><h2>Reservasi per status</h2></div>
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
                <div><span class="eyebrow">LAYANAN</span><h2>Layanan tambahan bulan ini</h2></div>
            </div>
            <p class="muted stat-note">Dari {{ $jumlahBulan }} reservasi (tidak termasuk yang dibatalkan atau kedaluwarsa).</p>
            @foreach ($tambahan as $nama => $jumlah)
                <div class="bar-row">
                    <span>{{ $nama }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ $jumlahBulan > 0 ? round($jumlah / $jumlahBulan * 100) : 0 }}%"></span></span>
                    <b>{{ $jumlah }}</b>
                </div>
            @endforeach
            <p class="admin-panel-total"><strong>Pendapatan tambahan:</strong> {{ $rp($pendapatanTambahan) }}</p>
        </article>

        <article class="panel admin-breakdown-panel">
            <div class="panel-heading">
                <div><span class="eyebrow">PREFERENSI TAMU</span><h2>Pemesanan per tipe kamar</h2></div>
            </div>
            <p class="muted stat-note">Jumlah pemesanan pada bulan ini.</p>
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
            <div><span class="eyebrow">AKUN</span><h2>Pengguna</h2><p class="muted">Ringkasan jumlah pengguna berdasarkan peran.</p></div>
        </div>
        <div class="metric-grid">
            @foreach ($pengguna as $peran => $jumlah)
                <article class="panel metric metric-card"><span class="metric-label">{{ $peran }}</span><strong>{{ $jumlah }}</strong><span class="metric-footnote">Akun terdaftar</span></article>
            @endforeach
        </div>
    </section>
</div>
@endsection
