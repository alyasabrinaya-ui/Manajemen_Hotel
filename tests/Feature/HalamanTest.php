<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Reservasi;
use App\Models\TipeKamar;
use App\Models\User;
use Database\Seeders\KamarSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TipeKamarSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji asap: setiap halaman utama harus terbuka tanpa error untuk perannya,
 * memakai data seeder sesungguhnya (tipe, kamar, galeri).
 */
class HalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, TipeKamarSeeder::class, KamarSeeder::class]);
        $this->travelTo(now()->startOfDay()->addHours(11));
    }

    public function test_halaman_publik_dan_katalog_dengan_data_seeder(): void
    {
        $tipe = \App\Models\TipeKamar::where('nama_tipe', 'Suite')->firstOrFail();
        $this->assertCount(3, $tipe->fotos);

        $beranda = $this->get('/')->assertOk()
            ->assertSee('Kalender ketersediaan kamar')
            ->assertSee('Suite')
            ->assertSee('ArunaStay');
        $this->assertSame(13, TipeKamar::count());
        $this->assertSame(32, Kamar::count());
        $this->assertSame(9, substr_count($beranda->getContent(), 'class="room-card"'));
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Economy Room']);
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Triple Room']);
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Executive Room']);
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Honeymoon Room']);
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Studio Room']);
        $this->assertDatabaseHas('tipe_kamars', ['nama_tipe' => 'Accessible Room']);
        $this->get('/?page=2')->assertOk()->assertSee('Junior Suite');
        $this->get('/?harga_min=300000&kapasitas=2')->assertOk();
        $this->get(route('katalog.show', $tipe))->assertOk()->assertSee('58 m²')->assertSee('Bathtub');
        $this->get('/ketersediaan')->assertOk();
        $this->get('/ketersediaan?tanggal_check_in='.today()->toDateString().'&tanggal_check_out='.today()->addDays(2)->toDateString().'&jumlah_tamu=2&jumlah_kamar=1')
            ->assertOk()->assertSee('Kamar yang tersedia');
        $this->get('/login')->assertOk()->assertSee('Email atau nomor HP');
        $this->get('/register')->assertOk()->assertSee('Status pernikahan');
        $this->get('/up')->assertOk();
    }

    public function test_halaman_tamu_resepsionis_dan_admin_terbuka(): void
    {
        $tamu = User::factory()->create()->assignRole('tamu');
        $tamu->tamu()->create(['nama' => 'Tamu', 'no_identitas' => '3201010101010001', 'status_pernikahan' => 'menikah', 'email' => $tamu->email]);
        $resepsionis = User::factory()->create()->assignRole('resepsionis');
        $admin = User::factory()->create()->assignRole('admin');
        $kamar = Kamar::first();

        $payload = [
            'tipe_kamar_id' => $kamar->tipe_kamar_id, 'jumlah_tamu' => 2,
            'tanggal_check_in' => today()->toDateString(), 'tanggal_check_out' => today()->addDays(2)->toDateString(),
            'nama' => 'Tamu', 'no_identitas' => '3201010101010001', 'status_pernikahan' => 'menikah', 'no_hp' => '081234567890',
        ];

        $id = $this->actingAs($tamu)->postJson('/api/reservasi', $payload)->assertCreated()->json('data.id');
        foreach (['/dashboard' => 302, '/tamu/dashboard' => 200, '/reservasi' => 200, "/reservasi/{$id}" => 200,
            '/profil' => 200, '/ketersediaan' => 200] as $url => $kode) {
            $this->get($url)->assertStatus($kode);
        }
        $this->get('/reservasi/ringkasan?'.http_build_query($payload))->assertOk();
        $this->getJson('/api/reservasi')->assertOk();

        $this->actingAs($resepsionis);
        foreach (['/dashboard' => 302, '/resepsionis/dashboard' => 200, '/reservasi' => 200, "/reservasi/{$id}" => 200,
            '/operasional/kamar' => 200, '/profil' => 200] as $url => $kode) {
            $this->get($url)->assertStatus($kode);
        }

        $this->actingAs($admin);
        foreach (['/dashboard' => 302, '/admin/dashboard' => 200, '/admin/laporan' => 200, '/admin/tipe' => 200,
            '/admin/tipe/create' => 200, '/admin/kamar' => 200, '/admin/kamar/create' => 200, '/admin/staf' => 200,
            '/admin/staf/create' => 200, '/admin/pengaturan' => 200, '/profil' => 200] as $url => $kode) {
            $this->get($url)->assertStatus($kode);
        }
        $this->get(route('admin.tipe.edit', Reservasi::find($id)->tipeKamar))->assertOk();
        $this->get(route('admin.kamar.edit', $kamar))->assertOk();
        $this->get('/admin/laporan?awal='.today()->toDateString().'&akhir='.today()->toDateString())->assertOk();
    }
}