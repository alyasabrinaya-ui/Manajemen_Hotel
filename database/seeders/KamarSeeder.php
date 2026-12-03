<?php

namespace Database\Seeders;

use App\Models\Kamar;
use App\Models\TipeKamar;
use Illuminate\Database\Seeder;

class KamarSeeder extends Seeder
{
    public function run(): void
    {
        // Nomor kamar => boleh_merokok. Semua kamar otomatis memiliki pemandangan.
        $dataKamar = [
            'Standard' => ['101' => false, '102' => false, '103' => false, '104' => true],
            'Superior' => ['105' => false, '106' => false],
            'Twin' => ['107' => false, '108' => false],
            'Economy Room' => ['109' => false, '110' => false],
            'Accessible Room' => ['111' => false, '112' => false],
            'Deluxe' => ['201' => false, '202' => false, '203' => false, '204' => true],
            'Family' => ['205' => false, '206' => false],
            'Triple Room' => ['207' => false, '208' => false],
            'Studio Room' => ['209' => false, '210' => false],
            'Suite' => ['301' => false, '302' => false, '303' => false, '304' => true],
            'Junior Suite' => ['305' => false, '306' => false],
            'Executive Room' => ['307' => false, '308' => false],
            'Honeymoon Room' => ['309' => false, '310' => false],
        ];

        foreach ($dataKamar as $namaTipe => $daftar) {
            $tipe = TipeKamar::where('nama_tipe', $namaTipe)->first();

            if (! $tipe) {
                continue;
            }

            foreach ($daftar as $nomor => $merokok) {
                Kamar::updateOrCreate(
                    ['nomor_kamar' => (string) $nomor],
                    [
                        'tipe_kamar_id' => $tipe->id,
                        'lantai' => (int) substr((string) $nomor, 0, 1),
                        'boleh_merokok' => $merokok,
                        'ada_view' => true,
                    ]
                );
            }
        }
    }
}
