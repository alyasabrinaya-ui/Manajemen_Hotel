@extends('layouts.hotel')
@section('title', $tipeKamar->exists ? 'Ubah tipe kamar' : 'Tambah tipe kamar')
@section('content')
<div class="panel form-panel">
    <h1>{{ $tipeKamar->exists ? 'Ubah tipe kamar' : 'Tambah tipe kamar' }}</h1>
    <form class="stack" method="POST" enctype="multipart/form-data"
        action="{{ $tipeKamar->exists ? route('admin.tipe.update', $tipeKamar) : route('admin.tipe.store') }}">
        @csrf @if($tipeKamar->exists) @method('PUT') @endif
        <x-field name="nama_tipe" label="Nama tipe" :value="$tipeKamar->nama_tipe" maxlength="120" required />
        <div class="form-grid">
            <x-field name="harga_per_malam" label="Harga per malam (Rp)" type="number" :value="$tipeKamar->harga_per_malam" min="1" step="0.01" required />
            <x-field name="kapasitas" label="Kapasitas tamu" type="number" :value="$tipeKamar->kapasitas" min="1" max="1000" required />
        </div>
        <x-field name="deskripsi" label="Deskripsi" type="textarea" :value="$tipeKamar->deskripsi" rows="3" maxlength="6000" required />
        <x-field name="fasilitas" label="Fasilitas (pisahkan dengan koma)" type="textarea" :value="$tipeKamar->fasilitas" rows="2" maxlength="4000" required />
        <h2>Detail kamar</h2>
        <div class="form-grid">
            <x-field name="luas_m2" label="Luas kamar (m²)" type="number" :value="$tipeKamar->luas_m2" min="5" max="1000" />
            <x-field name="jumlah_tempat_tidur" label="Jumlah tempat tidur" type="number" :value="$tipeKamar->jumlah_tempat_tidur ?? 1" min="1" max="20" required />
            <x-field name="jenis_tempat_tidur" label="Jenis tempat tidur (mis. King, Twin)" :value="$tipeKamar->jenis_tempat_tidur" maxlength="100" />
            <x-field name="pemandangan" label="Deskripsi pemandangan" :value="$tipeKamar->pemandangan" maxlength="160" />
        </div>
        <x-field name="fasilitas_kamar_mandi" label="Fasilitas kamar mandi (pisahkan dengan koma)" type="textarea" :value="$tipeKamar->fasilitas_kamar_mandi" rows="2" maxlength="4000" />
        <x-field name="kebijakan_merokok" label="Kebijakan merokok" type="textarea" :value="$tipeKamar->kebijakan_merokok" rows="2" maxlength="1000" />
        <x-field name="info_sarapan" label="Informasi sarapan" type="textarea" :value="$tipeKamar->info_sarapan" rows="2" maxlength="1000" />

        <h2>Foto</h2>
        @if($tipeKamar->foto)<img class="thumb" src="{{ $tipeKamar->fotoUrl() }}" alt="Foto utama saat ini">@endif
        <x-field name="foto" label="Foto utama (JPG, PNG, atau WebP · maks. 5 MB)" type="file" accept=".jpg,.jpeg,.png,.webp" />

        @if ($tipeKamar->exists && $tipeKamar->fotos->isNotEmpty())
            <p class="hint">Foto galeri saat ini. Centang untuk menghapus.</p>
            <div class="foto-galeri">
                @foreach ($tipeKamar->fotos as $foto)
                    <label>
                        <img src="{{ $foto->url() }}" alt="{{ $foto->keterangan ?: 'Foto galeri' }}">
                        <input type="checkbox" name="hapus_foto[]" value="{{ $foto->id }}"> Hapus
                    </label>
                @endforeach
            </div>
        @endif
        <x-field name="foto_tambahan[]" label="Tambah foto galeri dari sudut lain (bisa pilih beberapa · maks. 10)" type="file" accept=".jpg,.jpeg,.png,.webp" multiple />
        <div class="inline-group"><button class="button">Simpan tipe kamar</button><a class="text-link" href="{{ route('admin.tipe.index') }}">Kembali</a></div>
    </form>
</div>
@endsection