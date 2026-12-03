<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArunikaTest extends TestCase
{
    use RefreshDatabase;

    private const NIK = '3201010101010001';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        Pengaturan::lupakan();
        $this->travelTo(now()->startOfDay()->addHours(11));
    }

    // ------------------------------------------------------------------
    // 1. Batas waktu pembayaran
    // ------------------------------------------------------------------

    public function test_reservasi_menyimpan_batas_pembayaran_dan_menampilkan_countdown(): void
    {
        $kamar = Kamar::factory()->create();
        $tamu = $this->tamu();

        $id = $this->actingAs($tamu)->postJson('/api/reservasi', $this->jadwal($kamar))
            ->assertCreated()->assertJsonPath('data.sisa_detik_pembayaran', 7200)->json('data.id');

        $reservasi = Reservasi::findOrFail($id);
        $this->assertTrue($reservasi->batas_pembayaran->equalTo(now()->addMinutes(120)));
        $this->get("/reservasi/{$id}")->assertOk()->assertSee('data-countdown="7200"', false);
        $this->get('/tamu/dashboard')->assertOk()->assertSee('data-countdown', false);
    }

    public function test_reservasi_tak_dibayar_kedaluwarsa_otomatis_dan_kamar_tersedia_kembali(): void
    {
        $kamar = Kamar::factory()->create();
        $tamu = $this->tamu();
        $id = $this->actingAs($tamu)->postJson('/api/reservasi', $this->jadwal($kamar))->assertCreated()->json('data.id');
        $this->assertSame('terisi', $kamar->fresh()->status);

        // Belum lewat batas: tidak disentuh.
        $this->artisan('hotel:kedaluwarsakan-reservasi')->assertSuccessful();
        $this->assertSame('menunggu_pembayaran', Reservasi::find($id)->status);

        $this->travel(121)->minutes();

        // Walau proses otomatis belum jalan, kamar sudah dihitung kosong.
        $this->assertSame(1, app(\App\Services\KetersediaanService::class)->sisa(
            $kamar->tipeKamar, today()->toDateString(), today()->addDays(2)->toDateString(), false, false
        ));

        // Proses terjadwal (tanpa browser/tamu) mengedaluwarsakan reservasi.
        $this->artisan('hotel:kedaluwarsakan-reservasi')->assertSuccessful();

        $reservasi = Reservasi::find($id);
        $this->assertSame('kedaluwarsa', $reservasi->status);
        $this->assertNotNull($reservasi->dikedaluwarsakan_pada);
        $this->assertNull($reservasi->kamar_id);
        $this->assertSame(0, $reservasi->kamars()->count());
        $this->assertSame('tersedia', $kamar->fresh()->status);
        $this->assertSame('Kedaluwarsa', $reservasi->labelStatus());

        // Kamar bisa dipesan tamu lain pada tanggal yang sama.
        $this->actingAs($this->tamu())->postJson('/api/reservasi', $this->jadwal($kamar))->assertCreated();
    }

    public function test_reservasi_dibayar_atau_dikonfirmasi_tidak_ikut_dikedaluwarsakan(): void
    {
        Storage::fake('local');
        $tipe = TipeKamar::factory()->create();
        Kamar::factory()->count(3)->create(['tipe_kamar_id' => $tipe->id]);
        $resepsionis = User::factory()->create()->assignRole('resepsionis');

        $dikonfirmasi = $this->buatReservasi($tipe);
        $pemilik = Reservasi::find($dikonfirmasi)->tamu->user;
        $this->actingAs($pemilik)->post("/reservasi/{$dikonfirmasi}/bukti", [
            'bukti_bayar' => UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4'),
        ])->assertSessionHasNoErrors();
        $bayar = Reservasi::find($dikonfirmasi)->pembayaran;
        $this->actingAs($resepsionis)->post("/reservasi/{$dikonfirmasi}/verifikasi", [
            'keputusan' => 'valid', 'pembayaran_id' => $bayar->id, 'bukti_versi' => hash('sha256', $bayar->bukti_bayar),
        ])->assertSessionHasNoErrors();

        $menungguPeriksa = $this->buatReservasi($tipe);
        $tamu = Reservasi::find($menungguPeriksa)->tamu->user;
        $this->actingAs($tamu)->post("/reservasi/{$menungguPeriksa}/bukti", [
            'bukti_bayar' => UploadedFile::fake()->createWithContent('b.pdf', '%PDF-1.4'),
        ])->assertSessionHasNoErrors();

        $tidakDibayar = $this->buatReservasi($tipe);

        $this->travel(5)->hours();
        $this->artisan('hotel:kedaluwarsakan-reservasi')->assertSuccessful();

        $this->assertSame('dikonfirmasi', Reservasi::find($dikonfirmasi)->status);
        // Bukti sudah diunggah: menunggu resepsionis, bukan kedaluwarsa.
        $this->assertSame('menunggu_pembayaran', Reservasi::find($menungguPeriksa)->status);
        $this->assertSame('kedaluwarsa', Reservasi::find($tidakDibayar)->status);
    }

    public function test_unggah_bukti_setelah_batas_waktu_ditolak_dan_reservasi_kedaluwarsa(): void
    {
        Storage::fake('local');
        $kamar = Kamar::factory()->create();
        $id = $this->actingAs($this->tamu())->postJson('/api/reservasi', $this->jadwal($kamar))->json('data.id');

        $this->travel(3)->hours();
        $this->post("/reservasi/{$id}/bukti", [
            'bukti_bayar' => UploadedFile::fake()->createWithContent('b.pdf', '%PDF-1.4'),
        ])->assertSessionHasErrors('bukti_bayar');

        $this->assertSame('kedaluwarsa', Reservasi::find($id)->status);
        $this->assertSame('tersedia', $kamar->fresh()->status);
        $this->get("/reservasi/{$id}")->assertOk()->assertSee('Reservasi kedaluwarsa');
    }

    public function test_bukti_ditolak_memberi_batas_baru_lalu_kedaluwarsa_bila_tak_diunggah_ulang(): void
    {
        Storage::fake('local');
        $kamar = Kamar::factory()->create();
        $resepsionis = User::factory()->create()->assignRole('resepsionis');
        $id = $this->actingAs($this->tamu())->postJson('/api/reservasi', $this->jadwal($kamar))->json('data.id');
        $this->post("/reservasi/{$id}/bukti", [
            'bukti_bayar' => UploadedFile::fake()->createWithContent('b.pdf', '%PDF-1.4'),
        ]);
        $pembayaran = Reservasi::find($id)->pembayaran;

        $this->actingAs($resepsionis)->post("/reservasi/{$id}/verifikasi", [
            'keputusan' => 'ditolak', 'alasan' => 'Bukti buram',
            'pembayaran_id' => $pembayaran->id, 'bukti_versi' => hash('sha256', $pembayaran->bukti_bayar),
        ])->assertSessionHasNoErrors();

        $this->travel(30)->minutes();
        $this->artisan('hotel:kedaluwarsakan-reservasi');
        $this->assertSame('menunggu_pembayaran', Reservasi::find($id)->status);

        $this->travel(3)->hours();
        $this->artisan('hotel:kedaluwarsakan-reservasi');
        $this->assertSame('kedaluwarsa', Reservasi::find($id)->status);
        $this->assertSame('tersedia', $kamar->fresh()->status);
    }

    public function test_admin_mengatur_batas_waktu_pembayaran(): void
    {
        $kamar = Kamar::factory()->create();
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->put('/admin/pengaturan', [
            'jam_check_in' => '15:00', 'jam_check_out' => '11:00', 'maks_malam' => 14,
            'sarapan_per_malam' => 120000,
            'batas_bayar_menit' => 45, 'batas_bayar_ulang_menit' => 30,
            'bank_nama' => 'Bank Uji', 'bank_rekening' => '123456', 'bank_pemilik' => 'ArunaStay',
        ])->assertSessionHasNoErrors();

        $this->assertSame(45, Pengaturan::angka('batas_bayar_menit'));
        $this->get(route('katalog.show', $kamar->tipeKamar))->assertSee('15:00')->assertSee('120.000');

        $id = $this->actingAs($this->tamu())->postJson('/api/reservasi', $this->jadwal($kamar))->json('data.id');
        $this->assertTrue(Reservasi::find($id)->batas_pembayaran->equalTo(now()->addMinutes(45)));

        $this->actingAs(User::factory()->create()->assignRole('resepsionis'))->get('/admin/pengaturan')->assertForbidden();
    }

    // ------------------------------------------------------------------
    // 2. Kalender ketersediaan
    // ------------------------------------------------------------------

    public function test_kalender_dihitung_dari_reservasi_aktif_dan_tanggal_checkout_bisa_dipakai(): void
    {
        $tipe = TipeKamar::factory()->create();
        Kamar::factory()->count(2)->create(['tipe_kamar_id' => $tipe->id]);
        $this->actingAs($this->tamu());
        $payload = [...$this->jadwal(Kamar::first(), 1, 3), 'tipe_kamar_id' => $tipe->id];

        // Publik: tanpa login pun bisa diakses.
        $this->assertSame('tersedia', $this->statusHari($tipe, today()->addDays(1)));
        $this->assertSame('tidak_dapat_dipesan', $this->statusHari($tipe, today()->subDay()));

        $id1 = $this->postJson('/api/reservasi', $payload)->assertCreated()->json('data.id');
        $this->assertSame('terbatas', $this->statusHari($tipe, today()->addDays(1)));
        $this->assertSame('terbatas', $this->statusHari($tipe, today()->addDays(2)));
        // Tanggal check-out: kamar sudah bebas untuk check-in berikutnya.
        $this->assertSame('tersedia', $this->statusHari($tipe, today()->addDays(3)));

        $id2 = $this->postJson('/api/reservasi', $payload)->assertCreated()->json('data.id');
        $this->assertSame('penuh', $this->statusHari($tipe, today()->addDays(1)));
        $this->assertSame('tersedia', $this->statusHari($tipe, today()->addDays(3)));

        // Dibatalkan / kedaluwarsa tidak dihitung terpakai.
        $this->deleteJson("/api/reservasi/{$id1}")->assertNoContent();
        $this->assertSame('terbatas', $this->statusHari($tipe, today()->addDays(1)));
        $this->travel(3)->hours();
        $this->artisan('hotel:kedaluwarsakan-reservasi');
        $this->assertSame('kedaluwarsa', Reservasi::find($id2)->status);
        $this->assertSame('tersedia', $this->statusHari($tipe, today()->addDays(1)));
    }

    public function test_kalender_per_tipe_dan_validasi_parameter(): void
    {
        $a = TipeKamar::factory()->create();
        $b = TipeKamar::factory()->create();
        Kamar::factory()->create(['tipe_kamar_id' => $a->id]);
        Kamar::factory()->count(3)->create(['tipe_kamar_id' => $b->id]);

        $semua = $this->getJson('/kalender-ketersediaan?bulan='.today()->format('Y-m'))->assertOk()->json('hari.0.total');
        $this->assertSame(4, $semua);
        $this->assertSame(1, $this->getJson('/kalender-ketersediaan?bulan='.today()->format('Y-m').'&tipe_kamar_id='.$a->id)->json('hari.0.total'));
        $this->getJson('/kalender-ketersediaan?bulan=salah')->assertUnprocessable();
        $this->getJson('/kalender-ketersediaan?tipe_kamar_id=9999')->assertUnprocessable();

        // Kamar perawatan tidak dihitung.
        Kamar::where('tipe_kamar_id', $b->id)->first()->update(['status' => 'perawatan']);
        $this->assertSame(2, $this->getJson('/kalender-ketersediaan?bulan='.today()->format('Y-m').'&tipe_kamar_id='.$b->id)->json('hari.0.total'));
    }

    // ------------------------------------------------------------------
    // 3. Pembagian tugas admin dan resepsionis
    // ------------------------------------------------------------------

    public function test_admin_tidak_menangani_reservasi_dan_resepsionis_tidak_mengelola_hotel(): void
    {
        $kamar = Kamar::factory()->create();
        $id = $this->actingAs($this->tamu())->postJson('/api/reservasi', $this->jadwal($kamar))->json('data.id');
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin);
        $this->get("/reservasi/{$id}")->assertForbidden();
        $this->get('/reservasi')->assertForbidden();
        $this->getJson("/api/reservasi/{$id}")->assertForbidden();
        $this->get("/reservasi/{$id}/bukti")->assertForbidden();
        $this->post("/reservasi/{$id}/verifikasi", ['keputusan' => 'tunai'])->assertForbidden();
        $this->post("/reservasi/{$id}/check-in")->assertForbidden();
        $this->post("/reservasi/{$id}/check-out")->assertForbidden();
        $this->post('/resepsionis/reservasi-offline', [])->assertForbidden();
        $this->get('/resepsionis/dashboard')->assertForbidden();
        $this->get('/reservasi/ringkasan?'.http_build_query($this->jadwal($kamar)))->assertForbidden();

        // Dashboard dan navigasi admin tanpa menu/tombol reservasi.
        $this->get('/admin/dashboard')->assertOk()
            ->assertDontSee('/reservasi')->assertDontSee('Detail')
            ->assertSee('Pengaturan Hotel')->assertSee('Inventaris Kamar');
        $this->get('/ketersediaan?'.http_build_query($this->jadwal($kamar)))->assertOk()->assertDontSee('Pilih Kamar Ini');
        $this->get('/admin/laporan')->assertOk()->assertDontSee('/reservasi/');

        $resepsionis = User::factory()->create()->assignRole('resepsionis');
        $this->actingAs($resepsionis);
        foreach (['/admin/dashboard', '/admin/tipe', '/admin/kamar', '/admin/staf', '/admin/laporan', '/admin/pengaturan'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/resepsionis/dashboard')->assertOk();
        $this->get("/reservasi/{$id}")->assertOk();
        $this->get('/operasional/kamar')->assertOk();
    }

    public function test_perubahan_status_kamar_divalidasi(): void
    {
        $kamar = Kamar::factory()->create(['status' => 'dibersihkan']);
        $this->actingAs(User::factory()->create()->assignRole('resepsionis'));

        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'terisi'])->assertSessionHasErrors('status');
        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'tersedia'])->assertSessionHasNoErrors();
        $this->assertSame('tersedia', $kamar->fresh()->status);
        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'perawatan'])->assertSessionHasNoErrors();
        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'bebas'])->assertSessionHasErrors('status');
    }

    // ------------------------------------------------------------------
    // 4. Alur pengunjung
    // ------------------------------------------------------------------

    public function test_pengunjung_melihat_ringkasan_lalu_diarahkan_login_dan_kembali(): void
    {
        $kamar = Kamar::factory()->create();
        $query = http_build_query($this->jadwal($kamar));

        $this->get('/reservasi/ringkasan?'.$query)->assertOk()
            ->assertSee('Masuk atau daftar')->assertDontSee('Konfirmasi Reservasi →');
        $tujuan = session('url.intended');
        $this->assertStringStartsWith(url('/reservasi/ringkasan?'), $tujuan);

        $tamu = $this->tamu();
        $this->post('/login', ['login' => $tamu->email, 'password' => 'password'])->assertRedirect($tujuan);
        $this->get('/reservasi/ringkasan?'.$query)->assertOk()
            ->assertSee('Konfirmasi Reservasi →')->assertSee('Status Pernikahan');

        $this->post('/reservasi/konfirmasi', $this->jadwal($kamar))->assertRedirect();
        $this->assertDatabaseCount('reservasis', 1);
    }

    public function test_detail_kamar_menampilkan_galeri_dan_data_dari_database(): void
    {
        $tipe = TipeKamar::factory()->create([
            'nama_tipe' => 'Grand Suite', 'luas_m2' => 64, 'jumlah_tempat_tidur' => 2,
            'jenis_tempat_tidur' => 'King + Sofa bed', 'pemandangan' => 'Laut lepas',
            'fasilitas_kamar_mandi' => 'Bathtub, Rain shower', 'kebijakan_merokok' => 'Bebas asap rokok',
            'info_sarapan' => 'Sarapan di restoran Senja',
        ]);
        $tipe->fotos()->create(['path' => 'images/galeri/suite-sudut-kiri.jpg', 'keterangan' => 'Sudut ruang tamu', 'urutan' => 1]);

        $this->get(route('katalog.show', $tipe))->assertOk()
            ->assertSee('Grand Suite')->assertSee('64 m²')->assertSee('King + Sofa bed')->assertSee('Laut lepas')
            ->assertSee('Rain shower')->assertSee('Bebas asap rokok')->assertSee('Sarapan di restoran Senja')
            ->assertSee('Sudut ruang tamu')->assertSee('Reservasi Sekarang')->assertSee('data-kalender', false)
            ->assertSee('14:00')->assertSee('12:00');
    }

    // ------------------------------------------------------------------

    private function statusHari(TipeKamar $tipe, \Carbon\CarbonInterface $tanggal): string
    {
        $hari = $this->getJson('/kalender-ketersediaan?bulan='.$tanggal->format('Y-m').'&tipe_kamar_id='.$tipe->id)
            ->assertOk()->json('hari');

        return collect($hari)->firstWhere('tanggal', $tanggal->toDateString())['status'];
    }

    private function buatReservasi(TipeKamar $tipe): int
    {
        return $this->actingAs($this->tamu())->postJson('/api/reservasi', [
            ...$this->jadwal(Kamar::where('tipe_kamar_id', $tipe->id)->first()),
        ])->assertCreated()->json('data.id');
    }

    private function tamu(): User
    {
        $user = User::factory()->create()->assignRole('tamu');
        $user->tamu()->create([
            'nama' => $user->name, 'email' => $user->email, 'no_identitas' => self::NIK,
            'status_pernikahan' => 'menikah', 'no_hp' => '081234567890',
        ]);

        return $user;
    }

    private function jadwal(Kamar $kamar, int $masuk = 0, int $keluar = 2): array
    {
        return [
            'tipe_kamar_id' => $kamar->tipe_kamar_id, 'jumlah_tamu' => 2,
            'tanggal_check_in' => today()->addDays($masuk)->toDateString(),
            'tanggal_check_out' => today()->addDays($keluar)->toDateString(),
            'nama' => 'Tamu Uji', 'no_identitas' => self::NIK, 'status_pernikahan' => 'menikah',
            'email' => 'tamu.uji@example.test', 'no_hp' => '081234567890',
        ];
    }
}