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

    /**
     * Daftar kamar tersedia untuk rentang tanggal. Preferensi sarapan dan
     * merokok TIDAK dipilih di sini: keduanya dipilih pada form reservasi.
     */
    public function tersedia(
        Request $request,
        KetersediaanService $ketersediaan,
        ReservasiService $reservasi
    ) {
        $tipeKamars = TipeKamar::orderBy('harga_per_malam')->get();
        $data = [];
        $hasil = null;
        $malam = 0;

        if ($request->hasAny(['tanggal_check_in', 'tanggal_check_out'])) {
            $data = $request->validate([
                'tanggal_check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'tanggal_check_out' => ['required', 'date_format:Y-m-d', 'after:tanggal_check_in'],
                'jumlah_tamu' => ['nullable', 'integer', 'min:1', 'max:1000'],
                'jumlah_kamar' => ['nullable', 'integer', 'min:1', 'max:100'],
                'tipe_kamar_id' => ['nullable', 'integer', 'exists:tipe_kamars,id'],
            ]);

            $masuk = $data['tanggal_check_in'];
            $keluar = $data['tanggal_check_out'];
            $jumlahKamar = (int) ($data['jumlah_kamar'] ?? 1);
            $jumlahTamu = isset($data['jumlah_tamu']) ? (int) $data['jumlah_tamu'] : null;

            $malam = (int) Carbon::parse($masuk)->diffInDays(Carbon::parse($keluar));

            if ($malam > Pengaturan::angka('maks_malam')) {
                throw ValidationException::withMessages([
                    'tanggal_check_out' => 'Lama menginap maksimal '
                        . Pengaturan::angka('maks_malam') . ' malam.',
                ]);
            }

            $hasil = $tipeKamars
                ->when(
                    $data['tipe_kamar_id'] ?? null,
                    fn ($daftar, $id) => $daftar->where('id', (int) $id)
                )
                ->filter(fn (TipeKamar $tipe) => $jumlahTamu === null
                    || ($tipe->kapasitas * $jumlahKamar) >= $jumlahTamu)
                ->map(function (TipeKamar $tipe) use (
                    $ketersediaan,
                    $reservasi,
                    $masuk,
                    $keluar,
                    $malam,
                    $jumlahKamar
                ) {
                    // Kamar non-smoking dan smoking dihitung terpisah; tipe
                    // tampil bila salah satunya masih cukup.
                    $sisa = max(
                        $ketersediaan->sisa($tipe, $masuk, $keluar, false, true),
                        $ketersediaan->sisa($tipe, $masuk, $keluar, true, true)
                    );

                    return [
                        'tipe' => $tipe,
                        'sisa' => $sisa,
                        'biaya' => $reservasi->hitungBiaya($tipe, $malam, false, true, $jumlahKamar),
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

    /**
     * Isi tanggal bawaan (hari ini dan besok) bila form dibuka langsung dari
     * halaman detail kamar tanpa memilih tanggal.
     */
    private function isiTanggalBawaan(Request $request): void
    {
        $masuk = $request->input('tanggal_check_in');

        if (blank($masuk)) {
            $masuk = today()->toDateString();
            $request->merge(['tanggal_check_in' => $masuk]);
        }

        if (blank($request->input('tanggal_check_out'))) {
            try {
                $keluar = Carbon::createFromFormat('!Y-m-d', (string) $masuk)->addDay()->toDateString();
            } catch (\Throwable) {
                $keluar = null;
            }

            if ($keluar) {
                $request->merge(['tanggal_check_out' => $keluar]);
            }
        }
    }

    private function aturanForm(): array
    {
        return [
            'tipe_kamar_id' => ['required', 'integer', 'exists:tipe_kamars,id'],
            'tanggal_check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'tanggal_check_out' => ['required', 'date_format:Y-m-d', 'after:tanggal_check_in'],
            'jumlah_tamu' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'jumlah_kamar' => ['nullable', 'integer', 'min:1', 'max:100'],
            ...ReservasiRequest::pilihan(),
        ];
    }

    /**
     * Hitung malam, sisa kamar (non-smoking dan smoking), biaya, dan pesan
     * peringatan untuk pilihan tamu saat ini. Dipakai halaman form reservasi
     * dan endpoint JSON pembaruan harga langsung.
     */
    private function hitungForm(
        TipeKamar $tipe,
        array $data,
        KetersediaanService $ketersediaan,
        ReservasiService $reservasi
    ): array {
        $masuk = $data['tanggal_check_in'];
        $keluar = $data['tanggal_check_out'];
        $jumlahKamar = (int) ($data['jumlah_kamar'] ?? 1);
        $jumlahTamu = (int) ($data['jumlah_tamu'] ?? min(2, $tipe->kapasitas * $jumlahKamar));
        $malam = (int) Carbon::parse($masuk)->diffInDays(Carbon::parse($keluar));

        $sisaNon = $ketersediaan->sisa($tipe, $masuk, $keluar, false, true);
        $sisaSmoking = $ketersediaan->sisa($tipe, $masuk, $keluar, true, true);

        $sarapan = filter_var($data['sarapan'] ?? false, FILTER_VALIDATE_BOOLEAN);

        // Tanpa pilihan eksplisit: non-smoking, atau smoking bila non-smoking penuh.
        $merokok = isset($data['merokok'])
            ? filter_var($data['merokok'], FILTER_VALIDATE_BOOLEAN)
            : ($sisaNon < $jumlahKamar && $sisaSmoking >= $jumlahKamar);

        $sisa = $merokok ? $sisaSmoking : $sisaNon;
        $maksMalam = Pengaturan::angka('maks_malam');
        $pesan = null;

        if ($malam > $maksMalam) {
            $pesan = 'Lama menginap maksimal ' . $maksMalam . ' malam.';
        } elseif ($tipe->kapasitas * $jumlahKamar < $jumlahTamu) {
            $pesan = 'Kapasitas kamar tidak mencukupi. ' . $jumlahKamar . ' kamar '
                . $tipe->nama_tipe . ' menampung maksimal '
                . ($tipe->kapasitas * $jumlahKamar) . ' tamu.';
        } elseif ($sisa < $jumlahKamar) {
            $pesan = 'Kamar ' . ($merokok ? 'smoking' : 'non-smoking')
                . ' tidak mencukupi untuk tanggal ini. Sisa: ' . $sisa . ' kamar.';
        }

        return [
            'malam' => $malam,
            'jumlah_kamar' => $jumlahKamar,
            'jumlah_tamu' => $jumlahTamu,
            'sarapan' => $sarapan,
            'merokok' => $merokok,
            'sisa_non' => $sisaNon,
            'sisa_smoking' => $sisaSmoking,
            'biaya' => $reservasi->hitungBiaya($tipe, $malam, $sarapan, true, $jumlahKamar),
            'pesan' => $pesan,
        ];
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

        $this->isiTanggalBawaan($request);
        $data = $request->validate($this->aturanForm());

        // Pengunjung boleh melihat form dan total harga lebih dulu. Setelah
        // masuk/daftar, ia kembali ke halaman ini untuk mengisi data tamu.
        if (! $request->user()) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        $tipe = TipeKamar::findOrFail($data['tipe_kamar_id']);
        $hitung = $this->hitungForm($tipe, $data, $ketersediaan, $reservasi);

        return view('reservasi.ringkasan', [
            'data' => $data,
            'tipe' => $tipe,
            'jumlahKamar' => $hitung['jumlah_kamar'],
            'jumlahTamu' => $hitung['jumlah_tamu'],
            'malam' => $hitung['malam'],
            'sarapan' => $hitung['sarapan'],
            'merokok' => $hitung['merokok'],
            'biaya' => $hitung['biaya'],
            'sisaNon' => $hitung['sisa_non'],
            'sisaSmoking' => $hitung['sisa_smoking'],
            'pesan' => $hitung['pesan'],
            'hargaSarapan' => Pengaturan::angka('sarapan_per_malam'),
            'maksMalam' => Pengaturan::angka('maks_malam'),
        ]);
    }

    /**
     * JSON: hitung ulang malam, sisa kamar, dan biaya saat tamu mengubah
     * tanggal, jumlah, sarapan, atau preferensi merokok pada form reservasi.
     */
    public function hitung(
        Request $request,
        KetersediaanService $ketersediaan,
        ReservasiService $reservasi
    ) {
        $data = $request->validate($this->aturanForm());
        $tipe = TipeKamar::findOrFail($data['tipe_kamar_id']);

        return response()->json($this->hitungForm($tipe, $data, $ketersediaan, $reservasi));
    }

    /**
     * Tamu belum masuk: simpan pilihan form ini sebagai tujuan setelah login
     * (atau daftar), supaya sarapan/merokok/tanggal yang dipilih tidak hilang.
     */
    public function masuk(Request $request)
    {
        $this->isiTanggalBawaan($request);
        $data = $request->validate($this->aturanForm());

        $request->session()->put('url.intended', route('reservasi.ringkasan', $data));

        return redirect()->route(
            $request->input('tujuan') === 'daftar' ? 'register' : 'login'
        );
    }
}