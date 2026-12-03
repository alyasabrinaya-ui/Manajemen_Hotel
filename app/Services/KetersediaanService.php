<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use Illuminate\Support\Carbon;

class KetersediaanService
{
    public const TERSEDIA = 'tersedia';

    public const TERBATAS = 'terbatas';

    public const PENUH = 'penuh';

    public const TIDAK_DAPAT_DIPESAN = 'tidak_dapat_dipesan';

    /**
     * Jumlah kamar yang masih kosong untuk SEMUA malam pada rentang
     * [masuk, keluar). Malam check-out tidak dihitung, sehingga tanggal
     * check-out tamu sebelumnya bisa dipakai sebagai check-in berikutnya.
     */
    public function sisa(
        TipeKamar $tipe,
        string $masuk,
        string $keluar,
        bool $merokok,
        bool $view, // dipertahankan untuk kompatibilitas pemanggil lama
        ?int $abaikanReservasiId = null,
    ): int {
        // Kamar yang sedang perawatan tidak dihitung. Kamar "dibersihkan"
        // tetap dihitung karena statusnya sementara.
        // Semua kamar memiliki pemandangan; parameter $view hanya untuk kompatibilitas.
        $jumlahKamar = Kamar::where('tipe_kamar_id', $tipe->id)
            ->where('boleh_merokok', $merokok)
            ->where('status', '!=', 'perawatan')
            ->count();

        $reservasis = Reservasi::where('tipe_kamar_id', $tipe->id)
            ->where('merokok', $merokok)
            ->bentrok($masuk, $keluar)
            ->when(
                $abaikanReservasiId,
                fn ($q, $id) => $q->whereKeyNot($id)
            )
            ->get([
                'tanggal_check_in',
                'tanggal_check_out',
                'jumlah_kamar',
            ]);

        $tanggal = Carbon::parse($masuk)->startOfDay();
        $batas = Carbon::parse($keluar)->startOfDay();

        $sisaMinimum = null;

        while ($tanggal->lt($batas)) {
            $tanggalString = $tanggal->toDateString();

            $terpakai = $reservasis->filter(
                fn ($reservasi) => $reservasi->tanggal_check_in->toDateString() <= $tanggalString
                    && $reservasi->tanggal_check_out->toDateString() > $tanggalString
            )->sum('jumlah_kamar');

            $sisaHari = $jumlahKamar - $terpakai;

            $sisaMinimum = $sisaMinimum === null
                ? $sisaHari
                : min($sisaMinimum, $sisaHari);

            $tanggal->addDay();
        }

        return max(0, (int) ($sisaMinimum ?? 0));
    }

    /**
     * Kalender ketersediaan satu bulan, dihitung dari data aktual:
     * jumlah kamar fisik (kecuali perawatan) dikurangi reservasi yang
     * masih menahan kamar. Reservasi dibatalkan/kedaluwarsa tidak dihitung.
     *
     * Kamar dikelompokkan menurut tipe dan preferensi smoking. Pemandangan
     * tersedia untuk semua kamar dan bukan lagi pilihan reservasi.
     *
     * @return array{bulan: string, tipe_kamar_id: int|null, hari: list<array<string, mixed>>}
     */
    public function kalender(?TipeKamar $tipe, Carbon $bulan): array
    {
        $awal = $bulan->copy()->startOfMonth()->startOfDay();
        $akhir = $bulan->copy()->endOfMonth()->startOfDay();
        $hariIni = today();
        $terjauh = $hariIni->copy()->addDays((int) config('hotel.kalender_maks_hari', 365));

        // Kapasitas per kombinasi tipe kamar dan preferensi merokok.
        $kapasitas = Kamar::query()
            ->where('status', '!=', 'perawatan')
            ->when($tipe, fn ($q) => $q->where('tipe_kamar_id', $tipe->id))
            ->selectRaw('tipe_kamar_id, boleh_merokok, COUNT(*) AS jumlah')
            ->groupBy('tipe_kamar_id', 'boleh_merokok')
            ->get()
            ->mapWithKeys(fn ($baris) => [
                $this->kunci($baris->tipe_kamar_id, (bool) $baris->boleh_merokok) => (int) $baris->jumlah,
            ]);

        $total = (int) $kapasitas->sum();

        // Reservasi aktif yang beririsan dengan bulan ini.
        $reservasis = Reservasi::query()
            ->when($tipe, fn ($q) => $q->where('tipe_kamar_id', $tipe->id))
            ->bentrok($awal->toDateString(), $akhir->copy()->addDay()->toDateString())
            ->get([
                'tipe_kamar_id',
                'merokok',
                'tanggal_check_in',
                'tanggal_check_out',
                'jumlah_kamar',
            ]);

        $hari = [];

        for ($tanggal = $awal->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
            $tanggalString = $tanggal->toDateString();

            $terpakai = $reservasis
                ->filter(
                    fn ($r) => $r->tanggal_check_in->toDateString() <= $tanggalString
                        && $r->tanggal_check_out->toDateString() > $tanggalString
                )
                ->groupBy(fn ($r) => $this->kunci($r->tipe_kamar_id, (bool) $r->merokok))
                ->map(fn ($grup) => (int) $grup->sum('jumlah_kamar'));

            // Sisa dihitung per tipe dan preferensi merokok agar kapasitas
            // kamar smoking dan non-smoking tetap terpisah.
            $sisa = (int) $kapasitas
                ->map(fn ($jumlah, $kunci) => max(0, $jumlah - (int) ($terpakai[$kunci] ?? 0)))
                ->sum();

            $dapatDipesan = $total > 0
                && $tanggal->gte($hariIni)
                && $tanggal->lte($terjauh);

            $hari[] = [
                'tanggal' => $tanggalString,
                'total' => $total,
                'terpakai' => $total - $sisa,
                'sisa' => $sisa,
                'status' => $this->status($dapatDipesan, $total, $sisa),
            ];
        }

        return [
            'bulan' => $awal->format('Y-m'),
            'tipe_kamar_id' => $tipe?->id,
            'hari' => $hari,
        ];
    }

    private function status(bool $dapatDipesan, int $total, int $sisa): string
    {
        if (! $dapatDipesan) {
            return self::TIDAK_DAPAT_DIPESAN;
        }

        if ($sisa <= 0) {
            return self::PENUH;
        }

        // Terbatas bila tersisa sepertiga kamar atau kurang (minimal 1 kamar).
        $ambangTerbatas = max(1, (int) floor($total * 0.34));

        return $sisa <= $ambangTerbatas ? self::TERBATAS : self::TERSEDIA;
    }

    private function kunci(int $tipeId, bool $merokok): string
    {
        return $tipeId.'|'.(int) $merokok;
    }
}