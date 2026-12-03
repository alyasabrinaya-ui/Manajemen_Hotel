@extends('layouts.hotel')
@section('title', 'Tipe dan tarif kamar')
@section('content')
<div class="spread section-heading"><h1>Tipe dan tarif kamar</h1><a class="button" href="{{ route('admin.tipe.create') }}">Tambah tipe</a></div>
<div class="panel table-scroll">
    <table>
        <thead><tr><th>Tipe</th><th>Harga per malam</th><th>Kapasitas</th><th>Jumlah kamar</th><th>Tindakan</th></tr></thead>
        <tbody>@forelse ($tipeKamars as $tipe)
            <tr>
                <td><strong>{{ $tipe->nama_tipe }}</strong></td><td>Rp {{ number_format((float) $tipe->harga_per_malam, 2, ',', '.') }}</td>
                <td>{{ $tipe->kapasitas }} tamu</td><td>{{ $tipe->kamars_count }}</td>
                <td><div class="inline-group">
                    <a class="text-link" href="{{ route('admin.tipe.edit', $tipe) }}">Ubah</a>
                    @if (! $tipe->kamars_count)
                        <form data-confirm="Hapus tipe kamar ini?" method="POST" action="{{ route('admin.tipe.destroy', $tipe) }}">@csrf @method('DELETE')
                            <button class="button button-small button-danger">Hapus</button>
                        </form>
                    @endif
                </div></td>
            </tr>
        @empty<tr><td colspan="5">Belum ada tipe kamar.</td></tr>
        @endforelse</tbody>
    </table>
    {{ $tipeKamars->links() }}
</div>
@endsection
