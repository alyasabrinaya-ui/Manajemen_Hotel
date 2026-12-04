<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function __construct(private ReservasiService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->can('lihat laporan')) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->can('kelola reservasi')) {
            return redirect()->route('resepsionis.dashboard');
        }

        return redirect()->route('tamu.dashboard');
    }

    public function tamu(Request $request)
    {
        // Reservasi yang batas bayarnya lewat langsung dibatalkan saat halaman dibuka.
        $this->service->kedaluwarsakanSemua();

        $user = $request->user();
        $reservasis = Reservasi::with(['tipeKamar', 'kamar', 'pembayaran'])
            ->whereHas('tamu', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('id')->get();

        $aktif = $reservasis->firstWhere('status', 'check_in');
        $berikutnya = $reservasis->whereIn('status', Reservasi::SEBELUM_CHECK_IN)
            ->sortBy(fn (Reservasi $r) => $r->tanggal_check_in->timestamp)->first();
        $terakhir = $reservasis->take(5);
        $rekomendasi = $this->rekomendasi();

        return view('dashboard.tamu', compact('user', 'aktif', 'berikutnya', 'terakhir', 'rekomendasi'));
    }

    public function resepsionis(Request $request)
    {
        $this->service->kedaluwarsakanSemua();

        $hari = today()->toDateString();

        // Pencarian reservasi: dengan kode (boleh lengkap "ArunaStay-1234567890"
        // atau 10 digitnya saja), dengan tanggal, atau keduanya sekaligus.
        // Tanggal bisa berdasarkan kapan reservasi dibuat (tanggal booking),
        // tanggal check-in, atau tanggal check-out.
        $kolomTanggal = [
            'dipesan' => 'created_at',
            'check_in' => 'tanggal_check_in',
            'check_out' => 'tanggal_check_out',
        ];

        $dataCari = $request->validate([
            'kode' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jenis_tanggal' => ['nullable', 'in:'.implode(',', array_keys($kolomTanggal))],
        ]);

        $kodeCari = trim((string) ($dataCari['kode'] ?? ''));
        $tanggalCari = $dataCari['tanggal'] ?? null;
        $jenisTanggal = $dataCari['jenis_tanggal'] ?? 'dipesan';
        $hasilCari = null;

        if ($kodeCari !== '' || $tanggalCari) {
            $like = '%'.addcslashes($kodeCari, '%_\\');

            $hasilCari = Reservasi::with(['tamu', 'tipeKamar', 'kamars', 'kamar'])
                ->when($kodeCari !== '', fn ($q) => $q->where(fn ($k) => $k
                    ->where('kode_reservasi', $kodeCari)
                    ->orWhere('kode_reservasi', 'like', $like)))
                ->when($tanggalCari, fn ($q) => $q->whereDate($kolomTanggal[$jenisTanggal], $tanggalCari))
                ->orderByDesc('id')
                ->limit(50)
                ->get();
        }

        $perStatus = Kamar::selectRaw('status, COUNT(*) AS jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $statusKamar = collect(Kamar::STATUS)->mapWithKeys(fn ($s) => [$s => (int) ($perStatus[$s] ?? 0)]);
        $totalKamar = (int) $statusKamar->sum();
        $operasional = $totalKamar - $statusKamar['perawatan'];
        $okupansi = $operasional > 0 ? round($statusKamar['terisi'] / $operasional * 100) : 0;

        $checkInHariIni = Reservasi::with(['tamu', 'tipeKamar', 'kamar'])
            ->whereDate('tanggal_check_in', $hari)
            ->whereIn('status', ['menunggu_pembayaran', 'dikonfirmasi', 'check_in'])
            ->orderBy('id')->get();
        $checkOutHariIni = Reservasi::with(['tamu', 'kamar'])
            ->whereDate('tanggal_check_out', '<=', $hari)->where('status', 'check_in')->orderBy('id')->get();
        $menungguVerifikasi = Reservasi::with(['tamu', 'tipeKamar'])
            ->where('status', 'menunggu_pembayaran')
            ->whereHas('pembayaran', fn ($q) => $q->where('status', 'menunggu'))
            ->orderBy('id')->limit(8)->get();
        $belumAdaKamar = Reservasi::with([
                'tamu',
                'tipeKamar',
                'kamars',
            ])
            ->whereNull('kamar_id')
            ->whereDoesntHave('kamars')
            ->whereIn('status', Reservasi::SEBELUM_CHECK_IN)
            ->whereDate(
                'tanggal_check_in',
                '<=',
                today()->addDays(3)->toDateString()
            )
            ->orderBy('tanggal_check_in')
            ->limit(8)
            ->get();
        $perluDibersihkan = Kamar::with('tipeKamar')->where('status', 'dibersihkan')->orderBy('nomor_kamar')->get();
        $tipeKamars = TipeKamar::orderBy('harga_per_malam')->get();

        return view('dashboard.resepsionis', compact(
            'statusKamar', 'totalKamar', 'okupansi', 'checkInHariIni', 'checkOutHariIni',
            'menungguVerifikasi', 'belumAdaKamar', 'perluDibersihkan', 'tipeKamars',
            'kodeCari', 'tanggalCari', 'jenisTanggal', 'hasilCari'
        ));
    }

    private function rekomendasi(): Collection
    {
        $semua = TipeKamar::withCount([
            'reservasis as dipesan' => fn ($q) => $q->whereNotIn('status', ['dibatalkan', 'kedaluwarsa']),
        ])->get();

        if ($semua->isEmpty()) {
            return collect();
        }

        $populer = $semua->sortBy([['dipesan', 'desc'], ['harga_per_malam', 'asc']])->first();
        $keluarga = $semua->where('id', '!=', $populer->id)->sortByDesc('kapasitas')->first();
        $dipakai = array_filter([$populer->id, $keluarga?->id]);
        $eksklusif = $semua->whereNotIn('id', $dipakai)->sortByDesc('harga_per_malam')->first();

        return collect([
            ['label' => 'Paling diminati', 'tipe' => $populer],
            $keluarga ? ['label' => 'Cocok untuk keluarga', 'tipe' => $keluarga] : null,
            $eksklusif ? ['label' => 'Pengalaman eksklusif', 'tipe' => $eksklusif] : null,
        ])->filter()->values();
    }
}