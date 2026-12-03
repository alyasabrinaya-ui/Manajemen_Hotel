<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class TipeKamar extends Model
{
    use HasFactory;

    protected $table = 'tipe_kamars';

    protected $fillable = [
        'nama_tipe',
        'deskripsi',
        'harga_per_malam',
        'kapasitas',
        'fasilitas',
        'foto',
        'luas_m2',
        'jumlah_tempat_tidur',
        'jenis_tempat_tidur',
        'fasilitas_kamar_mandi',
        'pemandangan',
        'kebijakan_merokok',
        'info_sarapan',
    ];

    protected function casts(): array
    {
        return ['harga_per_malam' => 'decimal:2'];
    }

   

public function fotoUrl(): string
{
    if (! $this->foto) {
        return asset('images/standard.jpg');
    }

    // Foto dari internet (Unsplash, Pexels, dan lainnya).
    if (
        str_starts_with($this->foto, 'http://') ||
        str_starts_with($this->foto, 'https://')
    ) {
        return $this->foto;
    }

    // Foto bawaan folder public/images.
    if (str_starts_with($this->foto, 'images/')) {
        return asset($this->foto);
    }

    // Foto dari Supabase Storage.
    return Storage::disk(config('hotel.disk_foto'))->url($this->foto);
}



    public function daftarFasilitas(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->fasilitas))));
    }

    public function daftarFasilitasKamarMandi(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->fasilitas_kamar_mandi))));
    }

    /**
     * Foto untuk galeri: foto utama lebih dulu, lalu foto tambahan berurutan.
     * Setiap item: ['url' => ..., 'keterangan' => ...].
     */
    public function galeri(): array
    {
        $daftar = [['url' => $this->fotoUrl(), 'keterangan' => 'Foto utama '.$this->nama_tipe]];

        foreach ($this->fotos as $foto) {
            $daftar[] = ['url' => $foto->url(), 'keterangan' => $foto->keterangan ?: $this->nama_tipe];
        }

        return $daftar;
    }

    public function fotos(): HasMany
    {
        return $this->hasMany(FotoTipeKamar::class)->orderBy('urutan')->orderBy('id');
    }

    public function kamars(): HasMany
    {
        return $this->hasMany(Kamar::class);
    }

    public function reservasis(): HasMany
    {
        return $this->hasMany(Reservasi::class);
    }
}