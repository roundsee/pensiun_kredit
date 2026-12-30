<?php

namespace Tests\Feature;

use App\Models\DataSimulasi;
use App\Models\DataSimulasiPelengkap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KbSimulationStoreEditTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'mutasi' => 'Non Mutasi',
            'bank_asal' => '',
            'bank_tujuan' => 'KB',
            'nama_debitur' => 'John Doe',
            'tanggal_simulasi' => '2026-08-26',
            'tanggal_lahir' => '1956-06-02',
            'nomor_pensiun' => '12345',
            'nomor_hp' => '081234567890',
            'instansi' => 'TASPEN',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'blokir_angsuran' => 3,
            'pelunasan' => 0,
            'tenor' => 60,
            'plafond' => 200000000,
        ], $overrides);
    }

    private function existingRecord(): DataSimulasi
    {
        return DataSimulasi::query()->create([
            'nama_debitur' => 'Data Lama',
            'status' => 'confirmed',
            'blokir_angsuran' => 1,
            'tenor' => 12,
            'plafond' => 10000000,
        ]);
    }

    public function test_store_with_id_updates_existing_row_instead_of_inserting_new_one(): void
    {
        $existing = $this->existingRecord();

        $response = $this->postJson(route('kb_simulasi.store'), $this->payload([
            'id' => $existing->id,
            'nama_debitur' => 'Data Baru',
        ]));

        $response->assertOk()->assertJsonPath('id', $existing->id);
        $this->assertSame(1, DataSimulasi::query()->count());
        $this->assertSame(1, DataSimulasiPelengkap::query()->count());

        $existing->refresh();
        $this->assertSame('Data Baru', $existing->nama_debitur);
        $this->assertSame(3, (int) $existing->blokir_angsuran);
        $this->assertEqualsWithDelta(
            3 * (float) $existing->total_angsuran,
            (float) $existing->amount_blokir_angsuran,
            0.01
        );
        // Status tidak diturunkan menjadi "trial" saat edit.
        $this->assertSame('confirmed', $existing->status);
    }

    public function test_store_without_id_still_creates_a_new_row(): void
    {
        $existing = $this->existingRecord();

        $response = $this->postJson(route('kb_simulasi.store'), $this->payload());

        $response->assertStatus(201);
        $this->assertNotSame($existing->id, $response->json('id'));
        $this->assertSame(2, DataSimulasi::query()->count());
        $this->assertSame(3, (int) DataSimulasi::query()->find($response->json('id'))->blokir_angsuran);
    }

    public function test_store_rejects_unknown_edit_id(): void
    {
        $response = $this->postJson(route('kb_simulasi.store'), $this->payload(['id' => 999999]));

        $response->assertStatus(422);
        $this->assertSame(0, DataSimulasi::query()->count());
    }
}
