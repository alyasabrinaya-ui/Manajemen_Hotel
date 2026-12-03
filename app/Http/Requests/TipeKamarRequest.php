<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipeKamarRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_tipe' => ['required', 'string', 'max:120', Rule::unique('tipe_kamars')->ignore($this->route('tipeKamar'))],
            'deskripsi' => ['required', 'string', 'max:6000'],
            'harga_per_malam' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:9999999999.99'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:1000'],
            'fasilitas' => ['required', 'string', 'max:4000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],

            // Detail kamar untuk halaman detail
            'luas_m2' => ['nullable', 'integer', 'min:5', 'max:1000'],
            'jumlah_tempat_tidur' => ['required', 'integer', 'min:1', 'max:20'],
            'jenis_tempat_tidur' => ['nullable', 'string', 'max:100'],
            'fasilitas_kamar_mandi' => ['nullable', 'string', 'max:4000'],
            'pemandangan' => ['nullable', 'string', 'max:160'],
            'kebijakan_merokok' => ['nullable', 'string', 'max:1000'],
            'info_sarapan' => ['nullable', 'string', 'max:1000'],

            // Galeri: foto tambahan dari beberapa sudut
            'foto_tambahan' => ['nullable', 'array', 'max:10'],
            'foto_tambahan.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'hapus_foto' => ['nullable', 'array'],
            'hapus_foto.*' => ['integer'],
        ];
    }

    public function attributes(): array
    {
        return [
            'luas_m2' => 'luas kamar',
            'jumlah_tempat_tidur' => 'jumlah tempat tidur',
            'foto_tambahan.*' => 'foto tambahan',
        ];
    }
}