@extends('layouts.hotel')
@section('title', $kamar->exists ? 'Ubah kamar' : 'Tambah kamar')
@section('content')
<div class="panel form-panel">
    <h1>{{ $kamar->exists ? 'Ubah kamar' : 'Tambah kamar' }}</h1>
    <form class="stack" method="POST" action="{{ $kamar->exists ? route('admin.kamar.update', $kamar) : route('admin.kamar.store') }}">
        @csrf @if($kamar->exists) @method('PUT') @endif
        <div class="form-grid">
            <x-field name="nomor_kamar" label="Nomor kamar" :value="$kamar->nomor_kamar" maxlength="30" required />
            <x-field name="lantai" label="Lantai" type="number" :value="$kamar->lantai" min="0" max="1000" required />
            <x-field name="tipe_kamar_id" label="Tipe kamar" type="select" required>
                <option value="">Pilih tipe</option>
                @foreach ($tipeKamars as $tipe)
                    <option value="{{ $tipe->id }}" @selected((int) old('tipe_kamar_id', $kamar->tipe_kamar_id) === $tipe->id)>{{ $tipe->nama_tipe }}</option>
                @endforeach
            </x-field>
            <x-field name="status" label="Status awal" type="select" required>
                @foreach (array_diff(\App\Models\Kamar::STATUS, ['terisi']) as $status)
                    <option value="{{ $status }}" @selected(old('status', $kamar->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </x-field>
        </div>
        <div class="inline-group"><button class="button">Simpan kamar</button><a class="text-link" href="{{ route('admin.kamar.index') }}">Kembali</a></div>
    </form>
</div>
@endsection
