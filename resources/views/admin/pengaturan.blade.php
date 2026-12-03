@extends('layouts.hotel')
@section('title', 'Pengaturan hotel')
@section('content')

<div class="admin-settings">
    <header class="admin-page-header">
        <div>
            <span class="eyebrow">KONFIGURASI HOTEL</span>
            <h1>Pengaturan hotel</h1>
            <p class="admin-page-description">Kelola ketentuan menginap, biaya tambahan, batas waktu pembayaran, dan rekening tujuan transfer.</p>
        </div>
    </header>

    <form class="admin-settings-form" method="POST" action="{{ route('admin.pengaturan.update') }}">
        @csrf
        @method('PUT')

        <section class="settings-section settings-section--stay">
            <div class="settings-section-heading">
                <span class="settings-index">01</span>
                <div>
                    <h2>Ketentuan menginap</h2>
                    <p>Atur jam kedatangan, keberangkatan, dan durasi maksimal reservasi.</p>
                </div>
            </div>
            <div class="settings-section-content">
                <div class="form-grid">
                    <x-field name="jam_check_in" label="Jam check-in (HH:MM)" type="time" :value="$nilai['jam_check_in']" required />
                    <x-field name="jam_check_out" label="Jam check-out (HH:MM)" type="time" :value="$nilai['jam_check_out']" required />
                    <x-field name="maks_malam" label="Lama menginap maksimal (malam)" type="number" :value="$nilai['maks_malam']" min="1" max="365" required />
                </div>
            </div>
        </section>

        <section class="settings-section settings-section--breakfast">
            <div class="settings-section-heading">
                <span class="settings-index">02</span>
                <div>
                    <h2>Biaya tambahan</h2>
                    <p>Biaya sarapan dihitung per kamar untuk setiap malam menginap.</p>
                </div>
            </div>
            <div class="settings-section-content">
                <div class="form-grid">
                    <x-field name="sarapan_per_malam" label="Biaya sarapan per kamar per malam (Rp)" type="number" :value="$nilai['sarapan_per_malam']" min="0" required />
                </div>
            </div>
        </section>

        <section class="settings-section settings-section--payment">
            <div class="settings-section-heading">
                <span class="settings-index">03</span>
                <div>
                    <h2>Batas waktu pembayaran</h2>
                    <p>Tentukan batas pembayaran awal dan waktu pembayaran ulang setelah bukti ditolak.</p>
                </div>
            </div>
            <div class="settings-section-content">
                <div class="form-grid">
                    <x-field name="batas_bayar_menit" label="Sejak reservasi dibuat (menit)" type="number" :value="$nilai['batas_bayar_menit']" min="5" max="10080" required />
                    <x-field name="batas_bayar_ulang_menit" label="Setelah bukti ditolak (menit)" type="number" :value="$nilai['batas_bayar_ulang_menit']" min="5" max="10080" required />
                </div>
                <p class="hint settings-hint">Reservasi yang melewati batas ini tanpa bukti bayar akan kedaluwarsa otomatis dan kamarnya tersedia kembali.</p>
            </div>
        </section>

        <section class="settings-section settings-section--bank">
            <div class="settings-section-heading">
                <span class="settings-index">04</span>
                <div>
                    <h2>Rekening tujuan transfer</h2>
                    <p>Informasi rekening yang ditampilkan kepada tamu saat melakukan pembayaran.</p>
                </div>
            </div>
            <div class="settings-section-content">
                <div class="form-grid">
                    <x-field name="bank_nama" label="Nama bank" :value="$nilai['bank_nama']" maxlength="100" />
                    <x-field name="bank_rekening" label="Nomor rekening" :value="$nilai['bank_rekening']" maxlength="50" />
                    <x-field name="bank_pemilik" label="Atas nama" :value="$nilai['bank_pemilik']" maxlength="150" />
                </div>
            </div>
        </section>

        <div class="settings-actions">
            <span class="muted">Pastikan data sudah benar sebelum menyimpan.</span>
            <button class="button" type="submit">Simpan pengaturan</button>
        </div>
    </form>
</div>
@endsection
