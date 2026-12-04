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

            <form action="{{ auth()->check() ? route('reservasi.konfirmasi') : route('reservasi.masuk') }}"
                  method="{{ auth()->check() ? 'POST' : 'GET' }}"
                  data-ringkasan
                  data-endpoint="{{ route('reservasi.hitung') }}"
                  data-harga-sarapan="{{ $hargaSarapan }}">

                @auth
                    @csrf
                @endauth

                <input type="hidden" name="tipe_kamar_id" value="{{ $tipe->id }}">

                {{-- INFORMASI MENGINAP --}}
                <section class="checkout-card">

                    <div class="checkout-section-title">
                        <span class="checkout-icon">01</span>
                        <div>
                            <h2>Informasi Menginap</h2>
                            <p>Atur tanggal dan jumlah. Harga ikut diperbarui otomatis.</p>
                        </div>
                    </div>

                    <div class="checkout-form-grid">
                        <label>
                            Check-in
                            <input type="date" name="tanggal_check_in" value="{{ $data['tanggal_check_in'] }}" min="{{ today()->toDateString() }}" required>
                            @error('tanggal_check_in')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Check-out
                            <input type="date" name="tanggal_check_out" value="{{ $data['tanggal_check_out'] }}" min="{{ $checkIn->copy()->addDay()->toDateString() }}" required>
                            @error('tanggal_check_out')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Jumlah Tamu
                            <input type="number" name="jumlah_tamu" value="{{ $jumlahTamu }}" min="1" max="1000" required>
                            @error('jumlah_tamu')<small class="field-error">{{ $message }}</small>@enderror
                        </label>

                        <label>
                            Jumlah Kamar
                            <input type="number" name="jumlah_kamar" value="{{ $jumlahKamar }}" min="1" max="100" required>
                            @error('jumlah_kamar')<small class="field-error">{{ $message }}</small>@enderror
                        </label>
                    </div>

                    <p class="checkout-inline-note">
                        Lama menginap: <strong data-out="malam">{{ $malam }} malam</strong>
                        (maksimal {{ $maksMalam }} malam).
                    </p>

                </section>

                {{-- INFORMASI KAMAR & PILIHAN TAMBAHAN --}}
                <section class="checkout-card">

                    <div class="checkout-section-title">
                        <span class="checkout-icon">02</span>
                        <div>
                            <h2>Kamar &amp; Pilihan Tambahan</h2>
                            <p>Pilih sarapan dan preferensi kamar untuk reservasi ini.</p>
                        </div>
                    </div>

                    <div class="checkout-room">

                        <div>
                            <span>Tipe Kamar</span>
                            <h3>{{ $tipe->nama_tipe }}</h3>
                            <p>Kapasitas {{ $tipe->kapasitas }} orang per kamar · Pemandangan: {{ $tipe->pemandangan ?: 'Standar' }}</p>
                        </div>

                        <div class="checkout-room-count">
                            <strong data-out="kamar-angka">{{ $jumlahKamar }}</strong>
                            <span>Kamar</span>
                        </div>

                    </div>

                    <fieldset class="opsi-group">
                        <legend>Sarapan</legend>
                        <label class="opsi-kartu">
                            <input type="radio" name="sarapan" value="0" @checked(! $sarapan)>
                            <span class="opsi-isi"><strong>Tanpa sarapan</strong><small>Tidak ada biaya tambahan</small></span>
                        </label>
                        <label class="opsi-kartu">
                            <input type="radio" name="sarapan" value="1" @checked($sarapan)>
                            <span class="opsi-isi"><strong>Dengan sarapan</strong><small>+ {{ $rupiah($hargaSarapan) }} / kamar / malam</small></span>
                        </label>
                    </fieldset>

                    <fieldset class="opsi-group">
                        <legend>Preferensi kamar</legend>
                        <label class="opsi-kartu">
                            <input type="radio" name="merokok" value="0" @checked(! $merokok)>
                            <span class="opsi-isi"><strong>Non-smoking</strong><small data-sisa="0">{{ $sisaNon }} kamar tersisa</small></span>
                        </label>
                        <label class="opsi-kartu">
                            <input type="radio" name="merokok" value="1" @checked($merokok)>
                            <span class="opsi-isi"><strong>Smoking</strong><small data-sisa="1">{{ $sisaSmoking }} kamar tersisa</small></span>
                        </label>
                    </fieldset>

                    <div class="checkout-alert" data-pesan role="alert" @if (! $pesan) hidden @endif>{{ $pesan }}</div>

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
                        <p>Pilihan tanggal, sarapan, dan preferensi kamar di atas akan dibawa otomatis. Masuk atau daftar untuk mengisi data tamu dan mengonfirmasi reservasi. Anda akan kembali ke halaman ini.</p>
                       <div class="aruna-actions">
                        <button type="submit"
                                class="aruna-action aruna-action--gold"
                                data-submit>
                            Masuk untuk melanjutkan
                            <span aria-hidden="true">→</span>
                        </button>

                        <button type="submit"
                                name="tujuan"
                                value="daftar"
                                class="aruna-action aruna-action--outline">
                            Daftar akun baru
                        </button>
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

            <button type="submit"
                    class="checkout-submit aruna-action aruna-action--gold aruna-action--full"
                    data-submit
                    @disabled($pesan)>
                Konfirmasi Reservasi
                <span aria-hidden="true">→</span>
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
                    <strong data-out="kamar">{{ $jumlahKamar }} kamar</strong>
                </div>

                <div class="price-detail">
                    <span>Lama Menginap</span>
                    <strong data-out="malam">{{ $malam }} malam</strong>
                </div>

                <div class="price-detail">
                    <span>Sarapan</span>
                    <strong data-out="label-sarapan">{{ $sarapan ? 'Termasuk' : 'Tidak' }}</strong>
                </div>

                <div class="price-detail">
                    <span>Preferensi Kamar</span>
                    <strong data-out="label-merokok">{{ $merokok ? 'Smoking' : 'Non-smoking' }}</strong>
                </div>

                <hr>

                <div class="price-detail">
                    <span>Biaya Kamar</span>
                    <strong data-out="biaya-kamar">{{ $rupiah($biaya['kamar']) }}</strong>
                </div>

                <div class="price-detail">
                    <span>Biaya Sarapan</span>
                    <strong data-out="biaya-sarapan">{{ $rupiah($biaya['sarapan']) }}</strong>
                </div>

                <div class="checkout-total">

                    <span>Total Pembayaran</span>

                    <strong data-out="total">{{ $rupiah($biaya['total']) }}</strong>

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