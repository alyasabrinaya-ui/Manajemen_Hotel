<?php

namespace Database\Factories;

use App\Models\Kamar;
use App\Models\TipeKamar;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Kamar> */
class KamarFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipe_kamar_id' => TipeKamar::factory(),
            'nomor_kamar' => fake()->unique()->numerify('###'),
            'lantai' => 1,
            'status' => 'tersedia',
            'boleh_merokok' => false,
            'ada_view' => true,
        ];
    }
}