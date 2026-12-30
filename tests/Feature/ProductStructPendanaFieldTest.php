<?php

namespace Tests\Feature;

use App\Models\DataSimulasi;
use App\Models\Pendana;
use App\Models\ProductStruct;
use App\Models\Role;
use App\Models\User;
use App\Services\SimulasiDetailRumusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductStructPendanaFieldTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdminUser(): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => User::ROLE_ADMIN],
            ['name' => 'Admin'],
        );

        return User::factory()->create(['role_id' => $role->id]);
    }

    public function test_pendana_is_saved_from_rac_create_form_and_normalized_to_uppercase(): void
    {
        $response = $this->actingAs($this->makeAdminUser())->post(route('pam.store'), [
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'at',
            'plafond_min' => 1000000,
        ]);

        $response->assertRedirect(route('pam.index'));
        $this->assertDatabaseHas('product_struct', [
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'pendana' => 'AT',
        ]);
    }

    public function test_pendana_is_updated_from_rac_edit_form(): void
    {
        $struct = ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'AT',
        ]);

        $response = $this->actingAs($this->makeAdminUser())->put(route('pam.update', $struct), [
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'CKB',
        ]);

        $response->assertRedirect(route('pam.index'));
        $this->assertSame('CKB', $struct->fresh()->pendana);
    }

    public function test_pendana_shows_in_rac_list_and_form_options(): void
    {
        $struct = ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'ZZT',
        ]);

        $admin = $this->makeAdminUser();

        $this->actingAs($admin)
            ->get(route('pam.index'))
            ->assertOk()
            ->assertSee('<td>ZZT</td>', false);

        // Master pendana kosong di test: opsi dropdown memakai alias bawaan.
        $this->actingAs($admin)
            ->get(route('pam.create'))
            ->assertOk()
            ->assertSee('<option value="AT"', false)
            ->assertSee('<option value="CKB"', false);

        // Nilai pendana existing yang tidak ada di master tetap muncul di form edit.
        $this->actingAs($admin)
            ->get(route('pam.edit', $struct))
            ->assertOk()
            ->assertSee('<option value="ZZT"', false);
    }

    public function test_pendana_appears_in_product_struct_detail_rumus(): void
    {
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
            'plafond_min' => 1000000,
            'plafond_max' => 300000000,
            'tenor_max' => 120,
            'rate_percent' => 0.16,
            'sort_order' => 1,
        ]);

        $simulasi = DataSimulasi::query()->create([
            'status' => 'trial',
            'nama_debitur' => 'Pendana Test',
            'produk' => 'Platinum',
            'jenis_pensiun' => 'Sendiri',
            'bank_tujuan' => 'KB',
            'detail_rumus' => [],
        ]);

        $rows = app(SimulasiDetailRumusService::class)->buildProductStructDetail($simulasi->getAttributes());

        $pendanaRow = collect($rows)->firstWhere('label', 'Pendana');
        $this->assertNotNull($pendanaRow);
        $this->assertSame('CKB', $pendanaRow['value']);
    }

    public function test_rac_index_defaults_to_sorting_by_produk_then_kantor_bayar(): void
    {
        // sort_order sengaja berlawanan dengan urutan abjad produk.
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
            'sort_order' => 1,
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'AT',
            'sort_order' => 2,
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Sendiri',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
            'sort_order' => 3,
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index'))
            ->assertOk()
            ->assertSeeInOrder([
                'AT-BRI-Platinum-Sendiri',
                'AT-MANTAP-Platinum-Sendiri',
                'CKB-KB-Platinum-Sendiri',
            ])
            // Header Produk aktif (asc) sehingga klik berikutnya membalik ke desc.
            ->assertSee('sort=produk&amp;direction=desc', false)
            ->assertSee('Produk ▲', false);
    }

    public function test_rac_index_sorts_by_clicked_header_column_and_toggles_direction(): void
    {
        ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Janda',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'AT',
            'rate_percent' => 0.20,
            'sort_order' => 1,
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Janda',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
            'rate_percent' => 0.10,
            'sort_order' => 2,
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index', ['sort' => 'rate_percent', 'direction' => 'asc']))
            ->assertOk()
            ->assertSeeInOrder(['AT-BRI-Platinum-Janda', 'AT-MANTAP-Platinum-Janda'])
            ->assertSee('Rate % ▲', false);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index', ['sort' => 'rate_percent', 'direction' => 'desc']))
            ->assertOk()
            ->assertSeeInOrder(['AT-MANTAP-Platinum-Janda', 'AT-BRI-Platinum-Janda'])
            ->assertSee('Rate % ▼', false);
    }

    public function test_rac_index_ignores_unknown_sort_column_and_direction(): void
    {
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
            'sort_order' => 1,
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Sendiri',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
            'sort_order' => 2,
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index', ['sort' => 'tidak_ada', 'direction' => 'sideways']))
            ->assertOk()
            ->assertSeeInOrder(['AT-BRI-Platinum-Sendiri', 'CKB-KB-Platinum-Sendiri']);
    }

    public function test_rac_index_can_be_filtered_by_bank_tujuan_pendana_and_jenis_pensiun(): void
    {
        ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'AT',
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Janda',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
        ]);
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
        ]);
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Regular-Duda',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
        ]);

        $admin = $this->makeAdminUser();

        // Opsi dropdown filter berasal dari nilai aktual di tabel.
        $this->actingAs($admin)
            ->get(route('pam.index'))
            ->assertOk()
            ->assertSee('<option value="KB"', false)
            ->assertSee('<option value="CKB"', false)
            ->assertSee('<option value="Janda"', false);

        // Filter bank tujuan.
        $this->actingAs($admin)
            ->get(route('pam.index', ['bank_tujuan' => 'KB']))
            ->assertOk()
            ->assertSeeInOrder(['CKB-KB-Platinum-Sendiri', 'CKB-KB-Regular-Duda'])
            ->assertDontSee('AT-MANTAP-Platinum-Sendiri')
            ->assertDontSee('AT-BRI-Platinum-Janda')
            ->assertSee('<option value="KB" selected', false)
            // Tautan sorting mempertahankan filter aktif.
            ->assertSee('bank_tujuan=KB', false);

        // Filter pendana.
        $this->actingAs($admin)
            ->get(route('pam.index', ['pendana' => 'AT']))
            ->assertOk()
            ->assertSeeInOrder(['AT-BRI-Platinum-Janda', 'AT-MANTAP-Platinum-Sendiri'])
            ->assertDontSee('CKB-KB-Platinum-Sendiri')
            ->assertDontSee('CKB-KB-Regular-Duda');

        // Filter jenis pensiun (segmen terakhir kode produk).
        $this->actingAs($admin)
            ->get(route('pam.index', ['jenis_pensiun' => 'Sendiri']))
            ->assertOk()
            ->assertSeeInOrder(['AT-MANTAP-Platinum-Sendiri', 'CKB-KB-Platinum-Sendiri'])
            ->assertDontSee('AT-BRI-Platinum-Janda')
            ->assertDontSee('CKB-KB-Regular-Duda');

        // Kombinasi ketiga filter.
        $this->actingAs($admin)
            ->get(route('pam.index', [
                'bank_tujuan' => 'KB',
                'pendana' => 'CKB',
                'jenis_pensiun' => 'Duda',
            ]))
            ->assertOk()
            ->assertSee('CKB-KB-Regular-Duda')
            ->assertDontSee('AT-MANTAP-Platinum-Sendiri')
            ->assertDontSee('AT-BRI-Platinum-Janda')
            ->assertDontSee('CKB-KB-Platinum-Sendiri');
    }

    public function test_rac_index_ignores_unknown_filter_values(): void
    {
        ProductStruct::query()->create([
            'produk' => 'CKB-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'CKB',
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Sendiri',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index', [
                'bank_tujuan' => 'TIDAKADA',
                'pendana' => 'ZZZ',
                'jenis_pensiun' => 'Ngaco',
            ]))
            ->assertOk()
            ->assertSeeInOrder(['AT-BRI-Platinum-Sendiri', 'CKB-KB-Platinum-Sendiri']);
    }

    public function test_rac_pendana_filter_uses_ks_alias_for_legacy_bprks_rows(): void
    {
        $legacy = ProductStruct::query()->create([
            'produk' => 'BPRKS-KB-Platinum-Sendiri',
            'kantor_bayar' => 'KB',
            'pendana' => 'BPRKS',
        ]);
        ProductStruct::query()->create([
            'produk' => 'KS-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'KS',
        ]);
        ProductStruct::query()->create([
            'produk' => 'AT-BRI-Platinum-Sendiri',
            'kantor_bayar' => 'BRI',
            'pendana' => 'AT',
        ]);

        // Akses model menormalisasi alias lama BPRKS -> KS (DB masih BPRKS).
        $this->assertSame('KS', $legacy->fresh()->pendana);
        $this->assertSame('BPRKS', DB::table('product_struct')->where('id', $legacy->id)->value('pendana'));

        $admin = $this->makeAdminUser();

        $this->actingAs($admin)
            ->get(route('pam.index'))
            ->assertOk()
            ->assertSee('<option value="KS"', false)
            ->assertDontSee('<option value="BPRKS"', false)
            ->assertDontSee('<td>BPRKS</td>', false);

        // Filter KS menemukan row lama BPRKS sekaligus row KS.
        $this->actingAs($admin)
            ->get(route('pam.index', ['pendana' => 'KS']))
            ->assertOk()
            ->assertSeeInOrder(['BPRKS-KB-Platinum-Sendiri', 'KS-MANTAP-Platinum-Sendiri'])
            ->assertDontSee('AT-BRI-Platinum-Sendiri');
    }

    public function test_materai_is_saved_from_rac_create_and_edit_forms(): void
    {
        $admin = $this->makeAdminUser();

        $this->actingAs($admin)
            ->post(route('pam.store'), [
                'produk' => 'AT-MANTAP-Platinum-Sendiri',
                'kantor_bayar' => 'MANTAP',
                'pendana' => 'AT',
                'materai' => 120000,
            ])
            ->assertRedirect(route('pam.index'));

        $this->assertDatabaseHas('product_struct', [
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'materai' => 120000,
        ]);

        $struct = ProductStruct::query()->where('produk', 'AT-MANTAP-Platinum-Sendiri')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('pam.edit', $struct))
            ->assertOk()
            ->assertSee('name="materai"', false);

        $this->actingAs($admin)
            ->put(route('pam.update', $struct), [
                'produk' => 'AT-MANTAP-Platinum-Sendiri',
                'kantor_bayar' => 'MANTAP',
                'pendana' => 'AT',
                'materai' => 90000,
            ])
            ->assertRedirect(route('pam.index'));

        $this->assertEqualsWithDelta(90000.0, (float) $struct->fresh()->materai, 0.01);
    }

    public function test_rac_pendana_filter_includes_master_aliases_even_without_struct_rows(): void
    {
        // Master pendana (terisi oleh migrasinya) berisi FB (FundBank), dan
        // ditambah alias baru di sini. Keduanya belum dipakai product_struct
        // mana pun, tetapi tetap harus muncul di filter.
        Pendana::query()->create([
            'nama_pendana' => 'Pendana Baru',
            'alias_pendana' => 'NEWX',
        ]);

        ProductStruct::query()->create([
            'produk' => 'AT-MANTAP-Platinum-Sendiri',
            'kantor_bayar' => 'MANTAP',
            'pendana' => 'AT',
        ]);

        $this->actingAs($this->makeAdminUser())
            ->get(route('pam.index'))
            ->assertOk()
            ->assertSee('<option value="FB"', false)
            ->assertSee('<option value="NEWX"', false)
            // Nilai aktual di product_struct yang tidak ada di master ikut digabung.
            ->assertSee('<option value="AT"', false);
    }
}
