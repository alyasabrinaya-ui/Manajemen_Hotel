@extends('layouts.hotel')

@section('title', 'Dashboard Tamu')

@section('content')
<div class="spread section-heading">
    <div>
        <p class="muted">Area tamu</p>
        <h1>Halo, {{ $user->name }}!</h1>
        <p class="muted">Selamat datang di {{ config('hotel.nama') }}.</p>
    </div>
    <a href="{{ route('katalog.tersedia') }}" class="button">Cari kamar</a>
</div>

@if ($aktif)
    <section class="panel section">
        <p class="muted">Reservasi aktif</p>
        <div class="spread">
            <h2>{{ $aktif->kode_reservasi }}</h2>
            <x-status status="check_in" />
        </div>
        <p><strong>{{ $aktif->tipeKamar->nama_tipe }}</strong></p>
        <p>
            Check-in: {{ $aktif->tanggal_check_in->format('d M Y') }}
            · Check-out: {{ $aktif->tanggal_check_out->format('d M Y') }}
        </p>
        @if ($aktif->daftarKamar()->isNotEmpty())
            <p>Nomor kamar: {{ $aktif->daftarKamar()->pluck('nomor_kamar')->implode(', ') }}</p>
        @endif
        <a class="text-link" href="{{ route('reservasi.show', $aktif) }}">Lihat detail reservasi</a>
    </section>
@elseif ($berikutnya)
    <section class="panel section">
        <p class="muted">Reservasi berikutnya</p>
        <div class="spread">
            <h2>{{ $berikutnya->kode_reservasi }}</h2>
            <x-status :status="$berikutnya->statusTampil()" />
        </div>
        <p><strong>{{ $berikutnya->tipeKamar->nama_tipe }}</strong></p>
        <p>
            Check-in: {{ $berikutnya->tanggal_check_in->format('d M Y') }}
            · Check-out: {{ $berikutnya->tanggal_check_out->format('d M Y') }}
        </p>
        @if ($berikutnya->sisaDetikBayar() !== null && $berikutnya->statusTampil() !== 'menunggu_konfirmasi')
            <div class="countdown" data-countdown="{{ $berikutnya->sisaDetikBayar() }}" style="margin:12px 0">
                <small>Batas waktu pembayaran</small>
                <div class="countdown-time" data-countdown-time>{{ gmdate('H:i:s', $berikutnya->sisaDetikBayar()) }}</div>
                <p data-countdown-note>Bayar dan unggah bukti sebelum waktu habis agar reservasi tidak kedaluwarsa.</p>
            </div>
        @endif
        <a class="text-link" href="{{ route('reservasi.show', $berikutnya) }}">Lihat detail reservasi / bayar</a>
    </section>
@else
    <section class="panel section">
        <h2>Belum ada reservasi aktif</h2>
        <p class="muted">Temukan kamar yang sesuai untuk perjalananmu.</p>
        <a href="{{ route('katalog.tersedia') }}" class="button">Periksa ketersediaan kamar</a>
    </section>
@endif

<section class="section">
    <div class="spread section-heading">
        <h2>Riwayat reservasi</h2>
        <a href="{{ route('reservasi.index') }}" class="text-link">Lihat semua</a>
    </div>

    @if ($terakhir->isEmpty())
        <div class="panel">
            <p class="empty">Kamu belum memiliki riwayat reservasi.</p>
        </div>
    @else
        <div class="panel table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tipe kamar</th>
                        <th>Check-in</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($terakhir as $reservasi)
                        <tr>
                            <td>{{ $reservasi->kode_reservasi }}</td>
                            <td>{{ $reservasi->tipeKamar->nama_tipe }}</td>
                            <td>{{ $reservasi->tanggal_check_in->format('d M Y') }}</td>
                            <td>Rp {{ number_format((float) $reservasi->total_harga, 0, ',', '.') }}</td>
                            <td>
                                <x-status :status="$reservasi->statusTampil()" />
                            </td>
                            <td>
                                <a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Buka</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

@if ($rekomendasi->isNotEmpty())
    <section class="section">
        <div class="section-heading">
            <h2>Rekomendasi kamar</h2>
            <p class="muted">Pilihan kamar yang mungkin kamu sukai.</p>
        </div>

        <div class="room-grid">
            @foreach ($rekomendasi as $item)
                <x-kartu-kamar :tipe="$item['tipe']">
                    <p class="muted">{{ $item['label'] }}</p>
                </x-kartu-kamar>
            @endforeach
        </div>
    </section>
@endif
@endsection