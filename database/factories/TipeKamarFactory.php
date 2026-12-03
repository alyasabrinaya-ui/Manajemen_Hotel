<?php

namespace Database\Factories;

use App\Models\TipeKamar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TipeKamar> */
class TipeKamarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nama_tipe' => fake()->unique()->word(),
            'deskripsi' => fake()->sentence(),
            'harga_per_malam' => 250000,
            'kapasitas' => 2,
            'fasilitas' => 'AC, WiFi',
        ];
    }
}
