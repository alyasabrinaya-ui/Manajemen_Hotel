<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HotelTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'KataSandi-Uji!2026';

    private const NIK = '3201010101010001';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->travelTo(now()->startOfDay()->addHours(11));
    }

    public function test_halaman_publik_terbuka_tanpa_login_dan_registrasi_memberi_peran_tamu(): void
    {
        $kamar = Kamar::factory()->create();

        $this->get('/')->assertOk()->assertSee($kamar->tipeKamar->nama_tipe)->assertSee('ArunaStay');
        $this->get(route('katalog.show', $kamar->tipeKamar))->assertOk();
        // Pengunjung boleh mencari kamar tanpa login.
        $this->get('/ketersediaan')->assertOk();
        $this->get('/ketersediaan?'.http_build_query($this->jadwal($kamar)))->assertOk()->assertSee('Pilih Kamar Ini');
        $this->getJson('/api/reservasi')->assertUnauthorized();

        $this->post('/register', [
            'name' => 'Tamu baru', 'email' => 'tamu.baru@example.test',
            'no_identitas' => self::NIK, 'status_pernikahan' => 'belum_menikah',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
            'role' => 'admin',
        ])->assertRedirect('/dashboard');
        $user = User::where('email', 'tamu.baru@example.test')->firstOrFail();
        $this->assertTrue($user->hasExactRoles(['tamu']));
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertSame('belum_menikah', $user->tamu->status_pernikahan);
        $this->assertNull($user->tamu->no_hp);

        $this->patch('/profil', [
            'name' => 'Nama baru', 'email' => 'updated@example.test', 'no_hp' => '+62 812-0000-2222',
            'no_identitas' => self::NIK, 'status_pernikahan' => 'cerai',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Nama baru', $user->tamu()->first()->nama);
        $this->assertSame('cerai', $user->tamu()->first()->status_pernikahan);
        $this->assertSame('081200002222', $user->fresh()->no_hp);

        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['login' => 'updated@example.test', 'password' => self::PASSWORD])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        // Masuk dengan nomor HP (format +62 dinormalkan).
        $this->post('/login', ['login' => '081200002222', 'password' => self::PASSWORD])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_pemandangan_selalu_termasuk_dan_sarapan_tetap_opsional(): void
    {
        $kamar = Kamar::factory()->create(['ada_view' => false]);
        $this->assertTrue($kamar->fresh()->ada_view);

        $tamu = $this->tamu();
        $id = $this->actingAs($tamu)->postJson('/api/reservasi', [
            ...$this->jadwal($kamar),
            'sarapan' => true,
            'pakai_view' => false,
        ])->assertCreated()->json('data.id');

        $reservasi = Reservasi::findOrFail($id);
        $this->assertTrue($reservasi->pakai_view);
        $this->assertSame('200000.00', $reservasi->biaya_sarapan);
        $this->assertSame('0.00', $reservasi->biaya_view);
        $this->assertSame('700000.00', $reservasi->total_harga);

        $this->get('/ketersediaan')->assertOk()
            ->assertDontSee('pakai_view', false)
            ->assertDontSee('Tanpa view');

        $resepsionis = User::factory()->create()->assignRole('resepsionis');
        $this->actingAs($resepsionis)->get('/resepsionis/dashboard')->assertOk()
            ->assertSee('Sarapan (breakfast)')
            ->assertDontSee('pakai_view', false)
            ->assertDontSee('Tanpa view');
    }

    public function test_email_atau_nomor_hp_cukup_salah_satu_dan_status_pernikahan_divalidasi(): void
    {
        $dasar = [
            'name' => 'Tamu', 'no_identitas' => self::NIK, 'status_pernikahan' => 'menikah',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ];

        // Keduanya kosong ditolak.
        $this->post('/register', $dasar)->assertSessionHasErrors(['email', 'no_hp']);
        // Format tidak valid ditolak.
        $this->post('/register', [...$dasar, 'email' => 'bukan-email'])->assertSessionHasErrors('email');
        $this->post('/register', [...$dasar, 'no_hp' => '12345'])->assertSessionHasErrors('no_hp');
        $this->post('/register', [...$dasar, 'email' => 'a@example.test', 'status_pernikahan' => 'lajang'])
            ->assertSessionHasErrors('status_pernikahan');
        $this->post('/register', [...$dasar, 'email' => 'a@example.test', 'status_pernikahan' => null])
            ->assertSessionHasErrors('status_pernikahan');

        // Hanya nomor HP: berhasil, email kosong.
        $this->post('/register', [...$dasar, 'no_hp' => '+6281234567891'])->assertSessionHasNoErrors();
        $user = User::where('no_hp', '081234567891')->firstOrFail();
        $this->assertNull($user->email);
        $this->assertSame('menikah', $user->tamu->status_pernikahan);
        $this->post('/logout');

        // Keduanya boleh diisi sekaligus.
        $this->post('/register', [...$dasar, 'name' => 'Dua Kontak', 'email' => 'dua@example.test', 'no_hp' => '081234567892'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'dua@example.test', 'no_hp' => '081234567892']);
        $this->post('/logout');

        // Nomor HP harus unik.
        $this->post('/register', [...$dasar, 'no_hp' => '081234567892'])->assertSessionHasErrors('no_hp');
    }

    public function test_formulir_reservasi_menerima_salah_satu_kontak_dan_menyimpan_status_pernikahan(): void
    {
        $kamar = Kamar::factory()->create();
        $this->actingAs($this->tamu());
        $dasar = $this->jadwal($kamar);

        $this->postJson('/api/reservasi', [...$dasar, 'email' => null, 'no_hp' => null])
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'no_hp']);
        $this->postJson('/api/reservasi', [...$dasar, 'status_pernikahan' => 'lajang'])
            ->assertUnprocessable()->assertJsonValidationErrors('status_pernikahan');
        $this->postJson('/api/reservasi', [...$dasar, 'email' => 'salah'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $id = $this->postJson('/api/reservasi', [...$dasar, 'email' => null, 'no_hp' => '081299998888', 'status_pernikahan' => 'cerai'])
            ->assertCreated()->assertJsonPath('data.status_pernikahan', 'cerai')->json('data.id');

        $tamu = Reservasi::findOrFail($id)->tamu;
        $this->assertSame('cerai', $tamu->status_pernikahan);
        $this->assertNull($tamu->email);
        $this->get("/reservasi/{$id}")->assertOk()->assertSee('Status Pernikahan')->assertSee('Cerai');
    }

    public function test_validasi_tanggal_kapasitas_bentrok_dan_checkout_dipakai_checkin_berikutnya(): void
    {
        $kamar = Kamar::factory()->create();
        $this->actingAs($this->tamu());
        $payload = $this->jadwal($kamar, 0, 2);

        $this->postJson('/api/reservasi', [...$payload, 'tanggal_check_out' => $payload['tanggal_check_in']])
            ->assertUnprocessable()->assertJsonValidationErrors('tanggal_check_out');
        $this->postJson('/api/reservasi', [...$payload, 'jumlah_tamu' => 3])
            ->assertUnprocessable()->assertJsonValidationErrors('jumlah_tamu');
        $id = $this->postJson('/api/reservasi', [...$payload, 'total_harga' => 1])
            ->assertCreated()->assertJsonPath('data.total_harga', '500000.00')->json('data.id');

        // Bentrok dengan reservasi pertama: kamar tidak cukup.
        $this->postJson('/api/reservasi', $this->jadwal($kamar, 1, 3))
            ->assertUnprocessable()->assertJsonValidationErrors('jumlah_kamar');
        $this->get('/ketersediaan?'.http_build_query($payload))->assertSee('Tidak ada kamar yang tersedia');
        // Check-out hari ke-2 boleh menjadi check-in reservasi berikutnya.
        $this->postJson('/api/reservasi', $this->jadwal($kamar, 2, 4))->assertCreated();

        $this->deleteJson("/api/reservasi/{$id}")->assertNoContent();
        $this->assertDatabaseHas('reservasis', ['id' => $id, 'status' => 'dibatalkan']);
        $this->postJson('/api/reservasi', $payload)->assertCreated();
    }

    public function test_kepemilikan_melindungi_detail_daftar_bukti_dan_perubahan(): void
    {
        $kamar = Kamar::factory()->create();
        $pemilik = $this->tamu();
        $id = $this->actingAs($pemilik)->postJson('/api/reservasi', $this->jadwal($kamar))->assertCreated()->json('data.id');
        $this->actingAs($this->tamu());
        $this->getJson('/api/reservasi')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/reservasi/{$id}")->assertForbidden();
        $this->get("/reservasi/{$id}")->assertForbidden();
        $this->get("/reservasi/{$id}/bukti")->assertForbidden();
        $this->post("/reservasi/{$id}/bukti")->assertForbidden();
        $this->deleteJson("/api/reservasi/{$id}")->assertForbidden();
        $this->putJson("/api/reservasi/{$id}", [])->assertForbidden();
        $this->get('/admin/dashboard')->assertForbidden();

        $this->actingAs($pemilik)->putJson("/api/reservasi/{$id}", $this->jadwal($kamar))->assertForbidden();
        $this->get("/reservasi/{$id}")->assertOk();
    }

    public function test_transfer_ditolak_dengan_alasan_unggah_ulang_lalu_check_out_dan_laporan_pdf(): void
    {
        Storage::fake('local');
        $kamar = Kamar::factory()->create();
        $tamu = $this->tamu();
        $resepsionis = User::factory()->create()->assignRole('resepsionis');
        $admin = User::factory()->create()->assignRole('admin');

        $id = $this->actingAs($tamu)->postJson('/api/reservasi', $this->jadwal($kamar))->assertCreated()->json('data.id');
        $this->post("/reservasi/{$id}/bukti", ['bukti_bayar' => UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4')])
            ->assertSessionHasNoErrors();
        $reservasi = Reservasi::findOrFail($id);
        Storage::disk('local')->assertExists($reservasi->pembayaran->bukti_bayar);
        $this->get("/reservasi/{$id}/bukti")->assertOk();
        $this->post("/reservasi/{$id}/verifikasi", ['keputusan' => 'valid'])->assertForbidden();
        $this->actingAs($resepsionis)->post("/reservasi/{$id}/check-in")->assertSessionHasErrors('status');

        $data = [
            'pembayaran_id' => $reservasi->pembayaran->id,
            'bukti_versi' => hash('sha256', $reservasi->pembayaran->bukti_bayar),
        ];
        $this->post("/reservasi/{$id}/verifikasi", [...$data, 'bukti_versi' => 'lama', 'keputusan' => 'valid'])
            ->assertSessionHasErrors('pembayaran');

        // Penolakan wajib disertai alasan.
        $this->post("/reservasi/{$id}/verifikasi", [...$data, 'keputusan' => 'ditolak'])->assertSessionHasErrors('alasan');
        $this->post("/reservasi/{$id}/verifikasi", [...$data, 'keputusan' => 'ditolak', 'alasan' => 'Nominal transfer kurang'])
            ->assertSessionHasNoErrors();

        // Reservasi tidak dibatalkan; tamu melihat alasan dan batas waktu baru.
        $reservasi->refresh();
        $this->assertSame('menunggu_pembayaran', $reservasi->status);
        $this->assertSame('ditolak', $reservasi->pembayaran->status);
        $this->assertSame('Nominal transfer kurang', $reservasi->pembayaran->catatan_verifikasi);
        $this->assertSame($resepsionis->id, $reservasi->pembayaran->diverifikasi_oleh);
        $this->assertTrue($reservasi->batas_pembayaran->isFuture());
        $this->assertSame('pembayaran_ditolak', $reservasi->statusTampil());
        $this->actingAs($tamu)->get("/reservasi/{$id}")->assertOk()->assertSee('Nominal transfer kurang')->assertSee('Bukti pembayaran ditolak');

        $this->post("/reservasi/{$id}/bukti", [
            'bukti_bayar' => UploadedFile::fake()->createWithContent('baru.pdf', '%PDF-1.4'),
        ])->assertSessionHasNoErrors();
        $reservasi->refresh();
        $this->assertSame('menunggu', $reservasi->pembayaran->status);
        $this->assertNull($reservasi->pembayaran->catatan_verifikasi);

        $this->actingAs($resepsionis)->post("/reservasi/{$id}/verifikasi", [
            ...$data, 'bukti_versi' => hash('sha256', $reservasi->pembayaran->bukti_bayar), 'keputusan' => 'valid',
        ])->assertSessionHasNoErrors();
        $reservasi->refresh();
        $this->assertSame('dikonfirmasi', $reservasi->status);
        $this->assertNull($reservasi->batas_pembayaran);
        $this->assertSame($resepsionis->id, $reservasi->pembayaran->diverifikasi_oleh);

        $this->post("/reservasi/{$id}/check-in")->assertSessionHasNoErrors();
        $this->assertSame('terisi', $kamar->fresh()->status);
        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'tersedia'])->assertSessionHasErrors('status');
        $this->deleteJson("/api/reservasi/{$id}")->assertUnprocessable();
        $this->post("/reservasi/{$id}/check-out")->assertSessionHasNoErrors();
        $this->assertSame('dibersihkan', $kamar->fresh()->status);
        $this->patch(route('operasional.kamar.status', $kamar), ['status' => 'tersedia'])->assertSessionHasNoErrors();
        $this->assertSame('tersedia', $kamar->fresh()->status);
        $this->assertSame('selesai', $reservasi->fresh()->status);

        $this->get('/admin/laporan')->assertForbidden();
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('500.000');
        $this->get('/admin/laporan')->assertOk()->assertSee($reservasi->kode_reservasi);
        $hari = today()->toDateString();
        $besok = today()->addDay()->toDateString();
        $this->get(route('admin.laporan', ['awal' => $besok, 'akhir' => $besok]))
            ->assertOk()->assertDontSee($reservasi->kode_reservasi);
        $this->get(route('admin.laporan', ['awal' => $hari, 'akhir' => $hari]))
            ->assertOk()->assertSee($reservasi->kode_reservasi);
        $pdf = $this->get('/admin/laporan/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_resepsionis_membuat_mengubah_dan_menerima_tunai_walk_in(): void
    {
        $kamar = Kamar::factory()->create();
        $this->actingAs(User::factory()->create()->assignRole('resepsionis'));
        $id = $this->postJson('/api/reservasi', [
            ...$this->jadwal($kamar), 'nama' => 'Walk In', 'no_identitas' => self::NIK,
            'status_pernikahan' => 'menikah', 'no_hp' => '081111111111',
        ])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('reservasis', ['id' => $id, 'sumber_pemesanan' => 'offline']);
        $this->get('/resepsionis/dashboard')->assertOk();
        $this->putJson("/api/reservasi/{$id}", $this->jadwal($kamar, 0, 1))
            ->assertOk()->assertJsonPath('data.total_harga', '250000.00');
        $this->post("/reservasi/{$id}/verifikasi", ['keputusan' => 'tunai'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pembayarans', ['reservasi_id' => $id, 'status' => 'valid', 'metode' => 'tunai']);
        $this->assertDatabaseHas('reservasis', ['id' => $id, 'status' => 'dikonfirmasi', 'batas_pembayaran' => null]);
        $this->putJson("/api/reservasi/{$id}", $this->jadwal($kamar))->assertUnprocessable();
    }

    public function test_admin_mengelola_inventaris_tarif_detail_kamar_dan_staf(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($admin);
        $this->get('/admin/tipe/create')->assertOk();
        $this->post('/admin/tipe', [
            'nama_tipe' => 'Superior', 'deskripsi' => 'Kamar dua orang', 'harga_per_malam' => 280000,
            'kapasitas' => 2, 'fasilitas' => 'WiFi, AC', 'luas_m2' => 28, 'jumlah_tempat_tidur' => 2,
            'jenis_tempat_tidur' => 'Twin', 'fasilitas_kamar_mandi' => 'Shower, Handuk',
            'pemandangan' => 'Taman', 'kebijakan_merokok' => 'Dilarang merokok', 'info_sarapan' => 'Pukul 07.00',
            'foto_tambahan' => [$this->foto('a.png'), $this->foto('b.png')],
        ])->assertRedirect('/admin/tipe');
        $tipe = TipeKamar::where('nama_tipe', 'Superior')->firstOrFail();
        $this->assertSame(28, $tipe->luas_m2);
        $this->assertCount(2, $tipe->fotos);
        $this->get(route('admin.tipe.edit', $tipe))->assertOk();

        // Halaman publik memakai data dari database.
        $this->get(route('katalog.show', $tipe))->assertOk()
            ->assertSee('28 m²')->assertSee('Twin')->assertSee('Taman')->assertSee('Dilarang merokok')
            ->assertSee('Shower')->assertSee('Pukul 07.00');

        $hapus = $tipe->fotos->first();
        $this->put(route('admin.tipe.update', $tipe), [
            'nama_tipe' => 'Superior', 'deskripsi' => 'Kamar dua orang', 'harga_per_malam' => 300000,
            'kapasitas' => 2, 'fasilitas' => 'WiFi, AC', 'jumlah_tamu' => 1, 'jumlah_tempat_tidur' => 2,
            'hapus_foto' => [$hapus->id],
        ])->assertRedirect('/admin/tipe');
        $this->assertCount(1, $tipe->fresh()->fotos);

        $this->post('/admin/kamar', ['nomor_kamar' => '401', 'lantai' => 4, 'status' => 'tersedia', 'tipe_kamar_id' => $tipe->id])
            ->assertRedirect('/admin/kamar');
        $kamar = Kamar::where('nomor_kamar', '401')->firstOrFail();
        $this->get(route('admin.kamar.edit', $kamar))->assertOk();
        $this->delete(route('admin.tipe.destroy', $tipe))->assertSessionHasErrors('tipe_kamar');
        $this->delete(route('admin.kamar.destroy', $kamar))->assertSessionHasNoErrors();
        $this->delete(route('admin.tipe.destroy', $tipe))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('foto_tipe_kamars', 0);

        $this->get('/admin/staf/create')->assertOk();
        $this->post('/admin/staf', [
            'name' => 'Staf Uji', 'email' => 'staf@example.test', 'role' => 'resepsionis',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertRedirect('/admin/staf');
        $staf = User::where('email', 'staf@example.test')->firstOrFail();
        $this->assertTrue($staf->hasRole('resepsionis'));
        $this->patch(route('admin.staf.peran', $staf), ['role' => 'admin'])->assertRedirect();
        $this->assertTrue($staf->fresh()->hasRole('admin'));
        $this->patch(route('admin.staf.peran', $admin), ['role' => 'resepsionis'])->assertSessionHasErrors('role');
        $this->assertSame($admin->email, $admin->fresh()->email);
    }

    /** PNG 1x1 asli (tanpa ekstensi GD) untuk uji unggah foto. */
    private function foto(string $nama): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png);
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