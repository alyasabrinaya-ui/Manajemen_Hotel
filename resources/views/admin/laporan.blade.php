@extends('layouts.hotel')
@section('title', 'Laporan hotel')
@section('content')
<div class="spread section-heading">
    <h1>Laporan hotel</h1>
    <div class="inline-group">
        <a class="button button-outline" href="{{ route('admin.laporan.excel', compact('awal', 'akhir')) }}">Unduh Excel</a>
        <a class="button" href="{{ route('admin.laporan.pdf', compact('awal', 'akhir')) }}">Unduh PDF</a>
    </div>
</div>
<form class="filters" method="GET" action="{{ route('admin.laporan') }}">
    <x-field name="awal" label="Dari tanggal" type="date" :value="$awal" required />
    <x-field name="akhir" label="Sampai tanggal" type="date" :value="$akhir" required />
    <button class="button">Terapkan</button>
</form>
<div class="two-column report-tables">
    <section class="panel">
        <h2>Reservasi · {{ $jumlah }}</h2>
        <p class="muted">Berdasarkan tanggal check-in terjadwal.</p>
        @include('admin.laporan-reservasi')
        {{ $reservasi->links() }}
    </section>
    <section class="panel">
        <h2>Pendapatan</h2>
        <p class="muted">Pembayaran valid menurut tanggal bayar.</p>
        <p class="report-total">Rp {{ number_format((float) $pendapatan, 2, ',', '.') }}</p>
        @include('admin.laporan-pembayaran')
        {{ $pembayaran->links() }}
    </section>
</div>
@endsection