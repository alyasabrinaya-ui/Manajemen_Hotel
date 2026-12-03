<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><title>Laporan {{ config('hotel.nama') }}</title>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10px; color: #14203a; }
        table { width: 100%; border-collapse: collapse; margin: 0 0 20px; }
        th, td { padding: 7px; border: 1px solid #e2dac8; text-align: left; overflow-wrap: anywhere; }
        th { background: #efe3c8; color: #14284b; }
    </style>
</head>
<body>
    <h1>Laporan {{ config('hotel.nama') }}</h1>
    <p>Periode {{ $awal }} sampai {{ $akhir }}</p>
    <h2>Reservasi · {{ $jumlah }}</h2>
    <p>Berdasarkan tanggal check-in terjadwal.</p>
    @include('admin.laporan-reservasi')
    <h2>Pendapatan · Rp {{ number_format((float) $pendapatan, 2, ',', '.') }}</h2>
    <p>Pembayaran valid menurut tanggal verifikasi.</p>
    @include('admin.laporan-pembayaran')
</body>
</html>