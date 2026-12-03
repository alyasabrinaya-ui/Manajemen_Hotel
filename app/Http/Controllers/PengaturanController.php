<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

/**
 * Konfigurasi hotel (khusus admin): jam check-in/out, biaya tambahan,
 * batas waktu pembayaran, dan rekening tujuan transfer.
 */
class PengaturanController extends Controller
{
    public function edit()
    {
        $nilai = collect(array_keys(Pengaturan::DEFAULT))
            ->mapWithKeys(fn (string $kunci) => [$kunci => Pengaturan::ambil($kunci)]);

        return view('admin.pengaturan', ['nilai' => $nilai]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'jam_check_in' => ['required', 'date_format:H:i'],
            'jam_check_out' => ['required', 'date_format:H:i'],
            'maks_malam' => ['required', 'integer', 'min:1', 'max:365'],
            'sarapan_per_malam' => ['required', 'integer', 'min:0', 'max:100000000'],
            'batas_bayar_menit' => ['required', 'integer', 'min:5', 'max:10080'],
            'batas_bayar_ulang_menit' => ['required', 'integer', 'min:5', 'max:10080'],
            'bank_nama' => ['nullable', 'string', 'max:100'],
            'bank_rekening' => ['nullable', 'string', 'max:50'],
            'bank_pemilik' => ['nullable', 'string', 'max:150'],
        ], [
            'batas_bayar_menit.min' => 'Batas waktu pembayaran minimal 5 menit.',
            'batas_bayar_ulang_menit.min' => 'Batas waktu unggah ulang minimal 5 menit.',
        ]);

        Pengaturan::simpan($data);

        return back()->with('success', 'Pengaturan hotel disimpan.');
    }
}