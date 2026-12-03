<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Models\User;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LaporanController extends Controller
{
    public function dashboard()
    {
        $awalBulan = today()->startOfMonth();

        // Kamar dan okupansi
        $perStatus = Kamar::selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $statusKamar = collect(Kamar::STATUS)->mapWithKeys(fn ($s) => [$s => (int) ($perStatus[$s] ?? 0)]);
        $totalKamar = (int) $statusKamar->sum();
        $operasional = $totalKamar - $statusKamar['perawatan'];
        $okupansi = $operasional > 0 ? round($statusKamar['terisi'] / $operasional * 100, 1) : 0;

        // Pendapatan dari pembayaran yang valid
        $valid = fn () => Pembayaran::where('status', 'valid');
        $pendapatan = [
            'hari_ini' => (float) $valid()->where('tanggal_bayar', '>=', today())->where('tanggal_bayar', '<', today()->addDay())->sum('nominal'),
            'bulan_ini' => (float) $valid()->where('tanggal_bayar', '>=', $awalBulan)->sum('nominal'),
            'total' => (float) $valid()->sum('nominal'),
        ];

        // Grafik pendapatan 7 hari terakhir
        $bayar = Pembayaran::where('status', 'valid')->where('tanggal_bayar', '>=', today()->subDays(6))
            ->get(['nominal', 'tanggal_bayar'])
            ->groupBy(fn ($p) => $p->tanggal_bayar->toDateString());
        $grafik = collect(range(6, 0))->map(function (int $i) use ($bayar) {
            $hari = today()->subDays($i);

            return [
                'label' => $hari->format('d/m'),
                'nilai' => (float) ($bayar[$hari->toDateString()] ?? collect())->sum('nominal'),
            ];
        });
        $maksGrafik = max(1.0, (float) $grafik->max('nilai'));

        // Reservasi
        $perStatusReservasi = Reservasi::selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $semuaStatus = collect(Reservasi::STATUS)->mapWithKeys(fn ($s) => [$s => (int) ($perStatusReservasi[$s] ?? 0)]);

        // Pisahkan "menunggu pembayaran" (belum unggah bukti) dari
        // "menunggu konfirmasi" (bukti sudah diunggah, belum dicek resepsionis).
        $menungguKonfirmasi = Reservasi::where('status', 'menunggu_pembayaran')
            ->whereHas('pembayaran', fn ($q) => $q->where('status', 'menunggu'))->count();
        $ditolak = Reservasi::where('status', 'menunggu_pembayaran')
            ->whereHas('pembayaran', fn ($q) => $q->where('status', 'ditolak'))->count();
        $semuaStatus['menunggu_pembayaran'] = max(0, $semuaStatus['menunggu_pembayaran'] - $menungguKonfirmasi - $ditolak);
        $semuaStatus['menunggu_konfirmasi'] = $menungguKonfirmasi;
        $semuaStatus['pembayaran_ditolak'] = $ditolak;
        $statusReservasi = collect([
            'menunggu_pembayaran', 'menunggu_konfirmasi', 'pembayaran_ditolak', 'dikonfirmasi', 'check_in', 'selesai', 'dibatalkan', 'kedaluwarsa',
        ])->mapWithKeys(fn ($s) => [$s => $semuaStatus[$s]]);
        $maksStatusReservasi = max(1, (int) $statusReservasi->max());

        $bulanIni = fn () => Reservasi::whereNotIn('status', ['dibatalkan', 'kedaluwarsa'])
            ->whereDate('tanggal_check_in', '>=', $awalBulan->toDateString());
        $jumlahBulan = $bulanIni()->count();
        $tambahan = [
            'Sarapan' => $bulanIni()->where('sarapan', true)->count(),
            'Smoking room' => $bulanIni()->where('merokok', true)->count(),
        ];
        $pendapatanTambahan = (float) $bulanIni()->sum('biaya_sarapan') + (float) $bulanIni()->sum('biaya_view');

        $perTipe = TipeKamar::withCount([
            'reservasis as dipesan' => fn ($q) => $q->whereNotIn('status', ['dibatalkan', 'kedaluwarsa'])
                ->whereDate('tanggal_check_in', '>=', $awalBulan->toDateString()),
        ])->orderByDesc('dipesan')->get();
        $maksTipe = max(1, (int) $perTipe->max('dipesan'));

        $hari = today()->toDateString();
        // Check-in/check-out dihitung dari yang BENAR-BENAR sudah dicatat resepsionis,
        // bukan dari jadwal. Jadwal yang belum diproses dipisahkan.
        $ringkas = [
            'check_in_hari_ini' => Reservasi::whereDate('waktu_check_in', $hari)->count(),
            'check_out_hari_ini' => Reservasi::whereDate('waktu_check_out', $hari)->count(),
            'sedang_menginap' => Reservasi::where('status', 'check_in')->count(),
        ];
        $transaksiBulan = Pembayaran::where('status', 'valid')->where('tanggal_bayar', '>=', $awalBulan)->count();

        $pengguna = [
            'Admin' => User::role('admin')->count(),
            'Resepsionis' => User::role('resepsionis')->count(),
            'Tamu' => User::role('tamu')->count(),
        ];

        return view('admin.dashboard', compact(
            'statusKamar', 'totalKamar', 'okupansi', 'pendapatan', 'grafik', 'maksGrafik',
            'statusReservasi', 'maksStatusReservasi', 'jumlahBulan', 'tambahan', 'pendapatanTambahan',
            'perTipe', 'maksTipe', 'ringkas', 'pengguna', 'transaksiBulan'
        ));
    }

    public function index(Request $request)
    {
        $data = $request->validate([
            'awal' => ['nullable', 'date_format:Y-m-d', 'required_with:akhir'],
            'akhir' => ['nullable', 'date_format:Y-m-d', 'required_with:awal', 'after_or_equal:awal'],
        ]);
        $awal = $data['awal'] ?? today()->startOfMonth()->toDateString();
        $akhir = $data['akhir'] ?? today()->endOfMonth()->toDateString();
        $reservasi = Reservasi::with(['tamu', 'tipeKamar', 'kamar', 'kamars', 'pembayaran'])->whereDate('tanggal_check_in', '>=', $awal)->whereDate('tanggal_check_in', '<=', $akhir)
            ->orderBy('tanggal_check_in')->orderBy('id');
        $pembayaran = Pembayaran::with('reservasi.tamu')->where('status', 'valid')
            ->where('tanggal_bayar', '>=', $awal.' 00:00:00')
            ->where('tanggal_bayar', '<', Carbon::parse($akhir)->addDay()->startOfDay())
            ->orderBy('tanggal_bayar')->orderBy('id');
        $jumlah = (clone $reservasi)->count();
        $pendapatan = (clone $pembayaran)->sum('nominal');

        if ($request->routeIs('admin.laporan.pdf')) {
            return $this->pdf('admin.laporan-pdf', [
                'awal' => $awal, 'akhir' => $akhir, 'jumlah' => $jumlah, 'pendapatan' => $pendapatan,
                'reservasi' => $reservasi->get(), 'pembayaran' => $pembayaran->get(),
            ], "laporan-hotel-{$awal}-{$akhir}.pdf");
        }

        $reservasi = $reservasi->paginate(12, ['*'], 'halaman_reservasi')->withQueryString();
        $pembayaran = $pembayaran->paginate(12, ['*'], 'halaman_pembayaran')->withQueryString();

        return view('admin.laporan', compact('awal', 'akhir', 'jumlah', 'pendapatan', 'reservasi', 'pembayaran'));
    }

    private function pdf(string $view, array $data, string $nama)
    {
        $pdf = new Dompdf;
        $pdf->loadHtml(view($view, $data)->render());
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}