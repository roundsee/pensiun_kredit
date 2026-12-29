<?php

namespace Database\Seeders;

use App\Models\InsuranceRate;
use Illuminate\Database\Seeder;

class InsuranceRatesSeeder_ks extends Seeder
{
    /**
     * Tarif asuransi pendana KS berdasarkan usia.
     * Persen premi dikonversi ke premium_per_million (persen x 10:
     * 18% -> 180, karena hasil resolusi = premium_per_million / 1000).
     */
    public function run(): void
    {
        $bands = [
            ['usia' => '40-69', 'percent' => 18],
            ['usia' => '70-74', 'percent' => 20],
            ['usia' => '75-79', 'percent' => 25],
            ['usia' => '80-85', 'percent' => 30],
        ];

        foreach (['Platinum', 'Regular'] as $product) {
            foreach ($bands as $band) {
                InsuranceRate::updateOrCreate([
                    'product' => $product,
                    'bank_tujuan' => null,
                    'pendana' => 'KS',
                    'tenor' => null,
                    'usia' => $band['usia'],
                ], [
                    'premium_per_million' => (float) ($band['percent'] * 10),
                ]);
            }
        }
    }
}
