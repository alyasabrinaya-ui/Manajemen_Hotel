@php
    $rp = fn ($nilai) => 'Rp '.number_format((float) $nilai, 0, ',', '.');
    $tgl = fn ($nilai) => \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('d F Y');
    $jumlahBayar = $pembayaran->count();
    $warnaStatus = [
        'dikonfirmasi' => '#1f6f43', 'check_in' => '#1d4f91', 'selesai' => '#4b5563',
        'dibatalkan' => '#a12a1d', 'kedaluwarsa' => '#6b7280', 'menunggu_pembayaran' => '#946200',
        'menunggu_konfirmasi' => '#1d4f91', 'pembayaran_ditolak' => '#a12a1d',
    ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan {{ config('hotel.nama') }}</title>
    <style>
        @page { margin: 34px 36px 48px 36px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 9px; color: #1c2840; line-height: 1.4; }
        h1, h2, p { margin: 0; }

        .kop { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kop td { border: 0; padding: 0; vertical-align: bottom; }
        .kop .nama { font-size: 20px; font-weight: bold; color: #14284b; }
        .kop .judul { font-size: 11px; color: #8a6d2f; letter-spacing: 1px; text-transform: uppercase; margin-bottom: 2px; }
        .kop .meta { text-align: right; color: #5b6475; font-size: 8.5px; }
        .garis { height: 3px; background: #b8975a; margin-bottom: 14px; }

        .ringkas { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 18px; }
        .ringkas td { border: 1px solid #e2dac8; background: #faf6ec; padding: 10px 12px; width: 33%; }
        .ringkas .label { font-size: 8px; color: #6b7280; text-transform: uppercase; letter-spacing: .6px; }
        .ringkas .nilai { font-size: 15px; font-weight: bold; color: #14284b; margin-top: 3px; }

        h2 { font-size: 12px; color: #14284b; margin: 0 0 2px; }
        .catatan { color: #6b7280; font-size: 8.5px; margin-bottom: 7px; }

        table.data { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data th { background: #14284b; color: #fff; padding: 6px 6px; text-align: left; font-size: 8.5px; border: 1px solid #14284b; }
        table.data td { padding: 5px 6px; border: 1px solid #e2dac8; vertical-align: top; }
        table.data thead { display: table-header-group; }
        table.data tr { page-break-inside: avoid; }
        table.data tr.genap td { background: #f8f5ee; }
        table.data tr.total td { background: #efe3c8; font-weight: bold; border-color: #d9c79b; }
        .tengah { text-align: center; }
        .kanan { text-align: right; white-space: nowrap; }
        .kosong { text-align: center; color: #6b7280; padding: 14px; }
        .status { font-weight: bold; }
        .kode { font-weight: bold; color: #14284b; }
        .pisah { page-break-before: always; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td>
                <p class="judul">Laporan reservasi &amp; pendapatan</p>
                <p class="nama">{{ config('hotel.nama') }}</p>
            </td>
            <td class="meta">
                Periode: <strong>{{ $tgl($awal) }} – {{ $tgl($akhir) }}</strong><br>
                Dicetak {{ $dicetak->copy()->locale('id')->translatedFormat('d F Y, H:i') }} WIB oleh {{ $petugas }}
            </td>
        </tr>
    </table>
    <div class="garis"></div>

    <table class="ringkas">
        <tr>
            <td><div class="label">Jumlah reservasi</div><div class="nilai">{{ $jumlah }}</div></td>
            <td><div class="label">Pembayaran valid</div><div class="nilai">{{ $jumlahBayar }}</div></td>
            <td><div class="label">Total pendapatan</div><div class="nilai">{{ $rp($pendapatan) }}</div></td>
        </tr>
    </table>

    <h2>Daftar reservasi</h2>
    <p class="catatan">Reservasi dengan tanggal check-in dalam periode laporan.</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:4%" class="tengah">No</th>
                <th style="width:17%">Kode</th>
                <th style="width:16%">Tamu</th>
                <th style="width:12%">Tipe kamar</th>
                <th style="width:11%">Nomor kamar</th>
                <th style="width:9%" class="tengah">Check-in</th>
                <th style="width:9%" class="tengah">Check-out</th>
                <th style="width:5%" class="tengah">Malam</th>
                <th style="width:10%" class="kanan">Total</th>
                <th style="width:10%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($reservasi as $r)
                <tr class="{{ $loop->even ? 'genap' : '' }}">
                    <td class="tengah">{{ $loop->iteration }}</td>
                    <td class="kode">{{ $r->kode_reservasi }}</td>
                    <td>{{ $r->tamu->nama ?? '-' }}</td>
                    <td>{{ $r->tipeKamar->nama_tipe ?? '-' }}</td>
                    <td>{{ $r->daftarKamar()->pluck('nomor_kamar')->implode(', ') ?: 'Belum ditetapkan' }}</td>
                    <td class="tengah">{{ $r->tanggal_check_in->format('d/m/Y') }}</td>
                    <td class="tengah">{{ $r->tanggal_check_out->format('d/m/Y') }}</td>
                    <td class="tengah">{{ (int) abs($r->tanggal_check_in->diffInDays($r->tanggal_check_out)) }}</td>
                    <td class="kanan">{{ $rp($r->total_harga) }}</td>
                    <td class="status" style="color: {{ $warnaStatus[$r->statusTampil()] ?? '#1c2840' }}">{{ $r->labelStatus() }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="kosong">Tidak ada reservasi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="pisah">Pendapatan</h2>
    <p class="catatan">Pembayaran berstatus valid menurut tanggal bayar.</p>
    <table class="data">
        <thead>
            <tr>
                <th style="width:5%" class="tengah">No</th>
                <th style="width:20%">Kode reservasi</th>
                <th style="width:22%">Tamu</th>
                <th style="width:15%" class="tengah">Tanggal bayar</th>
                <th style="width:10%">Metode</th>
                <th style="width:14%" class="kanan">Nominal</th>
                <th style="width:14%">Status reservasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $p)
                <tr class="{{ $loop->even ? 'genap' : '' }}">
                    <td class="tengah">{{ $loop->iteration }}</td>
                    <td class="kode">{{ $p->reservasi->kode_reservasi }}</td>
                    <td>{{ $p->reservasi->tamu->nama ?? '-' }}</td>
                    <td class="tengah">{{ $p->tanggal_bayar->format('d/m/Y H:i') }}</td>
                    <td>{{ ucfirst((string) $p->metode) }}</td>
                    <td class="kanan">{{ $rp($p->nominal) }}</td>
                    <td class="status" style="color: {{ $warnaStatus[$p->reservasi->statusTampil()] ?? '#1c2840' }}">{{ $p->reservasi->labelStatus() }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="kosong">Tidak ada pembayaran valid pada periode ini.</td></tr>
            @endforelse
            @if ($jumlahBayar > 0)
                <tr class="total">
                    <td colspan="5" class="kanan">Total pendapatan</td>
                    <td class="kanan">{{ $rp($pendapatan) }}</td>
                    <td></td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>