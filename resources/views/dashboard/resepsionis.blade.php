@extends('layouts.hotel')

@section('title', 'Dashboard Resepsionis')

@section('content')
@php
    // Ringkasan pilihan tamu (sarapan, merokok) dan nomor kamar.
    $pilihan = fn ($r) => implode(' · ', [
        $r->sarapan ? 'Sarapan' : 'Tanpa sarapan',
        $r->merokok ? 'Smoking' : 'Non-smoking',
    ]);
    $nomor = fn ($r) => $r->daftarKamar()->pluck('nomor_kamar')->implode(', ') ?: 'Belum ditetapkan';
@endphp

<div class="reception-dashboard">
<div class="section-heading reception-dashboard-heading">
    <p class="muted">Area operasional</p>
    <h1>Dashboard Resepsionis</h1>
    <p class="muted">Ringkasan aktivitas hotel hari ini, {{ today()->format('d M Y') }}.</p>
</div>

<section class="metric-grid reception-metrics">
    <div class="panel metric"><span class="muted">Total kamar</span><strong>{{ $totalKamar }}</strong></div>
    <div class="panel metric"><span class="muted">Kamar tersedia</span><strong>{{ $statusKamar['tersedia'] }}</strong></div>
    <div class="panel metric"><span class="muted">Kamar terisi</span><strong>{{ $statusKamar['terisi'] }}</strong></div>
    <div class="panel metric"><span class="muted">Okupansi</span><strong>{{ $okupansi }}%</strong></div>
</section>

<section class="section panel reception-dashboard-section" id="cari-reservasi">
    <div class="section-heading">
        <p class="muted">Tamu yang sudah memesan</p>
        <h2>Cari reservasi</h2>
    </div>
    <form class="filters" method="GET" action="{{ route('resepsionis.dashboard') }}#cari-reservasi">
        <x-field name="kode" label="Kode reservasi" :value="$kodeCari" placeholder="Contoh: ArunaStay-1234567890 atau 1234567890" maxlength="50" />
        <x-field name="jenis_tanggal" label="Cari berdasarkan" type="select">
            <option value="dipesan" @selected($jenisTanggal === 'dipesan')>Tanggal booking (dipesan)</option>
            <option value="check_in" @selected($jenisTanggal === 'check_in')>Tanggal check-in</option>
            <option value="check_out" @selected($jenisTanggal === 'check_out')>Tanggal check-out</option>
        </x-field>
        <x-field name="tanggal" label="Tanggal" type="date" :value="$tanggalCari" />
        <button class="button button-gold">Cari</button>
        @if ($hasilCari !== null)
            <a class="button button-outline" href="{{ route('resepsionis.dashboard') }}#cari-reservasi">Reset</a>
        @endif
    </form>

    @if ($hasilCari !== null)
        <div class="table-scroll" style="margin-top:16px">
            @if ($hasilCari->isEmpty())
                <p class="empty">Tidak ada reservasi yang cocok dengan pencarian ini. Periksa kembali kode atau tanggalnya.</p>
            @else
                <p class="muted" style="margin:0 0 10px">{{ $hasilCari->count() }} reservasi ditemukan{{ $hasilCari->count() >= 50 ? ' (menampilkan 50 terbaru, persempit pencarian bila perlu)' : '' }}.</p>
                <table>
                    <thead>
                        <tr><th>Kode</th><th>Tamu</th><th>Tipe &amp; kamar</th><th>Tanggal booking</th><th>Menginap</th><th>Status</th><th>Tindakan</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($hasilCari as $reservasi)
                            <tr>
                                <td>{{ $reservasi->kode_reservasi }}</td>
                                <td>{{ $reservasi->tamu->nama ?? '-' }}<br><small class="muted">{{ $reservasi->jumlah_tamu }} tamu</small></td>
                                <td>{{ $reservasi->tipeKamar->nama_tipe }}<br><small class="muted">{{ $nomor($reservasi) }}</small></td>
                                <td>{{ $reservasi->created_at?->format('d M Y') }}<br><small class="muted">{{ $reservasi->created_at?->format('H:i') }} WIB</small></td>
                                <td>{{ $reservasi->tanggal_check_in->format('d M Y') }} – {{ $reservasi->tanggal_check_out->format('d M Y') }}<br><small>{{ $pilihan($reservasi) }}</small></td>
                                <td><x-status :status="$reservasi->statusTampil()" /></td>
                                <td>
                                    <div class="inline-group">
                                        @if ($reservasi->status === 'dikonfirmasi' && $reservasi->kamarLengkap())
                                            <form method="POST" action="{{ route('reservasi.check-in', $reservasi) }}" data-confirm="Catat check-in tamu ini?">
                                                @csrf
                                                <button class="button button-small">Check-in</button>
                                            </form>
                                        @elseif (in_array($reservasi->status, \App\Models\Reservasi::SEBELUM_CHECK_IN, true) && ! $reservasi->kamarLengkap())
                                            <a class="button button-small" href="{{ route('reservasi.show', $reservasi) }}">Tetapkan kamar</a>
                                        @endif
                                        <a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Buka</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endif
</section>

<section class="section panel reception-dashboard-section reception-walkin-section" id="reservasi-offline">
    <div class="spread section-heading">
        <div>
            <p class="muted">Pemesanan langsung di hotel</p>
            <h2>Reservasi offline / walk-in</h2>
        </div>
        <a class="text-link" href="{{ route('reservasi.index') }}#walk-in">Lihat semua reservasi</a>
    </div>
    <form class="stack" method="POST" action="{{ route('resepsionis.reservasi.offline') }}">
        @csrf
        @include('reservasi.walkin-fields')
        <button class="button">Simpan reservasi walk-in</button>
    </form>
</section>

<section class="section reception-dashboard-section">
    <div class="spread section-heading">
        <h2>Status kamar</h2>
        <a href="{{ route('operasional.kamar') }}" class="text-link">Kelola kamar</a>
    </div>
    <div class="metric-grid">
        @foreach ($statusKamar as $status => $jumlah)
            <div class="panel metric">
                <span class="muted">{{ ucfirst($status) }}</span>
                <strong>{{ $jumlah }}</strong>
            </div>
        @endforeach
    </div>
</section>

<section class="section reception-dashboard-section">
    <div class="spread section-heading">
        <h2>Check-in hari ini</h2>
        <a href="{{ route('reservasi.index') }}" class="text-link">Semua reservasi</a>
    </div>
    <div class="panel table-scroll reception-dashboard-table">
        @if ($checkInHariIni->isEmpty())
            <p class="empty">Tidak ada jadwal check-in hari ini.</p>
        @else
            <table>
                <thead>
                    <tr><th>Kode</th><th>Tamu</th><th>Tipe &amp; kamar</th><th>Pilihan</th><th>Status</th><th>Tindakan</th></tr>
                </thead>
                <tbody>
                    @foreach ($checkInHariIni as $reservasi)
                        <tr>
                            <td>{{ $reservasi->kode_reservasi }}</td>
                            <td>{{ $reservasi->tamu->nama ?? '-' }}</td>
                            <td>{{ $reservasi->tipeKamar->nama_tipe }}<br><small class="muted">{{ $nomor($reservasi) }}</small></td>
                            <td><small>{{ $pilihan($reservasi) }}</small></td>
                            <td><x-status :status="$reservasi->statusTampil()" /></td>
                            <td>
                                <div class="inline-group">
                                    @if ($reservasi->status === 'dikonfirmasi' && $reservasi->kamarLengkap())
                                        <form method="POST" action="{{ route('reservasi.check-in', $reservasi) }}" data-confirm="Catat check-in tamu ini?">
                                            @csrf
                                            <button class="button button-small">Check-in</button>
                                        </form>
                                    @endif
                                    <a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Buka</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>

<section class="section reception-dashboard-section">
    <div class="section-heading"><h2>Check-out hari ini</h2></div>
    <div class="panel table-scroll reception-dashboard-table">
        @if ($checkOutHariIni->isEmpty())
            <p class="empty">Tidak ada tamu yang harus check-out hari ini.</p>
        @else
            <table>
                <thead>
                    <tr><th>Kode</th><th>Tamu</th><th>Nomor kamar</th><th>Pilihan</th><th>Tindakan</th></tr>
                </thead>
                <tbody>
                    @foreach ($checkOutHariIni as $reservasi)
                        <tr>
                            <td>{{ $reservasi->kode_reservasi }}</td>
                            <td>{{ $reservasi->tamu->nama ?? '-' }}</td>
                            <td>{{ $nomor($reservasi) }}</td>
                            <td><small>{{ $pilihan($reservasi) }}</small></td>
                            <td>
                                <div class="inline-group">
                                    <form method="POST" action="{{ route('reservasi.check-out', $reservasi) }}" data-confirm="Catat check-out tamu ini?">
                                        @csrf
                                        <button class="button button-small">Check-out</button>
                                    </form>
                                    <a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Buka</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>

<section class="section reception-dashboard-section">
    <div class="section-heading"><h2>Menunggu konfirmasi pembayaran</h2></div>
    <div class="panel table-scroll reception-dashboard-table">
        @if ($menungguVerifikasi->isEmpty())
            <p class="empty">Tidak ada bukti pembayaran yang menunggu dicek.</p>
        @else
            <table>
                <thead>
                    <tr><th>Kode</th><th>Tamu</th><th>Tipe kamar</th><th>Detail</th></tr>
                </thead>
                <tbody>
                    @foreach ($menungguVerifikasi as $reservasi)
                        <tr>
                            <td>{{ $reservasi->kode_reservasi }}</td>
                            <td>{{ $reservasi->tamu->nama ?? '-' }}</td>
                            <td>{{ $reservasi->tipeKamar->nama_tipe }}</td>
                            <td><a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Periksa bukti</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>

<section class="section reception-dashboard-section">
    <div class="section-heading"><h2>Reservasi belum mendapat kamar</h2></div>
    <div class="panel table-scroll reception-dashboard-table">
        @if ($belumAdaKamar->isEmpty())
            <p class="empty">Semua reservasi yang ditampilkan sudah memiliki kamar.</p>
        @else
            <table>
                <thead>
                    <tr><th>Kode</th><th>Tamu</th><th>Check-in</th><th>Detail</th></tr>
                </thead>
                <tbody>
                    @foreach ($belumAdaKamar as $reservasi)
                        <tr>
                            <td>{{ $reservasi->kode_reservasi }}</td>
                            <td>{{ $reservasi->tamu->nama ?? '-' }}</td>
                            <td>{{ $reservasi->tanggal_check_in->format('d M Y') }}</td>
                            <td><a class="text-link" href="{{ route('reservasi.show', $reservasi) }}">Tetapkan kamar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>

<section class="section reception-dashboard-section">
    <div class="section-heading"><h2>Kamar perlu dibersihkan</h2></div>
    <div class="panel table-scroll reception-dashboard-table">
        @if ($perluDibersihkan->isEmpty())
            <p class="empty">Tidak ada kamar yang menunggu pembersihan.</p>
        @else
            <table>
                <thead>
                    <tr><th>Nomor kamar</th><th>Tipe kamar</th><th>Lantai</th><th>Status</th><th>Tindakan</th></tr>
                </thead>
                <tbody>
                    @foreach ($perluDibersihkan as $kamar)
                        <tr>
                            <td>{{ $kamar->nomor_kamar }}</td>
                            <td>{{ $kamar->tipeKamar->nama_tipe }}</td>
                            <td>{{ $kamar->lantai }}</td>
                            <td><x-status status="dibersihkan" /></td>
                            <td>
                                <form method="POST" action="{{ route('operasional.kamar.status', $kamar) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="tersedia">
                                    <button class="button button-small button-outline">Sudah bersih</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</section>
</div>
@endsection