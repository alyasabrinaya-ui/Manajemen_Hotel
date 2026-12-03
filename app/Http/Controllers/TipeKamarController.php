<?php

namespace App\Http\Controllers;

use App\Http\Requests\TipeKamarRequest;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class TipeKamarController extends Controller
{
    public function index()
    {
        $tipeKamars = TipeKamar::withCount('kamars')->orderBy('nama_tipe')->paginate(12);

        return view('admin.tipe-index', compact('tipeKamars'));
    }

    public function create()
    {
        return view('admin.tipe-form', ['tipeKamar' => new TipeKamar]);
    }

    public function edit(TipeKamar $tipeKamar)
    {
        $tipeKamar->load('fotos');

        return view('admin.tipe-form', compact('tipeKamar'));
    }

    public function store(TipeKamarRequest $request)
    {
        return $this->simpan($request, new TipeKamar);
    }

    public function update(TipeKamarRequest $request, TipeKamar $tipeKamar)
    {
        return $this->simpan($request, $tipeKamar);
    }

    private function simpan(TipeKamarRequest $request, TipeKamar $tipeKamar)
    {
        $data = $request->safe()->except(['foto', 'foto_tambahan', 'hapus_foto']);
        $disk = config('hotel.disk_foto');

        $foto = $request->file('foto')?->store('tipe-kamar', $disk);
        if ($request->hasFile('foto')) {
            abort_unless($foto, 500, 'Foto gagal disimpan.');
            $data['foto'] = $foto;
        }

        // Foto tambahan (galeri) disimpan dulu; dihapus lagi bila transaksi gagal.
        $fotoBaru = [];
        foreach ($request->file('foto_tambahan', []) as $berkas) {
            $path = $berkas->store('tipe-kamar/galeri', $disk);
            abort_unless($path, 500, 'Foto tambahan gagal disimpan.');
            $fotoBaru[] = $path;
        }
        $hapusId = array_map('intval', (array) $request->input('hapus_foto', []));

        try {
            [$lama, $fotoDihapus] = DB::transaction(function () use ($tipeKamar, $data, $fotoBaru, $hapusId) {
                $tipe = $tipeKamar->exists ? TipeKamar::lockForUpdate()->findOrFail($tipeKamar->id) : new TipeKamar;
                if ($tipe->exists && $data['kapasitas'] < $tipe->kapasitas &&
                    Reservasi::whereIn('status', [...Reservasi::SEBELUM_CHECK_IN, 'check_in'])
                        ->where('jumlah_tamu', '>', $data['kapasitas'])
                        ->where('tipe_kamar_id', $tipe->id)->exists()) {
                    throw ValidationException::withMessages(['kapasitas' => 'Kapasitas baru terlalu kecil untuk reservasi aktif.']);
                }
                $lama = $tipe->foto;
                $tipe->fill($data)->save();

                // Hapus foto galeri yang dipilih (hanya milik tipe ini).
                $dihapus = $tipe->fotos()->whereIn('id', $hapusId)->get();
                $pathDihapus = $dihapus->pluck('path')->all();
                $tipe->fotos()->whereIn('id', $hapusId)->delete();

                $urutan = (int) $tipe->fotos()->max('urutan');
                foreach ($fotoBaru as $path) {
                    $tipe->fotos()->create(['path' => $path, 'urutan' => ++$urutan]);
                }

                return [$lama, $pathDihapus];
            }, attempts: 5);
        } catch (Throwable $exception) {
            $this->hapusFoto($foto);
            foreach ($fotoBaru as $path) {
                $this->hapusFoto($path);
            }
            throw $exception;
        }

        if ($foto) {
            $this->hapusFoto($lama);
        }
        foreach ($fotoDihapus as $path) {
            $this->hapusFoto($path);
        }

        return redirect()->route('admin.tipe.index')->with('success', 'Tipe kamar tersimpan.');
    }

    public function destroy(TipeKamar $tipeKamar)
    {
        $galeri = DB::transaction(function () use ($tipeKamar) {
            $tipeKamar = TipeKamar::lockForUpdate()->findOrFail($tipeKamar->id);
            if ($tipeKamar->kamars()->exists() || $tipeKamar->reservasis()->exists()) {
                throw ValidationException::withMessages(['tipe_kamar' => 'Tipe ini masih digunakan oleh kamar atau reservasi.']);
            }
            $galeri = $tipeKamar->fotos()->pluck('path')->all();
            $tipeKamar->delete();

            return $galeri;
        }, attempts: 5);
        $this->hapusFoto($tipeKamar->foto);
        foreach ($galeri ?? [] as $path) {
            $this->hapusFoto($path);
        }

        return back()->with('success', 'Tipe kamar dihapus.');
    }

    private function hapusFoto(?string $foto): void
    {
        if ($foto && str_starts_with($foto, 'tipe-kamar/')) {
            Storage::disk(config('hotel.disk_foto'))->delete($foto);
        }
    }
}