<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PembayaranController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    // Tamu mengunggah bukti transfer.
    public function upload(Request $request, Reservasi $reservasi)
    {
        Gate::authorize('upload', $reservasi);

        // Batas waktu habis: kedaluwarsakan dulu (kamar dilepas), lalu tolak unggahan.
        if ($this->service->kedaluwarsakanJikaLewat($reservasi)) {
            throw ValidationException::withMessages([
                'bukti_bayar' => 'Batas waktu pembayaran sudah habis, reservasi kedaluwarsa. Silakan buat reservasi baru.',
            ]);
        }

        $request->validate(['bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120']]);
        $path = $request->file('bukti_bayar')->store(
            'bukti-bayar',
            config('hotel.disk_bukti')
        );
        abort_unless($path, 500, 'Bukti pembayaran gagal disimpan.');

        try {
            $lama = DB::transaction(function () use ($reservasi, $path) {
                $reservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id);
                $this->service->pastikan($reservasi, ['menunggu_pembayaran']);
                $lama = $reservasi->pembayaran?->bukti_bayar;
                $reservasi->pembayaran()->updateOrCreate([], [
                    'nominal' => $reservasi->total_harga,
                    'metode' => 'transfer',
                    'bukti_bayar' => $path,
                    'status' => 'menunggu',
                    'tanggal_bayar' => null,
                    'catatan_verifikasi' => null,
                ]);

                return $lama;
            }, attempts: 5);
        } catch (Throwable $exception) {
            Storage::disk(config('hotel.disk_bukti'))->delete($path);
            throw $exception;
        }

        if ($lama) {
            Storage::disk(config('hotel.disk_bukti'))->delete($lama);
        }

        return back()->with('success', 'Bukti pembayaran terkirim. Status reservasi: menunggu konfirmasi resepsionis.');
    }

    // Menampilkan bukti (gambar/PDF) langsung di halaman, bukan diunduh.
   
public function bukti(Reservasi $reservasi)
{
    Gate::authorize('lihatBukti', $reservasi);

    $path = $reservasi->pembayaran?->bukti_bayar;
    $disk = Storage::disk(config('hotel.disk_bukti'));

    abort_unless($path && $disk->exists($path), 404);

    return $disk->response($path, null, [
        'Cache-Control' => 'private, no-store',
        'X-Content-Type-Options' => 'nosniff',
    ]);
}

    // Keputusan resepsionis: valid / ditolak (online), tunai / transfer (offline).
    public function verifikasi(Request $request, Reservasi $reservasi)
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['valid', 'ditolak', 'tunai', 'transfer'])],
            'pembayaran_id' => ['nullable', 'integer'],
            'bukti_versi' => ['nullable', 'string', 'max:128'],
            'alasan' => [
                Rule::requiredIf($request->input('keputusan') === 'ditolak'),
                'nullable', 'string', 'min:5', 'max:500',
            ],
        ], [
            'alasan.required' => 'Tulis alasan penolakan agar tamu tahu apa yang harus diperbaiki.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        // Reservasi offline: bayar di tempat atau transfer tanpa bukti.
        if (in_array($data['keputusan'], ['tunai', 'transfer'], true)) {
            $this->service->bayarOffline($reservasi, $data['keputusan'], $request->user());

            return back()->with('success', 'Pembayaran dikonfirmasi. Reservasi berstatus dikonfirmasi.');
        }

        $pembayaranId = (int) ($data['pembayaran_id'] ?? 0);
        $versi = (string) ($data['bukti_versi'] ?? '');

        if ($data['keputusan'] === 'valid') {
            $this->service->verifikasiValid($reservasi, $request->user(), $pembayaranId, $versi);

            return back()->with('success', 'Pembayaran dikonfirmasi. Reservasi berstatus dikonfirmasi.');
        }

        $this->service->tolakPembayaran($reservasi, $request->user(), $pembayaranId, $versi, $data['alasan']);

        return back()->with('success', 'Pembayaran ditolak. Tamu diminta mengunggah bukti yang benar sebelum batas waktu baru.');
    }
}