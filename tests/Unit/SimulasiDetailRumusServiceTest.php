<?php

namespace Tests\Unit;

use App\Models\ProductStruct;
use App\Models\ProductStructLog;
use App\Services\SimulasiDetailRumusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulasiDetailRumusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_product_struct_detail_menampilkan_field_yang_dipakai(): void
    {
        ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.16,
            'dbr_percent' => 0.9,
            'admin_angsuran_percent' => 0.1,
            'blokir_angsuran' => 1,
            'simpanan_pokok' => 25000,
            'sort_order' => 1,
        ]);

        $rows = app(SimulasiDetailRumusService::class)->buildProductStructDetail([
            'bank_tujuan' => 'KB',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
        ]);

        $values = collect($rows)->mapWithKeys(fn (array $row) => [$row['label'] => $row['value']])->all();

        $this->assertSame('KB / Platinum / Sendiri', $rows[0]['value']);
        $this->assertSame('KB-Platinum-Sendiri', $values['Produk']);
        $this->assertSame('KB', $values['Kantor Bayar']);
        $this->assertSame('Rp 1.000.000', $values['Plafond min']);
        $this->assertSame('Rp 300.000.000', $values['Plafond max']);
        $this->assertSame('120', $values['Tenor max']);
        $this->assertSame('16%', $values['Rate Kredit']);
        $this->assertSame('Rp 25.000', $values['Simpanan Pokok']);
        $this->assertSame('-', $values['Tata Laksana']);
    }

    public function test_build_product_struct_detail_kosong_jika_struct_tidak_ditemukan(): void
    {
        $rows = app(SimulasiDetailRumusService::class)->buildProductStructDetail([
            'bank_tujuan' => 'KB',
            'produk' => 'Produk-Tidak-Ada',
            'jenis_pensiun' => 'Sendiri',
        ]);

        $this->assertSame([], $rows);
    }

    public function test_detail_product_struct_menandai_nilai_override_sebagai_deviasi(): void
    {
        ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'rate_percent' => 0.16,
            'admin_angsuran_percent' => 0.1,
            'blokir_angsuran' => 1,
        ]);

        $service = app(SimulasiDetailRumusService::class);
        $base = [
            'bank_tujuan' => 'KB',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
        ];

        $deviasi = collect($service->buildProductStructDetail($base + [
            'rate_percent_override' => 14,
            'blokir_angsuran' => 5,
        ]))->mapWithKeys(fn (array $row) => [$row['label'] => $row['value']])->all();

        $sama = collect($service->buildProductStructDetail($base + [
            'rate_percent_override' => 16,
            'blokir_angsuran' => 1,
        ]))->mapWithKeys(fn (array $row) => [$row['label'] => $row['value']])->all();

        $this->assertSame('14% (DEVIASI)', $deviasi['Rate Kredit']);
        // Blokir angsuran adalah input manual, bukan override product_struct.
        $this->assertSame('1', $deviasi['Blokir Angsuran']);
        $this->assertSame('16%', $sama['Rate Kredit']);
        $this->assertSame('1', $sama['Blokir Angsuran']);
    }

    public function test_update_product_struct_menyimpan_nilai_sebelumnya(): void
    {
        $struct = ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'rate_percent' => 0.18,
        ]);

        $struct->update(['rate_percent' => 0.20]);

        $log = ProductStructLog::query()->firstOrFail();
        $this->assertSame('KB-Platinum-Sendiri', $log->produk);
        $this->assertEqualsWithDelta(0.18, (float) $log->payload['rate_percent'], 0.000001);
        $this->assertEqualsWithDelta(0.20, (float) $struct->fresh()->rate_percent, 0.000001);
    }

    public function test_detail_product_struct_memakai_versi_saat_simulasi(): void
    {
        $struct = ProductStruct::query()->create([
            'produk' => 'KB-Platinum-Sendiri',
            'rate_percent' => 0.18,
        ]);

        // Update rate menjadi 20% pada 14 Desember 2026; log otomatis menyimpan
        // snapshot nilai lama (18%) dengan waktu update tersebut.
        $struct->update(['rate_percent' => 0.20]);
        ProductStructLog::query()->update([
            'created_at' => '2026-12-14 10:00:00',
            'updated_at' => '2026-12-14 10:00:00',
        ]);

        $data = [
            'bank_tujuan' => 'KB',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
        ];
        $service = app(SimulasiDetailRumusService::class);

        $historis = collect($service->buildProductStructDetail($data, '2026-12-01 09:00:00'))
            ->mapWithKeys(fn (array $row) => [$row['label'] => $row['value']])->all();
        $terkini = collect($service->buildProductStructDetail($data, '2026-12-16 09:00:00'))
            ->mapWithKeys(fn (array $row) => [$row['label'] => $row['value']])->all();

        $this->assertSame('18%', $historis['Rate Kredit']);
        $this->assertSame('Log perubahan product_struct', $historis['Sumber data']);
        $this->assertSame('20%', $terkini['Rate Kredit']);
        $this->assertSame('Product_struct saat ini', $terkini['Sumber data']);
    }
}
