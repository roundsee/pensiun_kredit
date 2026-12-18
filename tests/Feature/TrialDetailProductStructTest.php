<?php

namespace Tests\Feature;

use App\Models\DataSimulasi;
use App\Models\ProductStruct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrialDetailProductStructTest extends TestCase
{
    use RefreshDatabase;

    public function test_popup_detail_rumus_memiliki_tombol_rac(): void
    {
        ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.16,
            'sort_order' => 1,
        ]);

        DataSimulasi::query()->create([
            'status' => 'trial',
            'nama_debitur' => 'Lili Test',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'detail_rumus' => [],
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('data_simulasi.trial.list'));

        $response->assertOk();
        $response->assertSee('Lihat RAC');
        $response->assertSee('data-product-struct', false);
        $response->assertSee('Download PDF');
        $response->assertSee('detail-rumus/pdf');
        $response->assertSee('KB-Platinum-Sendiri');
        $response->assertSee('Plafond min');
    }

    public function test_popup_menampilkan_deviasi_override(): void
    {
        ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'rate_percent' => 0.16,
            'sort_order' => 1,
        ]);

        DataSimulasi::query()->create([
            'status' => 'trial',
            'nama_debitur' => 'Lili Deviasi',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'rate_percent_override' => 14,
            'detail_rumus' => [],
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('data_simulasi.trial.list'));

        $response->assertOk();
        $response->assertSee('14% (DEVIASI)');
    }
}
