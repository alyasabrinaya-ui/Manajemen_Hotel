@extends('layouts.hotel')
@section('title', $tipeKamar->nama_tipe)
@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
    $galeri = $tipeKamar->galeri();
    $sebagaiAdmin = auth()->user()?->can('lihat laporan') && ! auth()->user()->can('kelola reservasi');
    $jamIn = \App\Models\Pengaturan::ambil('jam_check_in');
    $jamOut = \App\Models\Pengaturan::ambil('jam_check_out');
    $sarapan = \App\Models\Pengaturan::angka('sarapan_per_malam');
    $maksMalam = \App\Models\Pengaturan::angka('maks_malam');
    $urlCari = route('reservasi.ringkasan', ['tipe_kamar_id' => $tipeKamar->id]);
@endphp

<a class="back-link" href="{{ route('home') }}#katalog">← Kembali ke daftar kamar</a>

<div class="room-hero" style="margin-top:18px">
    <div>
        {{-- GALERI --}}
        <div data-galeri="{{ json_encode($galeri) }}">
            <div class="gallery-main">
                <img data-galeri-utama src="{{ $galeri[0]['url'] }}" alt="{{ $galeri[0]['keterangan'] }}" width="1200" height="750">
                @if (count($galeri) > 1)
                    <button type="button" class="gallery-nav gallery-prev" data-galeri-prev aria-label="Foto sebelumnya">‹</button>
                    <button type="button" class="gallery-nav gallery-next" data-galeri-next aria-label="Foto berikutnya">›</button>
                @endif
                <div class="gallery-caption" data-galeri-keterangan></div>
            </div>
            @if (count($galeri) > 1)
                <div class="gallery-thumbs">
                    @foreach ($galeri as $i => $foto)
                        <button type="button" data-galeri-thumb aria-label="Lihat foto {{ $i + 1 }}: {{ $foto['keterangan'] }}">
                            <img src="{{ $foto['url'] }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="room-intro">
            <span class="eyebrow">{{ config('hotel.nama') }}</span>
            <h1>{{ $tipeKamar->nama_tipe }}</h1>
            <p>{{ $tipeKamar->deskripsi }}</p>
        </div>

        {{-- SPESIFIKASI --}}
        <div class="spec-grid">
            <div><span>Luas kamar</span><strong>{{ $tipeKamar->luas_m2 ? $tipeKamar->luas_m2.' m²' : '-' }}</strong></div>
            <div><span>Kapasitas maksimal</span><strong>{{ $tipeKamar->kapasitas }} tamu</strong></div>
            <div><span>Tempat tidur</span><strong>{{ $tipeKamar->jumlah_tempat_tidur }} tempat tidur</strong></div>
            <div><span>Jenis tempat tidur</span><strong>{{ $tipeKamar->jenis_tempat_tidur ?: '-' }}</strong></div>
            <div><span>Pemandangan</span><strong>{{ $tipeKamar->pemandangan ?: 'Pemandangan standar' }}</strong></div>
            <div>
                <span>Nomor kamar</span>
                <strong>
                    @if ($nomorKamarSaya->isNotEmpty())
                        {{ $nomorKamarSaya->implode(', ') }}
                    @else
                        Ditetapkan saat reservasi
                    @endif
                </strong>
            </div>
        </div>

        @if ($nomorKamarSaya->isNotEmpty())
            <p class="nomor-saya">Kamar {{ $tipeKamar->nama_tipe }} yang sudah ditetapkan untuk reservasi Anda: <strong>{{ $nomorKamarSaya->implode(', ') }}</strong>.</p>
        @endif

        <div class="detail-cols amenity-sections">
            <section>
                <h2>Fasilitas kamar</h2>
                <ul class="amenity-list">
                    @foreach ($tipeKamar->daftarFasilitas() as $fasilitas)<li>{{ $fasilitas }}</li>@endforeach
                </ul>
            </section>
            <section>
                <h2>Fasilitas kamar mandi</h2>
                @if ($tipeKamar->daftarFasilitasKamarMandi())
                    <ul class="amenity-list">
                        @foreach ($tipeKamar->daftarFasilitasKamarMandi() as $fasilitas)<li>{{ $fasilitas }}</li>@endforeach
                    </ul>
                @else
                    <p class="muted">Informasi kamar mandi belum diisi.</p>
                @endif
            </section>
        </div>

        <div class="detail-cols policy-sections">
            <div class="policy-box">
                <h3>Kebijakan merokok</h3>
                <p>{{ $tipeKamar->kebijakan_merokok ?: 'Kamar non-smoking tersedia. Kamar smoking dapat dipilih saat pencarian, sesuai ketersediaan.' }}</p>
            </div>
            <div class="policy-box">
                <h3>Sarapan</h3>
                <p>{{ $tipeKamar->info_sarapan ?: 'Sarapan prasmanan dapat ditambahkan saat reservasi.' }}</p>
                <p><strong>{{ $rp($sarapan) }}</strong> per kamar per malam bila dipilih.</p>
            </div>
            <div class="policy-box">
                <h3>Check-in &amp; check-out</h3>
                <p>Check-in mulai pukul <strong>{{ $jamIn }} WIB</strong>.</p>
                <p>Check-out paling lambat pukul <strong>{{ $jamOut }} WIB</strong>.</p>
                <p>Lama menginap maksimal {{ $maksMalam }} malam per reservasi.</p>
            </div>
        </div>
      </div>
    </div>

    {{-- KOTAK HARGA & TOMBOL RESERVASI --}}
    <aside class="price-box">
        <span class="eyebrow">Mulai dari</span>
        <div class="harga">{{ $rp($tipeKamar->harga_per_malam) }} <small>/ malam</small></div>
        <dl>
            <div><dt>Kapasitas</dt><dd>{{ $tipeKamar->kapasitas }} tamu</dd></div>
            <div><dt>Biaya sarapan</dt><dd>+ {{ $rp($sarapan) }} / kamar / malam</dd></div>
            <div><dt>Pemandangan</dt><dd>Termasuk</dd></div>
            <div><dt>Check-in / out</dt><dd>{{ $jamIn }} / {{ $jamOut }}</dd></div>
        </dl>
        <p class="hint">Pemandangan sudah termasuk. Sarapan dapat ditambahkan saat pemesanan.</p>
        @unless ($sebagaiAdmin)
            <a class="button button-gold button-large" style="width:100%" href="{{ $urlCari }}">Reservasi Sekarang</a>
        @endunless
    </aside>

@endsection