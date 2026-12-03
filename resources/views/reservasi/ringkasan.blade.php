@extends('layouts.hotel')

@section('title', 'Ringkasan Reservasi')

@section('content')

@php
    $rupiah = fn ($nilai) =>
        'Rp ' . number_format((float) $nilai, 0, ',', '.');

    $checkIn = \Carbon\Carbon::parse($data['tanggal_check_in']);
    $checkOut = \Carbon\Carbon::parse($data['tanggal_check_out']);

    $bank = [
        'name' => \App\Models\Pengaturan::ambil('bank_nama'),
        'account' => \App\Models\Pengaturan::ambil('bank_rekening'),
        'holder' => \App\Models\Pengaturan::ambil('bank_pemilik'),
    ];
    $menitBayar = \App\Models\Pengaturan::angka('batas_bayar_menit');
    $tamuSaya = auth()->user()?->tamu;
    $pengguna = auth()->user();
@endphp

<div class="checkout-page">

    <div class="checkout-heading">
        <span class="eyebrow">{{ config('hotel.nama') }}</span>
        <h1>Konfirmasi Reservasi</h1>
        <p>Selesaikan pemesanan kamar Anda dengan mudah dan aman.</p>
    </div>

    <div class="checkout-layout">

        {{-- FORM PEMESANAN --}}
        <div class="checkout-main">

            <form action="{{ route('reservasi.konfirmasi') }}"
                  method="POST">

                @csrf

                <input type="hidden" name="tipe_kamar_id"
                       value="{{ $tipe->id }}">

                <input type="hidden" name="tanggal_check_in"
                       value="{{ $data['tanggal_check_in'] }}">

                <input type="hidden" name="tanggal_check_out"
                       value="{{ $data['tanggal_check_out'] }}">

                <input type="hidden" name="jumlah_kamar"
                       value="{{ $jumlahKamar }}">

                <input type="hidden" name="jumlah_tamu"
                       value="{{ $jumlahTamu }}">

                <input type="hidden" name="sarapan"
                       value="{{ $sarapan ? 1 : 0 }}">

                <input type="hidden" name="merokok"
                       value="{{ $merokok ? 1 : 0 }}">


                {{-- INFORMASI MENGINAP --}}
                <section class="checkout-card">

                    <div class="checkout-section-title">
                        <span class="checkout-icon">01</span>
                        <div>
                            <h2>Informasi Menginap</h2>
                            <p>Detail tanggal pemesanan kamar.</p>
                        </div>
                    </div>

                    <div class="checkout-info-grid">

                        <div>
                            <span>Check-in</span>
                            <strong>{{ $checkIn->format('d F Y') }}</strong>
                        </div>

                        <div>
                            <span>Check-out</span>
                            <strong>{{ $checkOut->format('d F Y') }}</strong>
                        </div>

                        <div>
                            <span>Lama Menginap</span>
                            <strong>{{ $malam }} malam</strong>
                        </div>

                        <div>
                            <span>Jumlah Tamu</span>
                            <strong>{{ $jumlahTamu }} orang</strong>
                        </div>

                    </div>

                </section>

                {{-- INFORMASI KAMAR --}}
                <section class="checkout-card">

                    <div class="checkout-section-title">
                        <span class="checkout-icon">02</span>
                        <div>
                            <h2>Informasi Kamar</h2>
                            <p>Detail kamar yang Anda pesan.</p>
                        </div>
                    </div>

                    <div class="checkout-room">

                        <div>
                            <span>Tipe Kamar</span>
                            <h3>{{ $tipe->nama_tipe }}</h3>
                            <p>Kapasitas {{ $tipe->kapasitas }} orang per kamar</p>
                        </div>

                        <div class="checkout-room-count">
                            <strong>{{ $jumlahKamar }}</strong>
                            <span>Kamar</span>
                        </div>

                    </div>

                    <div class="checkout-info-grid">

                        <div>
                            <span>Sarapan</span>
                            <strong>{{ $sarapan ? 'Termasuk' : 'Tidak' }}</strong>
                        </div>

                        <div>
                            <span>Preferensi Merokok</span>
                            <strong>{{ $merokok ? 'Ya' : 'Tidak' }}</strong>
                        </div>

                        <div>
                            <span>Pemandangan</span>
                            <strong>Termasuk</strong>
                        </div>

                    </div>

                </section>

                {{-- INFORMASI TAMU --}}
                @guest
                <section class="checkout-card">
                    <div class="checkout-section-title">
                        <span class="checkout-icon">03</span>
                        <div>
                            <h2>Masuk atau daftar</h2>
                            <p>Langkah berikutnya: lengkapi data tamu setelah masuk.</p>
                        </div>
                    </div>
                    <div class="login-prompt">
                        <p>Kamar dan harga di atas belum dikunci. Masuk atau daftar untuk mengisi data tamu dan mengonfirmasi reservasi. Anda akan kembali ke halaman ini otomatis.</p>
                        <div class="inline-group">
                            <a class="button button-gold" href="{{ route('login') }}">Masuk</a>
                            <a class="button button-outline" href="{{ route('register') }}">Daftar akun baru</a>
                        </div>
                    </div>
                </section>
                @endguest

                @auth
                <section class="checkout-card">
                    <div class="checkout-section-title">
                        <span class="checkout-icon">03</span>
                        <div>
                            <h2>Informasi Tamu</h2>
                            <p>Lengkapi informasi pemesan. Isi email atau nomor HP (minimal salah satu).</p>
                        </div>
                    </div>

                    <div class="checkout-form-grid">
                        <label>
                            Nama Lengkap
                            <input type="text" name="nama" value="{{ old('nama', $tamuSaya?->nama ?? $pengguna->name) }}" placeholder="Nama lengkap" maxlength="255" required>
                            @error('nama')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Email (opsional jika nomor HP diisi)
                            <input type="email" name="email" value="{{ old('email', $tamuSaya?->email ?? $pengguna->email) }}" placeholder="Email aktif">
                            @error('email')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Nomor HP (opsional jika email diisi)
                            <input type="tel" name="no_hp" value="{{ old('no_hp', $tamuSaya?->no_hp ?? $pengguna->no_hp) }}" placeholder="08xxxxxxxxxx" maxlength="20">
                            @error('no_hp')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Nomor Identitas (NIK)
                            <input type="text" name="no_identitas" value="{{ old('no_identitas', $tamuSaya?->no_identitas) }}" placeholder="16 digit NIK" maxlength="16" inputmode="numeric" required>
                            @error('no_identitas')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Status Pernikahan
                            <select name="status_pernikahan" required>
                                <option value="">Pilih status</option>
                                @foreach (\App\Support\Kontak::STATUS_PERNIKAHAN as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('status_pernikahan', $tamuSaya?->status_pernikahan) === $nilai)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status_pernikahan')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>

                    <label class="checkout-textarea">
                        Permintaan Khusus (Opsional)
                        <textarea name="permintaan_khusus" rows="4" maxlength="2000" placeholder="Tuliskan permintaan khusus...">{{ old('permintaan_khusus') }}</textarea>
                    </label>
                </section>
                @endauth

                @auth
                {{-- METODE PEMBAYARAN --}}
                <section class="checkout-card">

                    <div class="checkout-section-title">
                        <span class="checkout-icon">04</span>
                        <div>
                            <h2>Metode Pembayaran</h2>
                            <p>Pilih metode pembayaran reservasi.</p>
                        </div>
                    </div>

                    <label class="transfer-option">

                        <input type="radio"
                               name="metode_pembayaran"
                               value="transfer"
                               checked
                               disabled>

                        <div class="transfer-option-content">

                            <div class="transfer-bank-icon">▤</div>

                            <div>
                                <strong>Transfer Bank</strong>
                                <p>Transfer melalui rekening bank hotel.</p>
                            </div>

                        </div>

                        <span class="selected-badge">Dipilih ✓</span>

                    </label>

                    <div class="bank-information">

                        <div class="bank-information-heading">
                            <div>
                                <span class="eyebrow">PEMBAYARAN RESMI</span>
                                <h3>Rekening Tujuan</h3>
                            </div>

                            <span class="bank-label">BANK</span>
                        </div>

                        <div class="bank-detail">

                            <span>Nama Bank</span>

                            <strong>
                                {{ $bank['name'] ?: 'Belum dikonfigurasi' }}
                            </strong>

                        </div>

                        <div class="bank-detail">

                            <span>Nomor Rekening</span>

                            <strong class="bank-account-number">
                                {{ $bank['account'] ?: 'Belum dikonfigurasi' }}
                            </strong>

                        </div>

                        <div class="bank-detail">

                            <span>Atas Nama</span>

                            <strong>
                                {{ $bank['holder'] ?: 'Belum dikonfigurasi' }}
                            </strong>

                        </div>

                        <div class="transfer-instruction">
                            <strong>Petunjuk Pembayaran</strong>

                            <ol>
                                <li>Konfirmasi reservasi. Batas waktu pembayaran: {{ $menitBayar >= 60 ? floor($menitBayar / 60).' jam'.($menitBayar % 60 ? ' '.($menitBayar % 60).' menit' : '') : $menitBayar.' menit' }}.</li>
                                <li>Transfer sesuai total pembayaran.</li>
                                <li>Buka halaman Detail Reservasi.</li>
                                <li>Upload bukti transfer untuk diverifikasi.</li>
                            </ol>
                        </div>

                    </div>

                    <div class="payment-security-note">
                        <span>ⓘ</span>
                        <p>
                            Reservasi akan berstatus menunggu pembayaran. Jika bukti transfer belum
                            dikirim sampai batas waktu, reservasi kedaluwarsa otomatis dan kamar
                            dilepas kembali. Setelah bukti dikirim, resepsionis akan memeriksanya.
                        </p>
                    </div>

                </section>

                <button type="submit" class="checkout-submit">
                    Konfirmasi Reservasi →
                </button>
                @endauth

            </form>

        </div>

        {{-- RINGKASAN HARGA --}}
        <aside class="checkout-sidebar">

            <div class="checkout-price-card">

                <span class="eyebrow">{{ config('hotel.nama') }}</span>

                <h2>Ringkasan Biaya</h2>

                <div class="price-detail">
                    <span>Tipe Kamar</span>
                    <strong>{{ $tipe->nama_tipe }}</strong>
                </div>

                <div class="price-detail">
                    <span>Jumlah Kamar</span>
                    <strong>{{ $jumlahKamar }} kamar</strong>
                </div>

                <div class="price-detail">
                    <span>Lama Menginap</span>
                    <strong>{{ $malam }} malam</strong>
                </div>

                <hr>

                <div class="price-detail">
                    <span>Biaya Kamar</span>
                    <strong>{{ $rupiah($biaya['kamar']) }}</strong>
                </div>

                <div class="price-detail">
                    <span>Biaya Sarapan</span>
                    <strong>{{ $rupiah($biaya['sarapan']) }}</strong>
                </div>


                <div class="checkout-total">

                    <span>Total Pembayaran</span>

                    <strong>{{ $rupiah($biaya['total']) }}</strong>

                </div>

                <div class="checkout-payment-method">
                    <span>Metode Pembayaran</span>
                    <strong>Transfer Bank</strong>
                </div>

                <div class="checkout-sidebar-note">
                    Pembayaran dilakukan setelah reservasi berhasil dibuat.
                    Jangan lupa mengirim bukti transfer.
                </div>

            </div>

        </aside>

    </div>

</div>

@endsection