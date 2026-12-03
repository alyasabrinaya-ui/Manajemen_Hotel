@props(['tipeKamars', 'tipeId' => null, 'pilihTipe' => true])
@php
    $bolehPesan = ! (auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi'));
@endphp
<div class="kalender" data-kalender
     data-endpoint="{{ route('katalog.kalender') }}"
     data-cari="{{ route('katalog.tersedia') }}"
     data-boleh-pesan="{{ $bolehPesan ? '1' : '0' }}">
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

    <div class="kal-legend" aria-label="Keterangan warna">
        <span><i class="tersedia"></i> Tersedia</span>
        <span><i class="terbatas"></i> Ketersediaan terbatas</span>
        <span><i class="penuh"></i> Penuh</span>
        <span><i class="tidak_dapat_dipesan"></i> Tidak dapat dipesan</span>
    </div>

    <div class="kal-info" data-kal-info hidden></div>
    <p class="hint" style="margin-top:12px">Ketersediaan dihitung langsung dari reservasi aktif. Tanggal check-out tamu sebelumnya dapat dipakai sebagai tanggal check-in berikutnya.</p>
</div>