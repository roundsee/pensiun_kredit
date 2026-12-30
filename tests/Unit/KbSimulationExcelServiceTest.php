<?php

namespace Tests\Unit;

use App\Models\InsuranceRate;
use App\Models\ProductStruct;
use App\Services\KbSimulationExcelService;
use Carbon\Carbon;
use Database\Seeders\InsuranceRatesSeeder_mantap;
use Database\Seeders\InsuranceRatesSeederRegular;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KbSimulationExcelServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seed_inserts_default_insurance_rates_for_live_app(): void
    {
        Artisan::call('db:seed');

        $this->assertGreaterThan(0, DB::table('insurance_rates')->count());
        $this->assertGreaterThan(0, DB::table('insurance_rates')
            ->where('product', 'Platinum')
            ->whereNull('bank_tujuan')
            ->count());
    }

    public function test_insurance_seeders_can_be_run_twice_without_duplicate_rows(): void
    {
        Artisan::call('db:seed', ['--class' => InsuranceRatesSeederRegular::class]);
        $regularCount = DB::table('insurance_rates')->where('product', 'regular')->count();
        Artisan::call('db:seed', ['--class' => InsuranceRatesSeederRegular::class]);
        $this->assertSame($regularCount, DB::table('insurance_rates')->where('product', 'regular')->count());

        Artisan::call('db:seed', ['--class' => InsuranceRatesSeeder_mantap::class]);
        $mantapCount = DB::table('insurance_rates')->where('bank_tujuan', 'MANTAP')->count();
        Artisan::call('db:seed', ['--class' => InsuranceRatesSeeder_mantap::class]);
        $this->assertSame($mantapCount, DB::table('insurance_rates')->where('bank_tujuan', 'MANTAP')->count());
    }

    public function test_it_allows_creating_insurance_rate_with_bank_and_usia_fields(): void
    {
        $rate = \App\Models\InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => 'BRI',
            'tenor' => 60,
            'usia' => '55-60',
            'premium_per_million' => 235.31,
        ]);

        $this->assertSame('BRI', $rate->bank_tujuan);
        $this->assertSame('55-60', $rate->usia);
        $this->assertSame(60, $rate->tenor);
        $this->assertEqualsWithDelta(235.31, $rate->premium_per_million, 0.0001);
    }

    public function test_it_uses_distinct_kantor_bayar_for_bank_tujuan_options(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        ProductStruct::query()->create([
            'produk' => 'Regular',
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 250000000,
            'tenor_max' => 120,
            'rate_percent' => 0.13,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.04,
            'blokir_angsuran' => 1,
            'taspen' => 800000,
            'tata_laksana' => 1500000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.09,
            'dbr_percent' => 0.90,
            'asabri' => 300000,
            'usia_masuk_max' => 80,
            'sort_order' => 2,
        ]);

        ProductStruct::query()->create([
            'produk' => 'Regular 2',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 250000000,
            'tenor_max' => 120,
            'rate_percent' => 0.13,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.04,
            'blokir_angsuran' => 1,
            'taspen' => 800000,
            'tata_laksana' => 1500000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.09,
            'dbr_percent' => 0.90,
            'asabri' => 300000,
            'usia_masuk_max' => 80,
            'sort_order' => 3,
        ]);

        $options = (new KbSimulationExcelService())->getSelectOptions();

        $this->assertSame(['KB', 'MANTAP'], $options['bank_tujuan']);
    }

    public function test_it_finds_product_struct_when_bank_and_product_are_stored_separately(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'firstProductStructForKeys');
        $method->setAccessible(true);

        $struct = $method->invoke($service, ['KB-Platinum-Sendiri', 'Platinum-Sendiri']);

        $this->assertNotNull($struct);
        $this->assertSame('Platinum', $struct->produk);
        $this->assertSame('KB', $struct->kantor_bayar);
    }

    public function test_it_defaults_to_one_when_no_valid_blokir_selection_is_provided(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveBlokirAngsuranCount');
        $method->setAccessible(true);

        $count = $method->invoke($service, [
            'bank_asal' => 'BANK BTPN',
            'bank_tujuan' => 'MANTAP',
            'blokir_angsuran' => null,
        ]);

        $this->assertSame(1, $count);
    }

    public function test_it_keeps_manual_blokir_selection_for_special_bank_mantap(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveBlokirAngsuranCount');
        $method->setAccessible(true);

        $count = $method->invoke($service, [
            'bank_asal' => 'BANK BTPN',
            'bank_tujuan' => 'MANTAP',
            'blokir_angsuran' => 3,
        ]);

        $this->assertSame(3, $count);
    }

    public function test_it_keeps_manual_blokir_selection_for_special_bank_mantap_when_user_selects_two(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveBlokirAngsuranCount');
        $method->setAccessible(true);

        $count = $method->invoke($service, [
            'bank_asal' => 'BTPN',
            'bank_tujuan' => 'MANTAP',
            'blokir_angsuran' => 2,
        ]);

        $this->assertSame(2, $count);
    }

    public function test_it_keeps_manual_blokir_selection_for_mantap_when_bank_is_not_special(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveBlokirAngsuranCount');
        $method->setAccessible(true);

        $count = $method->invoke($service, [
            'bank_asal' => 'BANK MANDIRI',
            'bank_tujuan' => 'MANTAP',
            'blokir_angsuran' => 3,
        ]);

        $this->assertSame(3, $count);
    }

    public function test_it_defaults_to_one_when_mantap_non_special_bank_has_no_valid_selection(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveBlokirAngsuranCount');
        $method->setAccessible(true);

        $count = $method->invoke($service, [
            'bank_asal' => 'BANK MANDIRI',
            'bank_tujuan' => 'MANTAP',
            'blokir_angsuran' => null,
        ]);

        $this->assertSame(1, $count);
    }

    public function test_it_includes_simpanan_pokok_in_total_biaya_for_kb_and_mantap(): void
    {
        $service = new KbSimulationExcelService();

        $baseKb = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'simpanan_pokok' => 0,
        ]);

        $resultKb = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'simpanan_pokok' => 100000,
        ]);

        $this->assertSame(100000.0, round((float) $resultKb['simpanan_pokok'], 2));
        $this->assertEqualsWithDelta(100000.0, (float) $resultKb['total_biaya'] - (float) $baseKb['total_biaya'], 0.01);
        $this->assertEqualsWithDelta(100000.0, (float) $baseKb['terima_bersih'] - (float) $resultKb['terima_bersih'], 0.01);

        $baseMantap = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'simpanan_pokok' => 0,
        ]);

        $resultMantap = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'simpanan_pokok' => 100000,
        ]);

        $this->assertSame(100000.0, round((float) $resultMantap['simpanan_pokok'], 2));
        $this->assertEqualsWithDelta(100000.0, (float) $resultMantap['total_biaya'] - (float) $baseMantap['total_biaya'], 0.01);
    }

    public function test_it_detects_max_age_exceeded_when_date_is_past_the_80th_birthday(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'isDatePastMaxAge');
        $method->setAccessible(true);

        $this->assertTrue($method->invoke($service, Carbon::parse('1945-12-31'), Carbon::parse('2026-01-01'), 80));
        $this->assertFalse($method->invoke($service, Carbon::parse('1945-12-31'), Carbon::parse('2025-12-31'), 80));
    }

    public function test_it_reduces_tenor_max_to_zero_when_borrower_is_past_80th_birthday(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'calculateTenorMaxFromProductStruct');
        $method->setAccessible(true);

        $tenorMax = $method->invoke($service, 'KB', 'Platinum', 'Sendiri', '1945-12-31', '2026-01-01');

        $this->assertSame(0, $tenorMax);
    }

    public function test_it_formats_age_text_with_years_and_months(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'buildAgeText');
        $method->setAccessible(true);

        [$text, $years] = $method->invoke($service, Carbon::parse('1945-12-31'), Carbon::parse('2021-03-31'));

        $this->assertSame('75 thn 3 bln', $text);
        $this->assertSame(75, $years);
    }

    public function test_it_sets_tenor_max_to_84_for_birthdate_25_09_1953(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-09-22',
            'tanggal_lahir' => '1953-09-25',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 85,
            'plafond' => 100000000,
        ]);

        $this->assertSame(84, (int) $result['tenor_max']);
    }

    public function test_it_exposes_usia_lunas_text_for_pdf_display(): void
    {
        $sim = new \App\Models\DataSimulasi([
            'tanggal_lahir' => '1946-10-20',
            'tgl_lunas' => '2026-09-22',
            'usia_lunas' => 79,
        ]);

        $this->assertSame('79 thn 11 bln', $sim->usia_lunas_text);
    }

    public function test_it_returns_plafond_rekomendasi_alias_for_the_calculation_result(): void
    {
        $service = new KbSimulationExcelService();

        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        $this->assertArrayHasKey('plafond_rekomendasi', $result);
        $this->assertSame((float) $result['plafond_max'], (float) $result['plafond_rekomendasi']);
    }

    public function test_it_clamps_tenor_to_product_struct_max_when_input_exceeds_limit(): void
    {
        ProductStruct::query()->create([
            'produk' => 'MANTAP-Platinum-Janda',
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 96,
            'rate_percent' => 0.16,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 1,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Janda',
            'bank_tujuan' => 'MANTAP',
            'tanggal_simulasi' => '2026-09-08',
            'tanggal_lahir' => '1990-01-01',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 120,
            'plafond' => 100000000,
        ]);

        $this->assertSame(96, (int) $result['tenor_max']);
        $this->assertSame(96, (int) $result['tenor']);
    }

    public function test_it_uses_product_struct_flagging_values_for_instansi(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $taspenResult = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'tata_laksana_plus_percent_override' => 1,
        ]);

        $asabriResult = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'instansi' => 'ASABRI',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
            'tata_laksana_plus_percent_override' => 1,
        ]);

        // tata_laksana (baris) = (tata_laksana% * plafond) + flagging + materai + ext percent
        // TASPEN: (200.000.000 * 0) + 850.000 + 80.000 + (200.000.000 * 0.01) = 2.930.000
        $this->assertSame(2930000.0, (float) $taspenResult['tata_laksana']);
        // ASABRI: 0 + 350.000 + 80.000 + 2.000.000 = 2.430.000
        $this->assertSame(2430000.0, (float) $asabriResult['tata_laksana']);
        // Komponen ext percent: 200.000.000 * 0.01 = 2.000.000 (sudah termasuk di tata_laksana)
        $this->assertSame(2000000.0, (float) $taspenResult['tata_laksana_plus']);
        $this->assertSame(2000000.0, (float) $asabriResult['tata_laksana_plus']);
    }

    public function test_it_resolves_ks_insurance_rate_by_age_band_for_pendana(): void
    {
        foreach ([
            ['usia' => '40-69', 'premium_per_million' => 180],
            ['usia' => '70-74', 'premium_per_million' => 200],
            ['usia' => '75-79', 'premium_per_million' => 250],
            ['usia' => '80-85', 'premium_per_million' => 300],
        ] as $band) {
            InsuranceRate::query()->create([
                'product' => 'Regular',
                'bank_tujuan' => null,
                'pendana' => 'KS',
                'tenor' => null,
                'usia' => $band['usia'],
                'premium_per_million' => $band['premium_per_million'],
            ]);
        }

        // Tarif bank generik yang seharusnya kalah dari tarif khusus pendana KS.
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => 'KB',
            'pendana' => null,
            'tenor' => 60,
            'usia' => null,
            'premium_per_million' => 100,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        foreach ([
            40 => 0.18,
            69 => 0.18,
            70 => 0.20,
            74 => 0.20,
            75 => 0.25,
            79 => 0.25,
            80 => 0.30,
            85 => 0.30,
        ] as $usia => $expectedPercent) {
            $percent = $method->invoke($service, 'KB', 'Regular', 60, $usia, 'KS');
            $this->assertEqualsWithDelta($expectedPercent, (float) $percent, 0.0000001, "usia {$usia}");
        }
    }

    public function test_it_treats_tenor_zero_insurance_rows_as_age_only_rates(): void
    {
        // Database dengan kolom tenor NOT NULL hanya bisa menyimpan 0
        // sebagai penanda age-only; tarifnya tetap harus menang untuk KS.
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => null,
            'pendana' => 'KS',
            'tenor' => 0,
            'usia' => '70-74',
            'premium_per_million' => 200,
        ]);
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => 'KB',
            'pendana' => null,
            'tenor' => 60,
            'usia' => null,
            'premium_per_million' => 100,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        $percent = $method->invoke($service, 'KB', 'Regular', 60, 72, 'KS');
        $this->assertEqualsWithDelta(0.20, (float) $percent, 0.0000001);
    }

    public function test_it_falls_back_to_existing_bank_insurance_rate_for_new_pendana_without_specific_rate(): void
    {
        // Tarif MANTAP existing (ternormalisasi berpendana AT oleh migrasi).
        InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => 'MANTAP',
            'pendana' => 'AT',
            'tenor' => 60,
            'usia' => null,
            'premium_per_million' => 55,
        ]);
        // Tarif generik yang seharusnya kalah dari tarif bank bersama.
        InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => null,
            'pendana' => null,
            'tenor' => null,
            'usia' => null,
            'premium_per_million' => 100,
        ]);
        // Tarif khusus KS per usia.
        InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => null,
            'pendana' => 'KS',
            'tenor' => null,
            'usia' => '70-74',
            'premium_per_million' => 200,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        // FB-MANTAP belum punya tarif khusus: memakai tarif MANTAP existing
        // tanpa perlu input baru.
        $fbPercent = $method->invoke($service, 'MANTAP', 'Platinum', 60, 72, 'FB');
        $this->assertEqualsWithDelta(0.055, (float) $fbPercent, 0.0000001);

        // KS tetap menang atas tarif bank bersama bila tarif khususnya ada.
        $ksPercent = $method->invoke($service, 'MANTAP', 'Platinum', 60, 72, 'KS');
        $this->assertEqualsWithDelta(0.20, (float) $ksPercent, 0.0000001);
    }

    public function test_calculate_uses_ks_insurance_rate_for_ks_pendana(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 500000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => null,
            'pendana' => 'KS',
            'tenor' => null,
            'usia' => '70-74',
            'premium_per_million' => 200,
        ]);
        InsuranceRate::query()->create([
            'product' => 'Platinum',
            'bank_tujuan' => 'KB',
            'pendana' => null,
            'tenor' => null,
            'usia' => null,
            'premium_per_million' => 100,
        ]);

        $service = new KbSimulationExcelService();
        $baseInput = [
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1954-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 60,
            'plafond' => 100000000,
        ];

        // Umur 72 tahun: tarif KS 20% dari plafond.
        $ksResult = $service->calculate($baseInput + ['produk' => 'KS-KB-Platinum-Sendiri']);
        $this->assertSame('KS', $ksResult['pendana']);
        $this->assertSame(20000000.0, (float) $ksResult['asuransi']);

        // Pendana lain (AT) memakai tarif bank generik 10% dari plafond.
        $atResult = $service->calculate($baseInput + ['produk' => 'Platinum', 'pendana' => 'AT']);
        $this->assertSame(10000000.0, (float) $atResult['asuransi']);
    }

    public function test_it_uses_product_struct_materai_in_tata_laksana(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 500000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'materai' => 100000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();
        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        // Tata laksana = 0 (persen) + flagging TASPEN 850.000 + materai struct 100.000 + ext 0.
        $this->assertSame(950000.0, (float) $result['tata_laksana']);
    }

    public function test_tata_laksana_plus_percent_is_folded_into_tata_laksana(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 500000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.05,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 100000000,
            'tata_laksana_plus_percent_override' => 5,
        ]);

        // Baris TATA LAKSANA sudah memuat ext: (0 + 850.000 + 80.000) + (100.000.000 * 0.05) = 5.930.000
        $this->assertSame(5930000.0, (float) $result['tata_laksana']);
        // Komponen ext percent: 100.000.000 * 0.05 = 5.000.000 (sudah termasuk di tata_laksana)
        $this->assertSame(5000000.0, (float) $result['tata_laksana_plus']);

        // Override persen tata laksana + berasal dari data simulasi (bukan product struct).
        $overrideResult = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 100000000,
            'tata_laksana_plus_percent_override' => 2,
        ]);

        // Baris TATA LAKSANA: (0 + 850.000 + 80.000) + (100.000.000 * 0.02) = 2.930.000
        $this->assertSame(2930000.0, (float) $overrideResult['tata_laksana']);
        // Komponen amount dari persen tata laksana + saja: 100.000.000 * 0.02
        $this->assertSame(2000000.0, (float) $overrideResult['tata_laksana_plus']);
    }

    public function test_tata_laksana_plus_is_ignored_when_no_override_is_provided(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 500000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.03,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        // Tanpa override (mis. dari mobile): product_struct.tata_laksana_plus_percent
        // tidak dipakai, sehingga ext = 0.
        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 100000000,
        ]);

        // Ext: 0 karena tidak ada input simulasi.
        $this->assertSame(0.0, (float) $result['tata_laksana_plus']);
        // Baris TATA LAKSANA: 0 + 850.000 + 80.000 = 930.000
        $this->assertSame(930000.0, (float) $result['tata_laksana']);

        // Override persen dari input simulasi tetap dipakai bila diisi.
        $overrideResult = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 100000000,
            'tata_laksana_plus_percent_override' => 1,
        ]);

        // Ext: 100.000.000 * 0.01 = 1.000.000 (bukan 0.03)
        $this->assertSame(1000000.0, (float) $overrideResult['tata_laksana_plus']);
    }

    public function test_max_ext_fee_caps_tata_laksana_plus_percent_override(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 500000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 0,
            'tata_laksana_plus_percent' => 0.03,
            'max_ext_fee' => 0.02,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();
        $baseInput = [
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'MANTAP',
            'instansi' => 'TASPEN',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 100000000,
        ];

        // Override 5% melebihi max_ext_fee 2%, sehingga di-cap menjadi 2%.
        $capped = $service->calculate(array_merge($baseInput, [
            'tata_laksana_plus_percent_override' => 5,
        ]));
        $this->assertSame(2000000.0, (float) $capped['tata_laksana_plus']);

        // Override 1% masih di bawah cap, dipakai apa adanya.
        $allowed = $service->calculate(array_merge($baseInput, [
            'tata_laksana_plus_percent_override' => 1,
        ]));
        $this->assertSame(1000000.0, (float) $allowed['tata_laksana_plus']);

        // Tanpa override: product_struct.tata_laksana_plus_percent tidak dipakai (ext = 0).
        $default = $service->calculate($baseInput);
        $this->assertSame(0.0, (float) $default['tata_laksana_plus']);
    }

    public function test_it_adds_data_maintenance_to_admin_angsuran_when_defined_on_product_struct(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'data_maintenance' => 50000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        ProductStruct::query()->where('produk', 'Platinum')->update(['data_maintenance' => 0]);
        $baseResult = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        ProductStruct::query()->where('produk', 'Platinum')->update(['data_maintenance' => 50000]);
        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        $this->assertSame(50000.0, (float) $result['data_maintenance']);
        // Angsuran (PMT) tidak lagi terpengaruh data_maintenance.
        $this->assertEqualsWithDelta(0.0, (float) $result['angsuran'] - (float) $baseResult['angsuran'], 0.01);
        // Biaya adm angsuran naik tepat sebesar data_maintenance (fixed fee).
        $this->assertEqualsWithDelta(50000.0, (float) $result['biaya_adm_angs'] - (float) $baseResult['biaya_adm_angs'], 0.01);
        // Total angsuran naik sebesar data_maintenance.
        $this->assertEqualsWithDelta(50000.0, (float) $result['total_angsuran'] - (float) $baseResult['total_angsuran'], 0.01);
    }

    public function test_it_reduces_plafond_max_when_data_maintenance_is_present(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'data_maintenance' => 0,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $withoutMaintenance = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        ProductStruct::query()->where('produk', 'Platinum')->update(['data_maintenance' => 50000]);

        $withMaintenance = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 200000000,
        ]);

        $this->assertLessThan((float) $withoutMaintenance['plafond_max'], (float) $withMaintenance['plafond_max']);
    }

    public function test_regular_insurance_uses_monthly_tenor_when_table_uses_months(): void
    {
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'tenor' => 12,
            'usia' => 69,
            'premium_per_million' => 10.83,
        ]);
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'tenor' => 144,
            'usia' => 69,
            'premium_per_million' => 178.67,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        $percent = $method->invoke($service, 'KB', 'Regular', 143, 63);

        $this->assertEqualsWithDelta(0.17867, $percent, 0.0000001);
    }

    public function test_regular_insurance_uses_age_band_and_converts_tenor_months_to_years(): void
    {
        InsuranceRate::query()->create([
            'product' => 'regular',
            'tenor' => 15,
            'usia' => 49,
            'premium_per_million' => 85.63,
        ]);
        InsuranceRate::query()->create([
            'product' => 'regular',
            'tenor' => 12,
            'usia' => 69,
            'premium_per_million' => 178.67,
        ]);
        InsuranceRate::query()->create([
            'product' => 'regular',
            'tenor' => 13,
            'usia' => 69,
            'premium_per_million' => 198.98,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        $percent = $method->invoke($service, 'KB', 'Regular', 143, 63);

        $this->assertEqualsWithDelta(0.17867, $percent, 0.0000001);
    }

    public function test_age_only_insurance_rate_is_used_for_positive_tenor(): void
    {
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => 'KB',
            'tenor' => null,
            'usia' => 69,
            'premium_per_million' => 178.67,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        $percent = $method->invoke($service, 'KB', 'Regular', 143, 63);

        $this->assertEqualsWithDelta(0.17867, $percent, 0.0000001);
    }

    public function test_ineligible_bank_rate_does_not_shadow_eligible_generic_rate(): void
    {
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => 'KB',
            'tenor' => 12,
            'premium_per_million' => 1.00,
        ]);
        InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => null,
            'tenor' => 24,
            'premium_per_million' => 2.00,
        ]);

        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveInsurancePercent');
        $method->setAccessible(true);

        $percent = $method->invoke($service, 'KB', 'Regular', 24, 63);

        $this->assertEqualsWithDelta(0.002, $percent, 0.0000001);
    }

    public function test_it_falls_back_to_plain_product_key_when_bank_prefix_is_not_present_in_product_struct(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveProductStructKeys');
        $method->setAccessible(true);

        $keys = $method->invoke($service, 'KB', 'Platinum', 'Sendiri');

        // Kode berpendana diprioritaskan; kunci legacy/plain tetap jadi fallback.
        $this->assertSame(['CKB-KB-Platinum-Sendiri', 'KB-Platinum-Sendiri', 'Platinum-Sendiri', 'Platinum'], $keys);
    }

    public function test_it_resolves_product_struct_with_normalized_bank_name(): void
    {
        $service = new KbSimulationExcelService();
        $method = new \ReflectionMethod($service, 'resolveProductStructKeys');
        $method->setAccessible(true);

        $keys = $method->invoke($service, 'BANK MANTAP', 'Platinum', 'Sendiri');

        // Opsi bank tujuan berawalan BANK tetap menemukan struct AT-MANTAP-....
        $this->assertContains('AT-BANK MANTAP-Platinum-Sendiri', $keys);
        $this->assertContains('AT-MANTAP-Platinum-Sendiri', $keys);
        $this->assertContains('MANTAP-Platinum-Sendiri', $keys);
    }

    public function test_it_builds_product_code_with_pendana_prefix(): void
    {
        $service = new KbSimulationExcelService();

        $this->assertSame('CKB-KB-Platinum-Sendiri', $service->buildKodeProduk('KB', 'Platinum', 'Sendiri'));
        $this->assertSame('CKB-KB-Regular-Sendiri', $service->buildKodeProduk('KB', 'Regular', 'Sendiri'));
        $this->assertSame('AT-MANTAP-Platinum-Sendiri', $service->buildKodeProduk('MANTAP', 'Platinum', 'Sendiri'));
        $this->assertSame('AT-MANTAP-Regular-Sendiri', $service->buildKodeProduk('MANTAP', 'Regular', 'Sendiri'));
        $this->assertSame('AT-BRI-Platinum-Janda', $service->buildKodeProduk('BRI', 'Platinum', 'Janda'));
        $this->assertSame('KS-MANTAP-Platinum-Sendiri', $service->buildKodeProduk('MANTAP', 'Platinum', 'Sendiri', 'KS'));
        $this->assertSame('CKB-KB-Platinum-Sendiri', $service->buildKodeProduk('KB', 'CKB-KB-Platinum-Sendiri', 'Sendiri'));

        $this->assertSame('CKB', $service->resolveKodePendana('KB'));
        $this->assertSame('AT', $service->resolveKodePendana('MANTAP'));
        $this->assertSame('AT', $service->resolveKodePendana('BRI'));
        $this->assertSame('', $service->resolveKodePendana('BANK BUKOPIN'));

        $this->assertSame(
            ['pendana' => 'AT', 'bank_tujuan' => 'MANTAP', 'produk' => 'PLATINUM', 'jenis_pensiun' => 'SENDIRI'],
            $service->parseKodeProduk('AT-MANTAP-PLATINUM-SENDIRI')
        );
    }

    public function test_calculate_uses_pendana_prefixed_product_struct_before_legacy_key(): void
    {
        $structData = [
            'kantor_bayar' => 'MANTAP',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'rate_percent' => 0.16,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 1,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ];

        ProductStruct::query()->create($structData + [
            'produk' => 'MANTAP-Platinum-Janda',
            'tenor_max' => 48,
        ]);
        ProductStruct::query()->create($structData + [
            'produk' => 'AT-MANTAP-Platinum-Janda',
            'tenor_max' => 96,
        ]);

        $service = new KbSimulationExcelService();
        $result = $service->calculate([
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Janda',
            'bank_tujuan' => 'MANTAP',
            'tanggal_simulasi' => '2026-09-08',
            'tanggal_lahir' => '1990-01-01',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 120,
            'plafond' => 100000000,
        ]);

        // Struct berawalan AT menang atas kunci legacy MANTAP-... (tenor_max 96, bukan 48).
        $this->assertSame(96, (int) $result['tenor_max']);
        $this->assertSame(96, (int) $result['tenor']);
        $this->assertSame('AT-MANTAP-Platinum-Janda', $result['produk']);
        $this->assertSame('AT', $result['pendana']);
    }

    public function test_calculate_accepts_full_pendana_product_code(): void
    {
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 60,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 1,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();
        $result = $service->calculate([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-09-08',
            'tanggal_lahir' => '1970-01-01',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 0,
            'tenor' => 120,
            'plafond' => 100000000,
        ]);

        $this->assertSame('CKB-KB-Platinum-Sendiri', $result['produk']);
        $this->assertSame('CKB', $result['pendana']);
        $this->assertSame(60, (int) $result['tenor_max']);
        $this->assertSame(60, (int) $result['tenor']);
    }

    public function test_sendiri_plafond_max_limits_total_angsuran_to_dbr(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 1000000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'data_maintenance' => 0,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $baseInput = [
            'produk' => 'Platinum',
            'bank_tujuan' => 'KB',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1956-06-02',
            'gaji_pensiun' => 5000000,
            'angsuran_lainnya' => 1500000,
            'tenor' => 60,
            'plafond' => 0,
        ];

        $sendiri = $service->calculate(array_merge($baseInput, ['jenis_pensiun' => 'Sendiri']));
        $janda = $service->calculate(array_merge($baseInput, ['jenis_pensiun' => 'Janda']));

        $sisaGaji = 3500000.0;
        $adminAngsuran = 0.10;
        $monthlyRate = 0.14 / 12;
        $basisSendiri = (($sisaGaji * 0.90) / (1 + $adminAngsuran)) - 10000.0;
        $expectedSendiri = $basisSendiri * ((1 - (1 + $monthlyRate) ** -60) / $monthlyRate);

        $this->assertEqualsWithDelta($expectedSendiri, (float) $sendiri['plafond_max'], 1.0);
        // Non-Sendiri tidak memakai DBR (hanya sisa gaji akhir minimal 110.000),
        // sehingga batasnya lebih longgar daripada Sendiri.
        $this->assertLessThan((float) $janda['plafond_max'], (float) $sendiri['plafond_max']);

        // Di titik plafond max, total angsuran (pokok + adm) harus menutup DBR,
        // sehingga sisa gaji akhir = sisa_gaji * (1 - DBR) (= 10% dari gaji pensiun).
        $atMax = $service->calculate(array_merge($baseInput, [
            'jenis_pensiun' => 'Sendiri',
            'plafond' => (float) $sendiri['plafond_max'],
        ]));
        $this->assertEqualsWithDelta(350000.0, (float) $atMax['sisa_gaji_akhir'], 1000.0);
    }

    public function test_non_sendiri_plafond_max_caps_sisa_gaji_akhir_at_110000(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 1000000000,
            'tenor_max' => 120,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'data_maintenance' => 0,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        $baseInput = [
            'produk' => 'Platinum',
            'bank_tujuan' => 'KB',
            'jenis_pensiun' => 'Janda',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1970-06-02',
            'gaji_pensiun' => 1000000,
            'angsuran_lainnya' => 0,
            'tenor' => 60,
            'plafond' => 0,
        ];

        // Non-Sendiri: tanpa DBR, batas total angsuran = sisa gaji - 110.000 = 890.000,
        // sehingga sisa gaji akhir = 110.000.
        $result = $service->calculate($baseInput);

        $sisaGaji = 1000000.0;
        $adminAngsuran = 0.10;
        $monthlyRate = 0.14 / 12;
        $basis = (($sisaGaji - 110000.0) / (1 + $adminAngsuran)) - 10000.0;
        $expected = $basis * ((1 - (1 + $monthlyRate) ** -60) / $monthlyRate);

        $this->assertEqualsWithDelta($expected, (float) $result['plafond_max'], 1.0);

        $atMax = $service->calculate(array_merge($baseInput, [
            'plafond' => (float) $result['plafond_max'],
        ]));
        $this->assertEqualsWithDelta(110000.0, (float) $atMax['sisa_gaji_akhir'], 1000.0);
    }

    public function test_plafond_max_is_capped_by_product_struct_plafond_max(): void
    {
        ProductStruct::query()->create([
            'produk' => 'Platinum-Janda',
            'kantor_bayar' => 'KB',
            'plafond_min' => 1000000,
            'plafond_max' => 200000000,
            'tenor_max' => 144,
            'rate_percent' => 0.14,
            'provisi_percent' => 0.01,
            'usia_masuk_min' => 55,
            'usia_max' => 80,
            'admin_percent' => 0.05,
            'blokir_angsuran' => 2,
            'taspen' => 850000,
            'tata_laksana' => 1750000,
            'tata_laksana_plus_percent' => 0.01,
            'admin_angsuran_percent' => 0.10,
            'dbr_percent' => 0.90,
            'asabri' => 350000,
            'data_maintenance' => 0,
            'usia_masuk_max' => 80,
            'sort_order' => 1,
        ]);

        $service = new KbSimulationExcelService();

        // Sisa gaji cukup besar sehingga plafond max berbasis DBR melebihi plafond_max product struct.
        $result = $service->calculate([
            'produk' => 'Platinum',
            'bank_tujuan' => 'KB',
            'jenis_pensiun' => 'Janda',
            'tanggal_simulasi' => '2026-08-27',
            'tanggal_lahir' => '1970-06-02',
            'gaji_pensiun' => 20000000,
            'angsuran_lainnya' => 0,
            'tenor' => 60,
            'plafond' => 0,
        ]);

        $this->assertEqualsWithDelta(200000000.0, (float) $result['plafond_max'], 1.0);
    }
}
