<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Models\User;
use App\Support\XlsxWriter;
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
        $semuaStatus['menunggu_pembayaran'] = max(0, $semuaStatus['menunggu_pembayaran'] - $menungguKonfirmasi);
        $semuaStatus['menunggu_konfirmasi'] = $menungguKonfirmasi;
        $statusReservasi = collect([
            'menunggu_pembayaran', 'menunggu_konfirmasi', 'dikonfirmasi', 'check_in', 'selesai', 'dibatalkan', 'kedaluwarsa',
        ])->mapWithKeys(fn ($s) => [$s => $semuaStatus[$s]]);
        $maksStatusReservasi = max(1, (int) $statusReservasi->max());

        // Layanan tambahan hanya dihitung dari reservasi yang pembayarannya sudah
        // dikonfirmasi bulan ini (sumber yang sama dengan kartu Pendapatan), jadi
        // reservasi yang belum dibayar tidak ikut masuk.
        $bulanIni = fn () => Reservasi::whereHas('pembayaran', fn ($q) => $q
            ->where('status', 'valid')
            ->where('tanggal_bayar', '>=', $awalBulan));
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
        $pembayaran = Pembayaran::with(['reservasi.tamu', 'reservasi.pembayaran'])->where('status', 'valid')
            ->where('tanggal_bayar', '>=', $awal.' 00:00:00')
            ->where('tanggal_bayar', '<', Carbon::parse($akhir)->addDay()->startOfDay())
            ->orderBy('tanggal_bayar')->orderBy('id');
        $jumlah = (clone $reservasi)->count();
        $pendapatan = (clone $pembayaran)->sum('nominal');

        if ($request->routeIs('admin.laporan.pdf', 'admin.laporan.excel')) {
            $dataLaporan = [
                'awal' => $awal, 'akhir' => $akhir, 'jumlah' => $jumlah, 'pendapatan' => (float) $pendapatan,
                'reservasi' => $reservasi->get(), 'pembayaran' => $pembayaran->get(),
                'dicetak' => now(), 'petugas' => $request->user()->name,
            ];

            return $request->routeIs('admin.laporan.pdf')
                ? $this->pdf('admin.laporan-pdf', $dataLaporan, "laporan-hotel-{$awal}-{$akhir}.pdf")
                : $this->excel($dataLaporan, "laporan-hotel-{$awal}-{$akhir}.xlsx");
        }

        $reservasi = $reservasi->paginate(12, ['*'], 'halaman_reservasi')->withQueryString();
        $pembayaran = $pembayaran->paginate(12, ['*'], 'halaman_pembayaran')->withQueryString();

        return view('admin.laporan', compact('awal', 'akhir', 'jumlah', 'pendapatan', 'reservasi', 'pembayaran'));
    }

    private function pdf(string $view, array $data, string $nama)
    {
        $pdf = new Dompdf(['defaultFont' => 'DejaVu Sans']);
        $pdf->loadHtml(view($view, $data)->render());
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        // Footer di setiap halaman: nama hotel dan nomor halaman.
        $canvas = $pdf->getCanvas();
        $font = $pdf->getFontMetrics()->getFont('DejaVu Sans', 'normal');
        $y = $canvas->get_height() - 26;
        $abu = [0.42, 0.45, 0.50];
        $canvas->page_text(36, $y, config('hotel.nama').' · Laporan hotel', $font, 8, $abu);
        $canvas->page_text($canvas->get_width() - 110, $y, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, $abu);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$nama.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /** Laporan dalam format Excel (.xlsx): sheet Ringkasan, Reservasi, dan Pembayaran. */
    private function excel(array $data, string $nama)
    {
        $reservasi = $data['reservasi'];
        $pembayaran = $data['pembayaran'];
        $periode = Carbon::parse($data['awal'])->locale('id')->translatedFormat('d F Y').' – '.Carbon::parse($data['akhir'])->locale('id')->translatedFormat('d F Y');

        // Sheet 1: ringkasan
        $perStatus = $reservasi->groupBy(fn ($r) => $r->labelStatus())->map->count()->sortKeys();
        $ringkasan = [
            [[config('hotel.nama'), 'judul']],
            [['Laporan reservasi & pendapatan', 'tebal']],
            [['Periode: '.$periode, 'catatan']],
            [['Dicetak: '.$data['dicetak']->copy()->locale('id')->translatedFormat('d F Y H:i').' WIB oleh '.$data['petugas'], 'catatan']],
            [],
            [['Ringkasan', 'kepala'], ['Nilai', 'kepala']],
            [['Jumlah reservasi (tanggal check-in dalam periode)', 'teks'], [(int) $data['jumlah'], 'angka']],
            [['Jumlah pembayaran valid', 'teks'], [$pembayaran->count(), 'angka']],
            [['Total pendapatan', 'total_label'], [(float) $data['pendapatan'], 'total_rupiah']],
            [],
            [['Reservasi menurut status', 'kepala'], ['Jumlah', 'kepala']],
        ];
        foreach ($perStatus as $status => $jumlah) {
            $ringkasan[] = [[$status, 'teks'], [(int) $jumlah, 'angka']];
        }
        $ringkasan[] = [];
        $ringkasan[] = [['Pendapatan dihitung dari pembayaran berstatus valid menurut tanggal bayar.', 'catatan']];

        // Sheet 2: reservasi
        $barisReservasi = [[
            ['No', 'kepala'], ['Kode reservasi', 'kepala'], ['Tamu', 'kepala'], ['Tipe kamar', 'kepala'], ['Nomor kamar', 'kepala'],
            ['Check-in', 'kepala'], ['Check-out', 'kepala'], ['Malam', 'kepala'], ['Total (Rp)', 'kepala'], ['Status', 'kepala'],
        ]];
        foreach ($reservasi as $i => $r) {
            $barisReservasi[] = [
                [$i + 1, 'angka'],
                [$r->kode_reservasi, 'teks'],
                [$r->tamu->nama ?? '-', 'teks'],
                [$r->tipeKamar->nama_tipe ?? '-', 'teks'],
                [$r->daftarKamar()->pluck('nomor_kamar')->implode(', ') ?: 'Belum ditetapkan', 'teks'],
                [$r->tanggal_check_in, 'tanggal'],
                [$r->tanggal_check_out, 'tanggal'],
                [(int) abs($r->tanggal_check_in->diffInDays($r->tanggal_check_out)), 'angka'],
                [(float) $r->total_harga, 'rupiah'],
                [$r->labelStatus(), 'teks'],
            ];
        }

        // Sheet 3: pembayaran valid + baris total
        $barisBayar = [[
            ['No', 'kepala'], ['Kode reservasi', 'kepala'], ['Tamu', 'kepala'], ['Tanggal bayar', 'kepala'],
            ['Metode', 'kepala'], ['Nominal (Rp)', 'kepala'], ['Status reservasi', 'kepala'],
        ]];
        foreach ($pembayaran as $i => $p) {
            $barisBayar[] = [
                [$i + 1, 'angka'],
                [$p->reservasi->kode_reservasi, 'teks'],
                [$p->reservasi->tamu->nama ?? '-', 'teks'],
                [$p->tanggal_bayar, 'waktu'],
                [ucfirst((string) $p->metode), 'teks'],
                [(float) $p->nominal, 'rupiah'],
                [$p->reservasi->labelStatus(), 'teks'],
            ];
        }
        $barisBayar[] = [
            ['', 'total_label'], ['', 'total_label'], ['', 'total_label'], ['', 'total_label'],
            ['Total pendapatan', 'total_label'], [(float) $data['pendapatan'], 'total_rupiah'], ['', 'total_label'],
        ];

        $berkas = tempnam(sys_get_temp_dir(), 'lap');

        try {
            (new XlsxWriter)
                ->tambahSheet('Ringkasan', $ringkasan, [52, 22])
                ->tambahSheet('Reservasi', $barisReservasi, [6, 26, 26, 18, 18, 13, 13, 8, 18, 22], 1)
                ->tambahSheet('Pembayaran', $barisBayar, [6, 26, 26, 19, 14, 18, 22], 1)
                ->simpan($berkas);
        } catch (\Throwable $e) {
            @unlink($berkas);

            return back()->withErrors(['laporan' => 'File Excel gagal dibuat: '.$e->getMessage()]);
        }

        return response()->download($berkas, $nama, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend(true);
    }
}