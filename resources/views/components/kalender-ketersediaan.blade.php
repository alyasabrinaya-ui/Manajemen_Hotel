@props(['tipeKamars', 'tipeId' => null, 'pilihTipe' => true])
@php
    $bolehPesan = ! (auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi'));
@endphp
<div class="kalender" data-kalender
     data-endpoint="{{ route('katalog.kalender') }}"
     data-cari="{{ route('katalog.tersedia') }}"
     data-boleh-pesan="{{ $bolehPesan ? '1' : '0' }}"
     data-maks-malam="{{ \App\Models\Pengaturan::angka('maks_malam') }}">
    <div class="kal-toolbar">
        @if ($pilihTipe)
            <label class="field">
                <span>Tipe kamar</span>
                <select data-kal-tipe aria-label="Pilih tipe kamar untuk kalender">
                    <option value="">Semua tipe kamar</option>
                    @foreach ($tipeKamars as $tipe)
                        <option value="{{ $tipe->id }}" @selected((string) $tipe->id === (string) $tipeId)>{{ $tipe->nama_tipe }}</option>
                    @endforeach
                </select>
            </label>
        @else
            <input type="hidden" data-kal-tipe value="{{ $tipeId }}">
        @endif
        <div class="kal-nav">
            <button type="button" data-kal-prev aria-label="Bulan sebelumnya">‹</button>
            <span class="kal-bulan" data-kal-bulan aria-live="polite"></span>
            <button type="button" data-kal-next aria-label="Bulan berikutnya">›</button>
        </div>
    </div>

    <div class="kal-grid" data-kal-grid role="grid" aria-label="Kalender ketersediaan kamar"></div>

    <p class="kal-petunjuk">
        @if ($bolehPesan)
            Klik tanggal check-in, lalu klik tanggal check-out. Kamar yang tersedia langsung ditampilkan.
        @else
            Klik tanggal untuk melihat jumlah kamar yang tersedia.
        @endif
    </p>

    <div class="kal-legend" aria-label="Keterangan warna">
        <span><i class="tersedia"></i> Tersedia</span>
        <span><i class="terbatas"></i> Ketersediaan terbatas</span>
        <span><i class="penuh"></i> Penuh</span>
        <span><i class="tidak_dapat_dipesan"></i> Tidak dapat dipesan</span>
        @if ($bolehPesan)
            <span><i class="legend-pilih"></i> Check-in / check-out</span>
            <span><i class="legend-rentang"></i> Malam menginap</span>
        @endif
    </div>

    <div class="kal-info" data-kal-info aria-live="polite" hidden></div>
</div>