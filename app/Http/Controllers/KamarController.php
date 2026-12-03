<?php

namespace App\Http\Controllers;

use App\Http\Requests\KamarRequest;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KamarController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(Kamar::STATUS)],
            'tipe_kamar_id' => ['nullable', 'integer', 'exists:tipe_kamars,id'],
        ]);
        $kamars = Kamar::with('tipeKamar')->withCount('reservasis')->orderBy('nomor_kamar')
            ->when($data['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($data['tipe_kamar_id'] ?? null, fn ($q, $tipe) => $q->where('tipe_kamar_id', $tipe))
            ->paginate(12)->withQueryString();
        $tipeKamars = TipeKamar::orderBy('nama_tipe')->get();

        return view('admin.kamar-index', compact('kamars', 'tipeKamars'));
    }

    public function create()
    {
        return $this->form(new Kamar(['status' => 'tersedia']));
    }

    public function edit(Kamar $kamar)
    {
        return $this->form($kamar);
    }

    private function form(Kamar $kamar)
    {
        $tipeKamars = TipeKamar::orderBy('nama_tipe')->get();

        return view('admin.kamar-form', compact('kamar', 'tipeKamars'));
    }

    public function store(KamarRequest $request)
    {
        Kamar::create($request->validated());

        return redirect()->route('admin.kamar.index')->with('success', 'Kamar ditambahkan.');
    }

    public function update(KamarRequest $request, Kamar $kamar)
    {
        $data = $request->validated();
        DB::transaction(function () use ($kamar, $data) {
            $kamar = Kamar::lockForUpdate()->findOrFail($kamar->id);
            if ((int) $data['tipe_kamar_id'] !== $kamar->tipe_kamar_id && $kamar->reservasis()->exists()) {
                throw ValidationException::withMessages(['tipe_kamar_id' => 'Tipe kamar terkunci karena kamar memiliki riwayat reservasi.']);
            }
            $pilihanBerubah = (bool) $data['boleh_merokok'] !== $kamar->boleh_merokok;
            if ($pilihanBerubah && $kamar->reservasis()->whereIn('status', [...Reservasi::SEBELUM_CHECK_IN, 'check_in'])->exists()) {
                throw ValidationException::withMessages(['boleh_merokok' => 'Preferensi smoking terkunci karena kamar masih dipakai reservasi aktif.']);
            }
            if ($kamar->status === 'terisi') {
                throw ValidationException::withMessages(['status' => 'Kamar yang terisi dapat dikelola setelah check-out.']);
            }
            $this->ubahStatus($kamar, $data['status']);
            $kamar->update($data);
            $kamar->sinkronStatus();
        }, attempts: 5);

        return redirect()->route('admin.kamar.index')->with('success', 'Kamar diperbarui.');
    }

    public function destroy(Kamar $kamar)
    {
        DB::transaction(function () use ($kamar) {
            $kamar = Kamar::lockForUpdate()->findOrFail($kamar->id);
            if ($kamar->reservasis()->exists()) {
                throw ValidationException::withMessages(['kamar' => 'Kamar memiliki riwayat reservasi.']);
            }
            $kamar->delete();
        }, attempts: 5);

        return back()->with('success', 'Kamar dihapus.');
    }

    public function status(Request $request, Kamar $kamar)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_diff(Kamar::STATUS, ['terisi']))]]);
        DB::transaction(function () use ($kamar, $data) {
            $this->ubahStatus(Kamar::lockForUpdate()->findOrFail($kamar->id), $data['status']);
        }, attempts: 5);

        return back()->with('success', 'Status kamar diperbarui.');
    }

    private function ubahStatus(Kamar $kamar, string $status): void
    {
        if ($kamar->status === 'terisi') {
            throw ValidationException::withMessages(['status' => 'Lakukan check-out pada reservasi aktif untuk mengubah status kamar terisi.']);
        }
        if (! $kamar->bolehKe($status)) {
            throw ValidationException::withMessages(['status' => 'Status kamar tidak dapat diubah dari "'.$kamar->status.'" ke "'.$status.'".']);
        }
        if ($status === 'perawatan' && $kamar->reservasis()->whereIn('status', Reservasi::SEBELUM_CHECK_IN)
            ->whereDate('tanggal_check_out', '>', today()->toDateString())->exists()) {
            throw ValidationException::withMessages(['status' => 'Jadwalkan ulang atau batalkan reservasi aktif sebelum menetapkan perawatan.']);
        }
        $kamar->update(['status' => $status]);

        // Kamar yang sudah dipesan kembali menjadi "terisi" setelah selesai dibersihkan.
        $kamar->sinkronStatus();
    }
}