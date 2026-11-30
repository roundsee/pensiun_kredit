<?php

namespace Tests\Feature;

use App\Models\DataSimulasi;
use App\Models\ProductStruct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSimulationRouteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ProductStruct::query()->updateOrCreate(
            ['produk' => 'KB-Platinum-Sendiri'],
            [
                'tenor_max' => 144,
                'usia_max' => 80,
                'rate_percent' => '0.160000',
                'dbr_percent' => '0.900000',
                'admin_angsuran_percent' => '0.100000',
                'provisi_percent' => '0.010000',
                'admin_percent' => '0.020000',
                'blokir_angsuran' => 1,
                'sort_order' => 1,
            ]
        );
    }

    public function test_public_simulation_page_is_accessible_without_login(): void
    {
        $response = $this->get('/simulasi');

        $response->assertOk();
    }

    public function test_kb_product_struct_payload_includes_simpanan_pokok(): void
    {
        ProductStruct::query()->updateOrCreate(
            ['produk' => 'Platinum'],
            [
                'kantor_bayar' => 'KB',
                'tenor_max' => 144,
                'usia_max' => 80,
                'rate_percent' => '0.160000',
                'dbr_percent' => '0.900000',
                'admin_angsuran_percent' => '0.100000',
                'provisi_percent' => '0.010000',
                'admin_percent' => '0.020000',
                'blokir_angsuran' => 1,
                'simpanan_pokok' => 25000,
                'sort_order' => 1,
            ]
        );

        $response = $this->get('/simulasi-kb');

        $response->assertOk();
        $response->assertSee('"simpanan_pokok":25000', false);
    }

    public function test_public_simulation_form_includes_simpanan_pokok_input(): void
    {
        $response = $this->get('/simulasi');

        $response->assertOk();
        $response->assertSee('SIMPANAN POKOK');
        $response->assertSee("key: 'simpanan_pokok'", false);
        $response->assertSee('simpanan_pokok: this.form.simpanan_pokok', false);
    }

    public function test_calculation_uses_product_simpanan_pokok_when_input_is_omitted(): void
    {
        ProductStruct::query()->updateOrCreate(
            ['produk' => 'KB-Platinum-Sendiri'],
            ['simpanan_pokok' => 100000]
        );

        $payload = [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_lahir' => '1956-06-02',
            'tanggal_simulasi' => '2026-08-26',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
        ];

        $response = $this->postJson('/simulasi-kb/calculate', $payload);
        $explicitZero = $this->postJson('/simulasi-kb/calculate', $payload + ['simpanan_pokok' => 0]);

        $response->assertOk();
        $response->assertJsonPath('data.simpanan_pokok', 100000);
        $this->assertEqualsWithDelta(
            100000.0,
            (float) $response->json('data.total_biaya') - (float) $explicitZero->json('data.total_biaya'),
            0.01
        );
        $this->assertEqualsWithDelta(
            (float) $response->json('data.plafond') - (float) $response->json('data.total_biaya'),
            (float) $response->json('data.terima_bersih'),
            0.01
        );
    }

    public function test_pdf_menampilkan_extra_premi(): void
    {
        $sim = new DataSimulasi();
        foreach ([
            'gaji_pensiun', 'angsuran_lain', 'sisa_gaji_saat_pengajuan', 'plafond_max',
            'plafond', 'blokir_angsuran', 'angsuran', 'biaya_adm_angs', 'total_angsuran',
            'provisi', 'administrasi', 'asuransi', 'amount_blokir_angsuran',
            'simpanan_pokok', 'pelunasan', 'tata_laksana', 'total_biaya',
            'sisa_gaji_akhir', 'terima_bersih',
        ] as $field) {
            $sim->{$field} = 0;
        }
        $sim->produk = 'Platinum';
        $sim->extra_premi = 125000;
        $sim->created_at = now();

        $html = view('products.simulasifordownload', [
            'sim' => $sim,
            'logo' => '',
            'generatedAt' => now(),
        ])->render();

        $this->assertStringContainsString('Extra Premi', $html);
        $this->assertStringContainsString('125.000', $html);
    }

    public function test_kb_calculation_endpoint_is_accessible_without_login(): void
    {
        $response = $this->postJson('/simulasi-kb/calculate', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_lahir' => '1956-06-02',
            'tanggal_simulasi' => '2026-08-26',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
        ]);

        $this->assertNotSame(302, $response->status());
    }

    public function test_kb_calculate_flags_plafond_below_product_minimum(): void
    {
        ProductStruct::query()->updateOrCreate(
            ['produk' => 'KB-Platinum-Sendiri'],
            [
                'plafond_min' => 5000000,
                'plafond_max' => 300000000,
                'tenor_max' => 144,
                'usia_max' => 80,
                'usia_masuk_min' => 18,
                'rate_percent' => '0.160000',
                'dbr_percent' => '0.900000',
                'admin_angsuran_percent' => '0.100000',
                'provisi_percent' => '0.010000',
                'admin_percent' => '0.020000',
                'blokir_angsuran' => 1,
                'sort_order' => 1,
            ]
        );

        $base = [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_lahir' => '1960-06-02',
            'tanggal_simulasi' => '2026-08-26',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 60,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
        ];

        $below = $this->postJson('/simulasi-kb/calculate', $base + ['plafond' => 1000000]);
        $below->assertOk();
        $below->assertJsonPath('limits.plafond_min', 5000000);
        $below->assertJsonPath('limits.plafond_min_valid', false);
        $below->assertJsonPath('limits.is_valid', false);

        $within = $this->postJson('/simulasi-kb/calculate', $base + ['plafond' => 5000000]);
        $within->assertOk();
        $within->assertJsonPath('limits.plafond_min_valid', true);
    }

    public function test_kb_save_endpoint_can_persist_simulation_data(): void
    {
        $response = $this->postJson('/simulasi-kb/store', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'mutasi' => 'Non Mutasi',
            'bank_asal' => 'BANK BUKOPIN',
            'bank_tujuan' => 'KB',
            'keterangan' => '',
            'nama_debitur' => 'John Doe',
            'tanggal_simulasi' => '2026-08-26',
            'tanggal_lahir' => '1956-06-02',
            'nomor_pensiun' => '12345',
            'nomor_hp' => '081234567890',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
            'tenor' => 60,
            'plafond' => 200000000,
            'nama_marketing' => '-',
            'kode_area' => '-',
            'angsuran' => 500000,
            'total_angsuran' => 500000,
            'plafond_max' => 250000000,
            'tenor_max' => 60,
            'sisa_gaji_akhir' => 2500000,
            'terima_bersih' => 3000000,
            'status' => 'trial',
        ]);

        $response->assertStatus(201);
    }

    public function test_mobile_calculation_api_does_not_redirect_to_html(): void
    {
        $response = $this->post('/api/mobile/kb-simulasi/calculate', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'mutasi' => 'Non Mutasi',
            'bank_asal' => 'BANK BUKOPIN',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'nama_marketing' => '-',
            'kode_area' => '101 - BANDUNG',
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
        ], ['Accept' => 'application/json']);

        $this->assertNotSame(302, $response->status());
        $this->assertNotSame('text/html', $response->headers->get('Content-Type'));
    }

    public function test_mobile_calculation_api_returns_error_code_in_json(): void
    {
        $response = $this->postJson('/api/mobile/kb-simulasi/calculate', [
            'produk' => 'Platinum',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('code', 'VALIDATION_ERROR');
        $response->assertJsonStructure(['message', 'code', 'errors']);
    }

    public function test_mobile_tenor_max_api_is_available(): void
    {
        $response = $this->postJson('/api/mobile/kb-simulasi/tenor-max', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
        ]);

        $response->assertOk();
        $response->assertJsonPath('code', 'TENOR_MAX_OK');
        $response->assertJsonPath('data.tenor_max', 117);
    }

    public function test_mobile_plafond_max_api_is_available(): void
    {
        $response = $this->postJson('/api/mobile/kb-simulasi/plafond-max', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
        ]);

        $response->assertOk();
        $response->assertJsonPath('code', 'PLAFOND_MAX_OK');

        // Jenis pensiun "Sendiri": DBR membatasi TOTAL angsuran (pokok + adm), tanpa cap 120000.
        $sisaGaji = 5000000 - 1500000;
        $adminAngsuran = 0.10;
        $monthlyRate = 0.16 / 12;
        $expectedPlafondMax = ((($sisaGaji * 0.90) / (1 + $adminAngsuran)) - 10000.0) * ((1 - (1 + $monthlyRate) ** -60) / $monthlyRate);
        $this->assertEqualsWithDelta($expectedPlafondMax, $response->json('data.plafond_max'), 1.0);
    }

    public function test_mobile_config_exposes_tata_laksana_fields(): void
    {
        ProductStruct::query()->updateOrCreate(
            ['produk' => 'KB-Platinum-Sendiri'],
            [
                'tenor_max' => 144,
                'usia_max' => 80,
                'rate_percent' => '0.160000',
                'dbr_percent' => '0.900000',
                'admin_angsuran_percent' => '0.100000',
                'provisi_percent' => '0.010000',
                'admin_percent' => '0.020000',
                'blokir_angsuran' => 1,
                'plafond_max' => 250000000,
                'tata_laksana' => 1750000,
                'sort_order' => 1,
            ]
        );

        $response = $this->getJson('/api/mobile/kb-simulasi/config');

        $response->assertOk();
        $this->assertEqualsWithDelta(
            1750000.0,
            (float) $response->json('product_structs.KB-Platinum-Sendiri.tata_laksana'),
            0.01
        );
        $this->assertEqualsWithDelta(
            250000000.0,
            (float) $response->json('product_structs.KB-Platinum-Sendiri.plafond_max'),
            0.01
        );
    }

    public function test_mobile_preview_api_is_available(): void
    {
        $response = $this->postJson('/api/mobile/kb-simulasi/preview', [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'mutasi' => 'Non Mutasi',
            'bank_asal' => 'BANK BUKOPIN',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'blokir_angsuran' => 1,
            'pelunasan' => 0,
        ]);

        $response->assertOk();
        $response->assertJsonPath('code', 'CALCULATION_OK');
        $response->assertJsonStructure(['message', 'code', 'data', 'display', 'limits']);
    }
}
