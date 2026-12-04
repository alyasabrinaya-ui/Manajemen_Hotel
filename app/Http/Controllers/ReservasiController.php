<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservasiRequest;
use App\Http\Resources\ReservasiResource;
use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Services\ReservasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ReservasiController extends Controller
{
    public function __construct(
        private ReservasiService $service
    ) {}

    public function halaman(Request $request)
    {
        Gate::authorize('viewAny', Reservasi::class);

        $operasional = $request->user()->can('kelola reservasi');

        $tipeKamars = $operasional
            ? TipeKamar::orderBy('harga_per_malam')->get()
            : collect();

        return view(
            'reservasi.index',
            compact('operasional', 'tipeKamars')
        );
    }

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Reservasi::class);

        // Daftar selalu memuat status terbaru: yang waktunya habis sudah dibatalkan.
        $this->service->kedaluwarsakanSemua();

        $data = $request->validate([
            'status' => [
                'nullable',
                Rule::in(Reservasi::STATUS),
            ],
        ]);

        return ReservasiResource::collection(
            Reservasi::with([
                'tamu',
                'tipeKamar',
                'kamar',
                'kamars',
                'pembayaran',
            ])
                ->when(
                    ! $request->user()->can('kelola reservasi'),
                    fn ($q) => $q->whereHas(
                        'tamu',
                        fn ($q) => $q->where(
                            'user_id',
                            $request->user()->id
                        )
                    )
                )
                ->when(
                    $data['status'] ?? null,
                    fn ($q, $status) => $q->where('status', $status)
                )
                ->orderByDesc('id')
                ->paginate(10)
                ->withQueryString()
        );
    }

    public function show(Request $request, Reservasi $reservasi)
    {
        Gate::authorize('view', $reservasi);

        // Cadangan bila penjadwal belum sempat berjalan: reservasi yang batas
        // bayarnya habis langsung ditandai kedaluwarsa saat dibuka.
        if ($this->service->kedaluwarsakanJikaLewat($reservasi)) {
            $reservasi->refresh();
        }

        $reservasi->load([
            'tamu',
            'tipeKamar',
            'kamar',
            'kamars',
            'pembayaran',
        ]);

        if ($request->routeIs('api.*')) {
            return new ReservasiResource($reservasi);
        }

        // Hanya kamar yang cocok, kosong pada tanggal tersebut, dan tidak
        // sedang dibersihkan / perawatan yang bisa dipilih resepsionis.
        $kamarPilihan = collect();

        if (
            $request->user()->can('kelola reservasi')
            && in_array($reservasi->status, Reservasi::SEBELUM_CHECK_IN, true)
        ) {
            $kamarPilihan = Kamar::bisaDitetapkan($reservasi)
                ->orderBy('nomor_kamar')
                ->get();
        }

        return view('reservasi.show', compact('reservasi', 'kamarPilihan'));
    }

    public function store(ReservasiRequest $request)
    {
        $reservasi = $this->service->simpan(
            $request->user(),
            $request->validated()
        );

        $reservasi->load([
            'tamu',
            'tipeKamar',
            'kamar',
            'kamars',
            'pembayaran',
        ]);

        return (new ReservasiResource($reservasi))
            ->response()
            ->setStatusCode(201);
    }

    public function storeWalkIn(ReservasiRequest $request)
    {
        $reservasi = $this->service->simpan(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('reservasi.show', $reservasi)
            ->with(
                'success',
                'Reservasi walk-in berhasil disimpan. Kamar ditetapkan otomatis dan dapat Anda ganti. Lanjutkan ke konfirmasi pembayaran.'
            );
    }

    public function konfirmasi(ReservasiRequest $request)
    {
        $reservasi = $this->service->simpan(
            $request->user(),
            $request->validated()
        );

        return redirect()
            ->route('reservasi.show', $reservasi)
            ->with(
                'success',
                'Reservasi berhasil dikonfirmasi. Silakan lanjutkan proses pembayaran.'
            );
    }

    public function update(
        ReservasiRequest $request,
        Reservasi $reservasi
    ) {
        $reservasi = $this->service->simpan(
            $request->user(),
            $request->validated(),
            $reservasi
        );

        $reservasi->load([
            'tamu',
            'tipeKamar',
            'kamar',
            'kamars',
            'pembayaran',
        ]);

        return new ReservasiResource($reservasi);
    }

    public function destroy(Reservasi $reservasi)
    {
        Gate::authorize('delete', $reservasi);

        $this->service->batalkan($reservasi);

        return response()->noContent();
    }

    public function tetapkanKamar(
        Request $request,
        Reservasi $reservasi
    ) {
        Gate::authorize('update', $reservasi);

        $data = $request->validate([
            'kamar_ids' => [
                'required',
                'array',
                'size:' . ($reservasi->jumlah_kamar ?? 1),
            ],

            'kamar_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:kamars,id',
            ],
        ]);

        $this->service->tetapkanKamars(
            $reservasi,
            $data['kamar_ids']
        );

        return back()->with(
            'success',
            'Nomor seluruh kamar berhasil ditetapkan.'
        );
    }

    public function checkIn(Reservasi $reservasi)
    {
        $this->service->checkIn($reservasi);

        return back()->with(
            'success',
            'Check-in tercatat. Kamar berstatus terisi.'
        );
    }

    public function checkOut(Reservasi $reservasi)
    {
        $this->service->checkOut($reservasi);

        return back()->with(
            'success',
            'Check-out tercatat. Kamar siap dibersihkan.'
        );
    }
}