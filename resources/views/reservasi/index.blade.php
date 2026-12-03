@extends('layouts.hotel')
@section('title', $operasional ? 'Kelola reservasi' : 'Reservasi saya')
@section('main-class', 'main-reception')

@section('content')
<div class="reception-page">
    <header class="reception-page-header">
        <div>
            <span class="eyebrow">ArunaStay · Front Office</span>
            <h1>{{ $operasional ? 'Kelola reservasi' : 'Reservasi saya' }}</h1>
            <p>{{ $operasional ? 'Pantau pemesanan, periksa status pembayaran, dan kelola kebutuhan tamu.' : 'Pantau informasi dan status pemesanan kamar Anda.' }}</p>
        </div>

        <div class="reception-heading-actions">
            @if ($operasional)
                <a class="button button-gold" href="#walk-in">+ Reservasi walk-in</a>
            @else
                <a class="button button-gold" href="{{ route('katalog.tersedia') }}">Cari kamar</a>
            @endif
        </div>
    </header>

    <section data-reservations data-endpoint="{{ route('api.reservasi.index') }}" class="reception-reservations">
        @if ($operasional)
            <details class="panel disclosure reception-walkin-panel">
                <summary id="walk-in">
                    <span>
                        <strong>Buat reservasi walk-in</strong>
                        <small>Input pemesanan tamu yang datang langsung ke hotel</small>
                    </span>
                    <span class="reception-disclosure-icon" aria-hidden="true">＋</span>
                </summary>
                <form data-reservation-form class="stack reception-walkin-form" method="POST" action="{{ route('api.reservasi.store') }}">
                    @csrf
                    @include('reservasi.walkin-fields')
                    <button class="button button-gold">Simpan reservasi</button>
                </form>
            </details>

            <dialog data-edit-dialog class="reception-edit-dialog">
                <div class="spread reception-dialog-heading">
                    <div>
                        <span class="eyebrow">Front Office</span>
                        <h2>Ubah reservasi</h2>
                    </div>
                    <button type="button" data-close class="button button-small button-outline" aria-label="Tutup">Tutup</button>
                </div>
                <form data-reservation-form data-edit-form class="stack" method="POST" action="{{ route('api.reservasi.index') }}">
                    @csrf @method('PUT')
                    @include('reservasi.edit-fields')
                    <button class="button button-gold">Simpan perubahan</button>
                    <p data-dialog-result class="form-result" role="status" hidden></p>
                </form>
            </dialog>
        @endif

        <section class="panel reception-list-panel">
            <div class="reception-list-heading">
                <div>
                    <span class="eyebrow">Ringkasan pemesanan</span>
                    <h2>{{ $operasional ? 'Daftar reservasi' : 'Reservasi Anda' }}</h2>
                    <p>{{ $operasional ? 'Pilih reservasi untuk melihat detail dan melanjutkan tindakan.' : 'Gunakan filter untuk menemukan reservasi berdasarkan status.' }}</p>
                </div>
                <div class="reception-filter">
                    <x-field name="status" label="Filter status reservasi" type="select" data-reservation-filter>
                        <option value="">Semua status</option>
                        @foreach (\App\Models\Reservasi::STATUS as $status)
                            <option value="{{ $status }}">{{ ucfirst(str_replace(['check_in', '_'], ['check-in', ' '], $status)) }}</option>
                        @endforeach
                    </x-field>
                </div>
            </div>

            <p data-list-result class="form-result reception-list-result" role="status" hidden></p>

            <div class="table-scroll reception-table-scroll">
                <table class="reception-table">
                    <thead>
                        <tr>
                            <th>Kode reservasi</th>
                            @if ($operasional)
                                <th>Tamu</th>
                                <th>Sumber</th>
                            @endif
                            <th>Kamar</th>
                            <th>Periode menginap</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Tindakan</th>
                        </tr>
                    </thead>
                    <tbody data-reservation-rows data-operasional="{{ $operasional ? '1' : '0' }}"></tbody>
                </table>
            </div>

            <div class="pager reception-pager" data-reservation-pager></div>
            <noscript><p class="notice notice-error">Aktifkan JavaScript untuk memuat dan mengelola reservasi.</p></noscript>
        </section>
    </section>
</div>
@endsection
