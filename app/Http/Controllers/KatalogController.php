<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservasiRequest;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Services\KetersediaanService;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'tipe_kamar_id' => ['nullable', 'integer', 'exists:tipe_kamars,id'],
            'harga_min' => ['nullable', 'numeric', 'min:0'],
            'harga_max' => ['nullable', 'numeric', 'min:0'],
            'kapasitas' => ['nullable', 'integer', 'min:1'],
        ]);

        if (isset($data['harga_min'], $data['harga_max'])) {
            $request->validate(['harga_max' => 'gte:harga_min']);
        }

        $daftarTipe = TipeKamar::orderBy('harga_per_malam')
            ->get(['id', 'nama_tipe']);

        $tipeKamars = TipeKamar::orderBy('harga_per_malam')
            ->when(isset($data['tipe_kamar_id']), fn ($q) => $q->whereKey($data['tipe_kamar_id']))
            ->when(isset($data['harga_min']), fn ($q) => $q->where('harga_per_malam', '>=', $data['harga_min']))
            ->when(isset($data['harga_max']), fn ($q) => $q->where('harga_per_malam', '<=', $data['harga_max']))
            ->when(isset($data['kapasitas']), fn ($q) => $q->where('kapasitas', '>=', $data['kapasitas']))
            // Tampilkan lebih banyak tipe kamar sekaligus di beranda publik.
            ->paginate(9)
            ->withQueryString();

        return view('katalog.index', compact('tipeKamars', 'daftarTipe'));
    }

    public function show(Request $request, TipeKamar $tipeKamar)
    {
        $tipeKamar->load('fotos');

        // Nomor kamar hanya ada setelah resepsionis/sistem menetapkannya pada
        // reservasi; tampilkan milik tamu yang sedang login (bila ada).
        $nomorKamarSaya = collect();

        if ($request->user()?->can('lihat reservasi sendiri')) {
            $nomorKamarSaya = Reservasi::with('kamars')
                ->where('tipe_kamar_id', $tipeKamar->id)
                ->whereIn('status', [...Reservasi::SEBELUM_CHECK_IN, 'check_in'])
                ->whereHas('tamu', fn ($q) => $q->where('user_id', $request->user()->id))
                ->get()
                ->flatMap(fn (Reservasi $r) => $r->kamars->pluck('nomor_kamar'))
                ->unique()
                ->values();
        }

        $daftarTipe = TipeKamar::orderBy('harga_per_malam')->get(['id', 'nama_tipe']);

        return view('katalog.show', compact('tipeKamar', 'nomorKamarSaya', 'daftarTipe'));
    }

    /**
     * JSON kalender ketersediaan satu bulan. Publik: pengunjung dapat melihat
     * ketersediaan tanpa membuka halaman pencarian atau login.
     */
    public function kalender(Request $request, KetersediaanService $ketersediaan)
    {
        $data = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m'],
            'tipe_kamar_id' => ['nullable', 'integer', 'exists:tipe_kamars,id'],
        ]);

        $bulan = isset($data['bulan'])
            ? Carbon::createFromFormat('Y-m-d', $data['bulan'].'-01')->startOfDay()
            : today()->startOfMonth();

        $tipe = isset($data['tipe_kamar_id'])
            ? TipeKamar::findOrFail($data['tipe_kamar_id'])
            : null;

        return response()->json($ketersediaan->kalender($tipe, $bulan));
    }

    public function tersedia(
        Request $request,
        KetersediaanService $ketersediaan,
        ReservasiService $reservasi
    ) {
        $tipeKamars = TipeKamar::orderBy('harga_per_malam')->get();
        $data = [];
        $hasil = null;
        $malam = 0;

        if ($request->hasAny(array_keys(ReservasiRequest::tanggal()))) {
            $data = $request->validate([
                ...ReservasiRequest::tanggal(),
                ...ReservasiRequest::pilihan(),
                'tipe_kamar_id' => ['nullable', 'integer', 'exists:tipe_kamars,id'],
            ]);

            $masuk = $data['tanggal_check_in'];
            $keluar = $data['tanggal_check_out'];
            $jumlahKamar = (int) ($data['jumlah_kamar'] ?? 1);

            $malam = (int) Carbon::parse($masuk)->diffInDays(Carbon::parse($keluar));

            if ($malam > Pengaturan::angka('maks_malam')) {
                throw ValidationException::withMessages([
                    'tanggal_check_out' => 'Lama menginap maksimal '
                        . Pengaturan::angka('maks_malam') . ' malam.',
                ]);
            }

            $sarapan = filter_var($data['sarapan'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $merokok = filter_var($data['merokok'] ?? false, FILTER_VALIDATE_BOOLEAN);

            $hasil = $tipeKamars
                ->when(
                    $data['tipe_kamar_id'] ?? null,
                    fn ($daftar, $id) => $daftar->where('id', (int) $id)
                )
                ->filter(fn (TipeKamar $tipe) =>
                    ($tipe->kapasitas * $jumlahKamar) >= (int) $data['jumlah_tamu']
                )
                ->map(function (TipeKamar $tipe) use (
                    $ketersediaan,
                    $reservasi,
                    $masuk,
                    $keluar,
                    $merokok,
                    $sarapan,
                    $malam,
                    $jumlahKamar
                ) {
                    return [
                        'tipe' => $tipe,
                        'sisa' => $ketersediaan->sisa(
                            $tipe,
                            $masuk,
                            $keluar,
                            $merokok,
                            true
                        ),
                        'biaya' => $reservasi->hitungBiaya(
                            $tipe,
                            $malam,
                            $sarapan,
                            true,
                            $jumlahKamar
                        ),
                    ];
                })
                ->filter(fn (array $item) => $item['sisa'] >= $jumlahKamar)
                ->values();
        }

        return view('katalog.tersedia', compact(
            'tipeKamars',
            'hasil',
            'data',
            'malam'
        ));
    }


        /**
     * JSON: sisa kamar tiap tipe untuk tanggal dan pilihan tertentu.
     * Dipakai form walk-in agar tipe yang penuh tidak bisa dipilih.
     */
    public function sisaTipe(Request $request, KetersediaanService $ketersediaan)
    {
        $data = $request->validate([
            'tanggal_check_in' => ['required', 'date_format:Y-m-d'],
            'tanggal_check_out' => ['required', 'date_format:Y-m-d', 'after:tanggal_check_in'],
            'merokok' => ['nullable', 'boolean'],
        ]);

        $merokok = filter_var($data['merokok'] ?? false, FILTER_VALIDATE_BOOLEAN);

        return response()->json(
            TipeKamar::orderBy('harga_per_malam')->get()->mapWithKeys(
                fn (TipeKamar $tipe) => [
                    $tipe->id => $ketersediaan->sisa(
                        $tipe,
                        $data['tanggal_check_in'],
                        $data['tanggal_check_out'],
                        $merokok,
                        true
                    ),
                ]
            )
        );
    }

    public function ringkasan(
        Request $request,
        KetersediaanService $ketersediaan,
        ReservasiService $reservasi
    ) {
        // Admin mengelola hotel, bukan menerima reservasi tamu.
        abort_if(
            $request->user()
                && ! $request->user()->can('buat reservasi')
                && ! $request->user()->can('kelola reservasi'),
            403,
            'Akun admin tidak membuat reservasi. Reservasi ditangani tamu dan resepsionis.'
        );

        $data = $request->validate([
            ...ReservasiRequest::tanggal(),
            ...ReservasiRequest::pilihan(),
            'tipe_kamar_id' => ['required', 'integer', 'exists:tipe_kamars,id'],
        ]);

        // Pengunjung boleh melihat ringkasan dan total harga lebih dulu.
        // Setelah masuk/daftar, ia kembali ke halaman ini untuk mengisi data tamu.
        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $tipe = TipeKamar::findOrFail($data['tipe_kamar_id']);

        $jumlahKamar = (int) ($data['jumlah_kamar'] ?? 1);
        $jumlahTamu = (int) $data['jumlah_tamu'];

        if ($tipe->kapasitas * $jumlahKamar < $jumlahTamu) {
            throw ValidationException::withMessages([
                'jumlah_tamu' => 'Kapasitas kamar tidak mencukupi jumlah tamu.',
            ]);
        }

        $masuk = $data['tanggal_check_in'];
        $keluar = $data['tanggal_check_out'];
        $malam = (int) Carbon::parse($masuk)->diffInDays(Carbon::parse($keluar));

        if ($malam > Pengaturan::angka('maks_malam')) {
            throw ValidationException::withMessages([
                'tanggal_check_out' => 'Lama menginap maksimal '
                    . Pengaturan::angka('maks_malam') . ' malam.',
            ]);
        }

        $sarapan = filter_var($data['sarapan'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $merokok = filter_var($data['merokok'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $sisa = $ketersediaan->sisa(
            $tipe,
            $masuk,
            $keluar,
            $merokok,
            true
        );

        if ($sisa < $jumlahKamar) {
            throw ValidationException::withMessages([
                'jumlah_kamar' => 'Kamar tidak mencukupi. Sisa kamar tersedia: ' . $sisa . '.',
            ]);
        }

        $biaya = $reservasi->hitungBiaya(
            $tipe,
            $malam,
            $sarapan,
            true,
            $jumlahKamar
        );

        return view('reservasi.ringkasan', compact(
            'data',
            'tipe',
            'jumlahKamar',
            'jumlahTamu',
            'malam',
            'sarapan',
            'merokok',
            'biaya'
        ));
    }
}