<?php

namespace App\Http\Resources;

use App\Models\Reservasi;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservasiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $kamars = $this->kamars;

        $nomorKamars = $kamars
            ->pluck('nomor_kamar')
            ->values();

        // Fallback untuk reservasi lama yang belum memiliki data pivot.
        if ($nomorKamars->isEmpty() && $this->kamar) {
            $nomorKamars = collect([
                $this->kamar->nomor_kamar,
            ]);
        }

        $jumlahKamar = (int) ($this->jumlah_kamar ?? 1);

        return [
            'id' => $this->id,
            'kode_reservasi' => $this->kode_reservasi,
            'sumber_pemesanan' => $this->sumber_pemesanan,

            'nama_tamu' => $this->tamu->nama,
            'status_pernikahan' => $this->tamu->status_pernikahan,

            'tipe_kamar_id' => $this->tipe_kamar_id,
            'tipe_kamar' => $this->tipeKamar->nama_tipe,

            'jumlah_kamar' => $jumlahKamar,
            'kamar_id' => $this->kamar_id,
            'kamar_ids' => $kamars->pluck('id')->values(),
            'nomor_kamar' => $nomorKamars->first(),
            'nomor_kamars' => $nomorKamars,

            'perlu_kamar' => (
                $nomorKamars->count() < $jumlahKamar
                && in_array(
                    $this->status,
                    Reservasi::SEBELUM_CHECK_IN,
                    true
                )
            ),

            'tanggal_check_in' => $this->tanggal_check_in->toDateString(),
            'tanggal_check_out' => $this->tanggal_check_out->toDateString(),

            'jumlah_tamu' => $this->jumlah_tamu,

            'sarapan' => $this->sarapan,
            'merokok' => $this->merokok,
            'pakai_view' => true, // Kompatibilitas API lama; pemandangan selalu termasuk.

            'biaya_sarapan' => $this->biaya_sarapan,
            'biaya_view' => $this->biaya_view,
            'total_harga' => $this->total_harga,

            'permintaan_khusus' => $this->permintaan_khusus,
            'status' => $this->status,
            'status_tampil' => $this->statusTampil(),
            'pembayaran' => $this->pembayaran?->status,
            'alasan_penolakan' => $this->pembayaran?->status === 'ditolak'
                ? $this->pembayaran->catatan_verifikasi
                : null,

            'batas_pembayaran' => $this->batas_pembayaran?->toIso8601String(),
            'sisa_detik_pembayaran' => $this->sisaDetikBayar(),

            'url' => route('reservasi.show', $this->resource),
        ];
    }
}