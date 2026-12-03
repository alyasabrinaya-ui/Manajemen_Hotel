@extends('layouts.hotel')
@section('title', 'Kamar')
@section('content')
<div class="spread section-heading">
    <h1>{{ auth()->user()->can('kelola-inventaris') ? 'Inventaris kamar' : 'Status kamar' }}</h1>
    @can('kelola-inventaris')<a class="button" href="{{ route('admin.kamar.create') }}">Tambah kamar</a>@endcan
</div>
<form class="filters" method="GET">
    <x-field name="tipe_kamar_id" label="Tipe kamar" type="select">
        <option value="">Semua tipe</option>
        @foreach ($tipeKamars as $tipe)
            <option value="{{ $tipe->id }}" @selected((string) $tipe->id === request('tipe_kamar_id'))>{{ $tipe->nama_tipe }}</option>
        @endforeach
    </x-field>
    <x-field name="status" label="Status kamar" type="select">
        <option value="">Semua status</option>
        @foreach (\App\Models\Kamar::STATUS as $status)
            <option value="{{ $status }}" @selected($status === request('status'))>{{ ucfirst($status) }}</option>
        @endforeach
    </x-field>
    <button class="button">Terapkan</button>
</form>
<div class="panel table-scroll">
    <table>
        <thead><tr><th>Nomor kamar</th><th>Tipe</th><th>Lantai</th><th>Status</th><th>Tindakan</th></tr></thead>
        <tbody>@forelse ($kamars as $kamar)
            <tr>
                <td><strong>{{ $kamar->nomor_kamar }}</strong></td><td>{{ $kamar->tipeKamar->nama_tipe }}</td><td>{{ $kamar->lantai }}</td>
                <td><x-status :status="$kamar->status" /></td>
                <td>
                    @if ($kamar->status !== 'terisi')
                        @can('kelola-inventaris')
                            <div class="inline-group">
                                <a class="text-link" href="{{ route('admin.kamar.edit', $kamar) }}">Ubah</a>
                                @if (!$kamar->reservasis_count)
                                    <form data-confirm="Hapus kamar ini?" method="POST" action="{{ route('admin.kamar.destroy', $kamar) }}">@csrf @method('DELETE')
                                        <button class="button button-small button-danger">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endcan
                        @can('ubah status kamar')
                            <form class="inline-group" method="POST" action="{{ route('operasional.kamar.status', $kamar) }}">
                                @csrf @method('PATCH')
                                <select name="status" aria-label="Status kamar {{ $kamar->nomor_kamar }}">
                                    @foreach (array_diff(\App\Models\Kamar::STATUS, ['terisi']) as $status)
                                        <option value="{{ $status }}" @selected($status === $kamar->status)>{{ ucfirst($status) }}</option>
                                    @endforeach
                                </select>
                                <button class="button button-small">Simpan</button>
                            </form>
                        @endcan
                    @else
                        <span class="muted">Dikelola melalui check-out</span>
                    @endif
                </td>
            </tr>
        @empty<tr><td colspan="5">Tidak ada kamar yang cocok.</td></tr>
        @endforelse</tbody>
    </table>
    {{ $kamars->links() }}
</div>
@endsection
