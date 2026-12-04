@extends('layouts.hotel')

@section('title', 'Pengaturan Hotel')

@section('content')

<div class="reservation-detail-page">

    <div class="detail-heading">
        <div>
            <span class="eyebrow">{{ config('hotel.nama') }}</span>
            <h1>Pengaturan Hotel</h1>
            <p>Kelola konfigurasi operasional hotel dan pembayaran.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="detail-panel">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="detail-panel">
            <strong>Periksa kembali input berikut:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="detail-panel">

        <div class="detail-panel-heading">
            <span class="detail-icon">⚙</span>
            <div>
                <h3>Konfigurasi Hotel</h3>
                <p>Atur jam operasional dan biaya tambahan.</p>
            </div>
        </div>

        <form action="{{ url('/admin/pengaturan') }}" method="POST">
            @csrf
            @method('PUT')

            <div class="form-grid two-column">

                <label class="field">
                    <span>Jam Check-in</span>
                    <input type="time" name="jam_check_in"
                        value="{{ old('jam_check_in', $nilai->get('jam_check_in')) }}" required>
                    @error('jam_check_in')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Jam Check-out</span>
                    <input type="time" name="jam_check_out"
                        value="{{ old('jam_check_out', $nilai->get('jam_check_out')) }}" required>
                    @error('jam_check_out')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Maksimal Malam Menginap</span>
                    <input type="number" name="maks_malam" min="1" max="365"
                        value="{{ old('maks_malam', $nilai->get('maks_malam')) }}" required>
                    @error('maks_malam')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Biaya Sarapan per Malam (Rp)</span>
                    <input type="number" name="sarapan_per_malam" min="0"
                        value="{{ old('sarapan_per_malam', $nilai->get('sarapan_per_malam')) }}" required>
                    @error('sarapan_per_malam')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Batas Waktu Pembayaran (Menit)</span>
                    <input type="number" name="batas_bayar_menit"
                        min="5" max="10080"
                        value="{{ old('batas_bayar_menit', $nilai->get('batas_bayar_menit')) }}" required>
                    @error('batas_bayar_menit')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

            </div>

            <div class="detail-panel-heading">
                <span class="detail-icon">▤</span>
                <div>
                    <h3>Rekening Pembayaran</h3>
                    <p>Informasi rekening untuk pembayaran transfer tamu.</p>
                </div>
            </div>

            <div class="form-grid">

                <label class="field">
                    <span>Nama Bank</span>
                    <input type="text" name="bank_nama"
                        value="{{ old('bank_nama', $nilai->get('bank_nama')) }}">
                    @error('bank_nama')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Nomor Rekening</span>
                    <input type="text" name="bank_rekening"
                        value="{{ old('bank_rekening', $nilai->get('bank_rekening')) }}">
                    @error('bank_rekening')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

                <label class="field">
                    <span>Atas Nama</span>
                    <input type="text" name="bank_pemilik"
                        value="{{ old('bank_pemilik', $nilai->get('bank_pemilik')) }}">
                    @error('bank_pemilik')
                        <small class="field-error">{{ $message }}</small>
                    @enderror
                </label>

            </div>

            <button type="submit" class="button">
                Simpan Pengaturan Hotel
            </button>

        </form>

    </section>

</div>

@endsection
