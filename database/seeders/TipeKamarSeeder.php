<?php

namespace Database\Seeders;

use App\Models\FotoTipeKamar;
use App\Models\TipeKamar;
use Illuminate\Database\Seeder;

class TipeKamarSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'nama_tipe' => 'Standard',
                'deskripsi' => 'Kamar nyaman untuk kebutuhan menginap sehari-hari, dengan tempat tidur empuk, panel kayu hangat, dan kamar mandi dalam.',
                'harga_per_malam' => 250000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, TV, Meja kerja, Brankas, Teko listrik',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 24,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'King',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk, Pengering rambut',
                'pemandangan' => 'Pemandangan kota atau halaman dalam',
                'kebijakan_merokok' => 'Kamar non-smoking. Kamar smoking tersedia terbatas dan dapat dipilih saat pemesanan.',
                'info_sarapan' => 'Sarapan prasmanan pukul 06.30–10.00 di restoran lantai dasar.',
                'galeri' => [
                    ['images/galeri/standard-sudut-tempat-tidur.jpg', 'Area tempat tidur king'],
                    ['images/galeri/standard-sudut-meja-lampu.jpg', 'Sudut meja samping dan lampu baca'],
                    ['images/galeri/standard-sudut-jendela.jpg', 'Jendela dengan tirai dan pencahayaan alami'],
                ],
            ],
            [
                'nama_tipe' => 'Deluxe',
                'deskripsi' => 'Kamar lebih luas dengan perabot pilihan, area duduk, dan fasilitas tambahan untuk menginap yang lebih santai.',
                'harga_per_malam' => 400000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Area duduk, Balkon, Minibar, Brankas',
                'foto' => 'images/deluxe.jpg',
                'luas_m2' => 32,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'King',
                'fasilitas_kamar_mandi' => 'Shower hujan, Air panas, Perlengkapan mandi premium, Jubah mandi, Pengering rambut',
                'pemandangan' => 'Pemandangan kolam renang atau taman',
                'kebijakan_merokok' => 'Kamar non-smoking. Merokok hanya di balkon pada kamar smoking yang dipilih saat pemesanan.',
                'info_sarapan' => 'Sarapan prasmanan pukul 06.30–10.00. Sarapan di kamar dapat diminta lewat resepsionis.',
                'galeri' => [
                    ['images/galeri/deluxe-sudut-tempat-tidur.jpg', 'Area tempat tidur'],
                    ['images/galeri/deluxe-sudut-kiri.jpg', 'Sudut kiri kamar'],
                    ['images/galeri/deluxe-sudut-kanan.jpg', 'Sudut kanan kamar'],
                ],
            ],
            [
                'nama_tipe' => 'Suite',
                'deskripsi' => 'Suite premium dengan ruang tamu terpisah, cocok untuk keluarga dan tamu bisnis yang menginginkan privasi dan ruang lebih.',
                'harga_per_malam' => 750000,
                'kapasitas' => 4,
                'fasilitas' => 'AC, WiFi, Smart TV, Ruang tamu, Pantry mini, Minibar, Brankas',
                'foto' => 'images/suite.jpg',
                'luas_m2' => 58,
                'jumlah_tempat_tidur' => 2,
                'jenis_tempat_tidur' => '1 King + 1 Sofa bed',
                'fasilitas_kamar_mandi' => 'Bathtub, Shower terpisah, Air panas, Perlengkapan mandi premium, Jubah mandi, Sandal',
                'pemandangan' => 'Pemandangan panorama kota',
                'kebijakan_merokok' => 'Kamar non-smoking. Suite smoking tersedia terbatas dan dapat dipilih saat pemesanan.',
                'info_sarapan' => 'Sarapan prasmanan untuk hingga 4 tamu dapat ditambahkan saat pemesanan.',
                'galeri' => [
                    ['images/galeri/suite-sudut-tempat-tidur.jpg', 'Area tempat tidur utama'],
                    ['images/galeri/suite-sudut-kiri.jpg', 'Sudut kiri suite'],
                    ['images/galeri/suite-sudut-kanan.jpg', 'Sudut kanan suite'],
                ],
            ],
            [
                'nama_tipe' => 'Superior',
                'deskripsi' => 'Kamar yang praktis dan lebih lapang, cocok untuk pasangan atau perjalanan kerja singkat.',
                'harga_per_malam' => 325000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Meja kerja, Brankas, Teko listrik',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 28,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'Queen',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk',
                'pemandangan' => 'Pemandangan taman atau halaman dalam',
                'kebijakan_merokok' => 'Kamar non-smoking. Kamar smoking tersedia terbatas sesuai ketersediaan.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Twin',
                'deskripsi' => 'Kamar dengan dua tempat tidur terpisah, ideal untuk teman perjalanan atau rekan kerja.',
                'harga_per_malam' => 300000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, TV, Meja kerja, Lemari pakaian, Teko listrik',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 26,
                'jumlah_tempat_tidur' => 2,
                'jenis_tempat_tidur' => 'Single',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk',
                'pemandangan' => 'Pemandangan area sekitar penginapan',
                'kebijakan_merokok' => 'Kamar non-smoking. Kamar smoking tersedia terbatas sesuai ketersediaan.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Family',
                'deskripsi' => 'Kamar keluarga dengan ruang lebih lega dan kapasitas hingga empat tamu untuk menginap bersama.',
                'harga_per_malam' => 575000,
                'kapasitas' => 4,
                'fasilitas' => 'AC, WiFi, Smart TV, Area duduk, Lemari pakaian, Brankas, Minibar',
                'foto' => 'images/suite.jpg',
                'luas_m2' => 42,
                'jumlah_tempat_tidur' => 2,
                'jenis_tempat_tidur' => 'Queen + Twin',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk, Pengering rambut',
                'pemandangan' => 'Pemandangan taman dan area sekitar',
                'kebijakan_merokok' => 'Kamar keluarga bebas asap rokok.',
                'info_sarapan' => 'Sarapan untuk keluarga dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Junior Suite',
                'deskripsi' => 'Kamar suite yang nyaman dengan area duduk terpisah, cocok untuk pasangan atau keluarga kecil.',
                'harga_per_malam' => 625000,
                'kapasitas' => 3,
                'fasilitas' => 'AC, WiFi, Smart TV, Area duduk, Sofa bed, Pantry mini, Brankas',
                'foto' => 'images/suite.jpg',
                'luas_m2' => 45,
                'jumlah_tempat_tidur' => 2,
                'jenis_tempat_tidur' => 'King + Sofa bed',
                'fasilitas_kamar_mandi' => 'Bathtub, Shower, Air panas, Perlengkapan mandi premium, Pengering rambut',
                'pemandangan' => 'Pemandangan panorama kota atau taman',
                'kebijakan_merokok' => 'Kamar non-smoking. Merokok hanya di area yang telah disediakan.',
                'info_sarapan' => 'Sarapan untuk hingga tiga tamu dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Economy Room',
                'deskripsi' => 'Kamar ekonomis yang ringkas dan nyaman untuk tamu yang membutuhkan tempat istirahat praktis dengan fasilitas utama.',
                'harga_per_malam' => 225000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, TV, Meja kecil, Lemari pakaian, Teko listrik',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 20,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'Double',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk',
                'pemandangan' => 'Pemandangan area taman atau kota',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Triple Room',
                'deskripsi' => 'Kamar dengan tiga tempat tidur terpisah, sesuai untuk tiga orang teman atau keluarga kecil yang bepergian bersama.',
                'harga_per_malam' => 450000,
                'kapasitas' => 3,
                'fasilitas' => 'AC, WiFi, Smart TV, Meja kerja, Lemari pakaian, Teko listrik',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 34,
                'jumlah_tempat_tidur' => 3,
                'jenis_tempat_tidur' => '3 Single',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk, Pengering rambut',
                'pemandangan' => 'Pemandangan taman atau area sekitar hotel',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan untuk tiga tamu dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Executive Room',
                'deskripsi' => 'Kamar luas dengan area kerja dan fasilitas premium untuk tamu bisnis maupun liburan yang menginginkan kenyamanan ekstra.',
                'harga_per_malam' => 550000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Meja kerja, Kursi santai, Minibar, Brankas',
                'foto' => 'images/deluxe.jpg',
                'luas_m2' => 40,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'King',
                'fasilitas_kamar_mandi' => 'Shower hujan, Air panas, Perlengkapan mandi premium, Jubah mandi, Pengering rambut',
                'pemandangan' => 'Pemandangan kota dari lantai atas',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Honeymoon Room',
                'deskripsi' => 'Kamar bernuansa romantis dengan tempat tidur king dan area santai, cocok untuk pasangan yang merayakan momen istimewa.',
                'harga_per_malam' => 650000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Tempat tidur king, Dekorasi romantis, Sofa, Minibar, Brankas',
                'foto' => 'images/suite.jpg',
                'luas_m2' => 36,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'King',
                'fasilitas_kamar_mandi' => 'Bathtub, Shower terpisah, Air panas, Perlengkapan mandi premium, Pengering rambut',
                'pemandangan' => 'Pemandangan taman atau panorama kota',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan untuk dua tamu dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Studio Room',
                'deskripsi' => 'Kamar bergaya studio dengan area tidur, duduk, dan pantry mini dalam satu ruang yang praktis untuk masa inap lebih lama.',
                'harga_per_malam' => 475000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Pantry mini, Meja makan, Lemari pakaian, Brankas',
                'foto' => 'images/deluxe.jpg',
                'luas_m2' => 38,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'Queen',
                'fasilitas_kamar_mandi' => 'Shower, Air panas, Perlengkapan mandi, Handuk, Pengering rambut',
                'pemandangan' => 'Pemandangan taman atau kota',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
            [
                'nama_tipe' => 'Accessible Room',
                'deskripsi' => 'Kamar dengan ruang gerak lebih lega dan fasilitas pendukung aksesibilitas untuk membantu tamu berkebutuhan mobilitas khusus.',
                'harga_per_malam' => 350000,
                'kapasitas' => 2,
                'fasilitas' => 'AC, WiFi, Smart TV, Jalur kursi roda, Pegangan bantu, Sakelar mudah dijangkau, Tombol bantuan',
                'foto' => 'images/standard.jpg',
                'luas_m2' => 30,
                'jumlah_tempat_tidur' => 1,
                'jenis_tempat_tidur' => 'Queen',
                'fasilitas_kamar_mandi' => 'Shower aksesibel, Pegangan bantu, Lantai antiselip, Ruang putar kursi roda, Air panas',
                'pemandangan' => 'Pemandangan taman atau halaman dalam',
                'kebijakan_merokok' => 'Kamar bebas asap rokok.',
                'info_sarapan' => 'Sarapan prasmanan dapat ditambahkan saat pemesanan.',
                'galeri' => [],
            ],
        ];


        
$pexelsUrl = static fn (int $id): string =>
    "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w=1200";

$media = [
    'Standard' => [
        'foto' => $pexelsUrl(35831703),
        'deskripsi' => 'Kamar nyaman untuk dua tamu dengan tempat tidur king, interior sederhana, dan fasilitas esensial.',
        'galeri' => [
            [$pexelsUrl(32764943), 'Area tempat tidur king dengan pencahayaan hangat'],
            [$pexelsUrl(7614405), 'Kamar mandi dengan shower dan wastafel'],
            [$pexelsUrl(19866422), 'Area meja kerja dan komputer'],
        ],
    ],

    'Superior' => [
        'foto' => $pexelsUrl(33636637),
        'deskripsi' => 'Kamar superior dengan tempat tidur nyaman, interior modern, dan suasana yang lebih lapang.',
        'galeri' => [
            [$pexelsUrl(6186822), 'Interior kamar dengan tempat tidur dan lampu tidur'],
            [$pexelsUrl(21297769), 'Kamar mandi dengan shower, toilet, dan wastafel'],
            [$pexelsUrl(14645130), 'Area tempat tidur dan furnitur kamar'],
        ],
    ],

    'Deluxe' => [
        'foto' => $pexelsUrl(31350023),
        'deskripsi' => 'Kamar deluxe dengan interior elegan, tempat tidur nyaman, dan fasilitas tambahan untuk pengalaman menginap lebih baik.',
        'galeri' => [
            [$pexelsUrl(14036241), 'Interior kamar hotel dengan tempat tidur dan dekorasi modern'],
            [$pexelsUrl(37734660), 'Kamar mandi dengan shower dan perlengkapan modern'],
            [$pexelsUrl(18801079), 'Area sofa dan ruang santai dalam suite'],
        ],
    ],

    'Suite' => [
        'foto' => $pexelsUrl(34672512),
        'deskripsi' => 'Kamar suite dengan ruang istirahat dan area duduk terpisah untuk kenyamanan lebih.',
        'galeri' => [
            [$pexelsUrl(7031731), 'Area tempat tidur suite'],
            [$pexelsUrl(6585765), 'Kamar mandi dengan shower kaca dan perlengkapan lengkap'],
            [$pexelsUrl(6436753), 'Area ruang keluarga dengan sofa dan televisi'],
        ],
    ],

    'Twin' => [
        'foto' => $pexelsUrl(3688261),
        'deskripsi' => 'Kamar dengan dua tempat tidur single terpisah, cocok untuk teman perjalanan atau rekan kerja.',
        'galeri' => [
            [$pexelsUrl(26859040), 'Dua tempat tidur single dalam kamar twin'],
            [$pexelsUrl(28054890), 'Kamar mandi dengan wastafel dan shower'],
            [$pexelsUrl(29000012), 'Interior kamar dengan dua tempat tidur terpisah'],
        ],
    ],

    'Family' => [
        'foto' => $pexelsUrl(20200290),
        'deskripsi' => 'Kamar keluarga dengan area tidur dan ruang yang nyaman untuk menginap bersama keluarga.',
        'galeri' => [
            [$pexelsUrl(6933767), 'Area kamar dengan dua tempat tidur'],
            [$pexelsUrl(7979781), 'Area tempat tidur bertingkat untuk keluarga'],
            [$pexelsUrl(18559618), 'Kamar mandi dengan shower dan wastafel'],
        ],
    ],

    'Junior Suite' => [
        'foto' => $pexelsUrl(34645062),
        'deskripsi' => 'Junior Suite dengan interior modern, area istirahat yang luas, serta ruang duduk yang nyaman.',
        'galeri' => [
            [$pexelsUrl(6394574), 'Interior kamar suite dengan tempat tidur'],
            [$pexelsUrl(37252314), 'Kamar mandi dengan wastafel dan perlengkapan modern'],
            [$pexelsUrl(6394550), 'Area tempat tidur dan interior suite'],
        ],
    ],

    'Economy Room' => [
        'foto' => $pexelsUrl(6186829),
        'deskripsi' => 'Kamar ekonomis dengan tata ruang praktis dan fasilitas utama untuk menginap dengan nyaman.',
        'galeri' => [
            [$pexelsUrl(8082564), 'Interior kamar dengan tempat tidur dan furnitur'],
            [$pexelsUrl(18867728), 'Kamar mandi dengan wastafel dan perlengkapan dasar'],
            [$pexelsUrl(13871308), 'Interior kamar dengan furnitur kayu dan tempat tidur'],
        ],
    ],

    'Triple Room' => [
        'foto' => $pexelsUrl(14613154),
        'deskripsi' => 'Kamar untuk tiga tamu dengan tata ruang yang mendukung kenyamanan menginap bersama.',
        'galeri' => [
            [$pexelsUrl(5461590), 'Area tempat tidur single dalam kamar hotel'],
            [$pexelsUrl(20666872), 'Interior kamar dengan tempat tidur dan pencahayaan alami'],
            [$pexelsUrl(27638184), 'Kamar mandi dengan shower, toilet, dan wastafel'],
        ],
    ],

    'Executive Room' => [
        'foto' => $pexelsUrl(37831449),
        'deskripsi' => 'Kamar executive dengan suasana elegan dan area kerja yang mendukung kebutuhan perjalanan bisnis.',
        'galeri' => [
            [$pexelsUrl(19866422), 'Area meja kerja dengan komputer'],
            [$pexelsUrl(26886815), 'Interior kamar mandi modern'],
            [$pexelsUrl(31967701), 'Suasana kamar dengan pencahayaan hangat'],
        ],
    ],

    'Honeymoon Room' => [
        'foto' => $pexelsUrl(13871322),
        'deskripsi' => 'Kamar dengan dekorasi romantis, suasana hangat, dan tempat tidur yang nyaman untuk pasangan.',
        'galeri' => [
            [$pexelsUrl(13871328), 'Tempat tidur dengan dekorasi kelopak bunga'],
            [$pexelsUrl(34038226), 'Dekorasi romantis pada tempat tidur'],
            [$pexelsUrl(6585753), 'Kamar mandi dengan perlengkapan modern'],
        ],
    ],

    'Studio Room' => [
        'foto' => $pexelsUrl(6487938),
        'deskripsi' => 'Studio Room dengan konsep ruang terbuka yang menggabungkan area tidur dan dapur mini.',
        'galeri' => [
            [$pexelsUrl(7195595), 'Area tidur dan ruang makan dalam studio'],
            [$pexelsUrl(6527062), 'Area dapur dan ruang makan'],
            [$pexelsUrl(8142976), 'Interior studio dengan dapur terbuka'],
        ],
    ],

    'Accessible Room' => [
        'foto' => 'https://www.palace-omiya.co.jp/img/stay/room/09/img_gl_01.jpg',
        'deskripsi' => 'Kamar dengan desain aksesibel, ruang gerak lebih luas, serta fasilitas pendukung untuk tamu dengan kebutuhan mobilitas khusus.',
        'galeri' => [
            ['https://www.palace-omiya.co.jp/img/stay/room/09/img_gl_02.jpg', 'Area kamar mandi aksesibel dengan pegangan bantu'],
            ['https://www.palace-omiya.co.jp/img/stay/room/09/img_gl_03.jpg', 'Detail bathtub dan pegangan bantu'],
            ['https://www.palace-omiya.co.jp/img/stay/room/09/img_gl_04.jpg', 'Area gerak kursi roda dan akses kamar mandi'],
        ],
    ],
];

        // Terapkan foto dan deskripsi baru ke setiap tipe kamar
      
        // Memasukkan foto dan deskripsi dari data media
        foreach ($data as &$item) {
            $namaTipe = $item['nama_tipe'];

            if (isset($media[$namaTipe])) {
                $item['foto'] = $media[$namaTipe]['foto'] ?? $item['foto'];

                $item['deskripsi'] = $media[$namaTipe]['deskripsi'] ?? $item['deskripsi'];

                $item['galeri'] = $media[$namaTipe]['galeri'] ?? ($item['galeri'] ?? []);
            } else {
                $item['galeri'] = $item['galeri'] ?? [];
            }
        }

        unset($item);

        // Simpan data tipe kamar
        foreach ($data as $item) {
            $galeri = $item['galeri'] ?? [];

            unset($item['galeri']);

            $tipe = TipeKamar::updateOrCreate(
                ['nama_tipe' => $item['nama_tipe']],
                $item
            );

            // Perbarui atau tambahkan foto galeri
            if (!empty($galeri)) {
                foreach ($galeri as $indeks => $foto) {
                    [$path, $keterangan] = $foto;

                    FotoTipeKamar::updateOrCreate(
                        [
                            'tipe_kamar_id' => $tipe->id,
                            'urutan' => $indeks + 1,
                        ],
                        [
                            'path' => $path,
                            'keterangan' => $keterangan,
                        ]
                    );
                }

                // Hapus foto lama yang tidak digunakan
                $tipe->fotos()
                    ->where('urutan', '>', count($galeri))
                    ->delete();
            }
        }

        }
    }
