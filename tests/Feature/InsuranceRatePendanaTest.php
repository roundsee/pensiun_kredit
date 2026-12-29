<?php

namespace Tests\Feature;

use App\Models\InsuranceRate;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\InsuranceRatesSeeder_ks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class InsuranceRatePendanaTest extends TestCase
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

    public function test_pendana_is_saved_from_insurance_create_form_and_normalized(): void
    {
        $response = $this->actingAs($this->makeAdminUser())->post(route('insurance_rates.store'), [
            'rate_type' => 'usia',
            'product' => 'Platinum',
            'bank_tujuan' => '',
            'pendana' => 'ks',
            'usia' => '70-74',
            'premium_per_million' => 200,
        ]);

        $response->assertRedirect(route('insurance_rates.index'));
        $this->assertDatabaseHas('insurance_rates', [
            'product' => 'Platinum',
            'pendana' => 'KS',
            'usia' => '70-74',
            'premium_per_million' => 200,
        ]);
    }

    public function test_pendana_shows_on_insurance_index_and_edit_form(): void
    {
        $rate = InsuranceRate::query()->create([
            'product' => 'Regular',
            'bank_tujuan' => null,
            'pendana' => 'KS',
            'tenor' => null,
            'usia' => '75-79',
            'premium_per_million' => 250,
        ]);

        $admin = $this->makeAdminUser();

        $this->actingAs($admin)
            ->get(route('insurance_rates.index'))
            ->assertOk()
            ->assertSee('<td>KS</td>', false);

        $this->actingAs($admin)
            ->get(route('insurance_rates.edit', $rate))
            ->assertOk()
            ->assertSee('name="pendana"', false)
            ->assertSee('<option value="KS" selected', false);
    }

    public function test_ks_insurance_seeder_seeds_age_bands_idempotently(): void
    {
        Artisan::call('db:seed', ['--class' => InsuranceRatesSeeder_ks::class]);
        Artisan::call('db:seed', ['--class' => InsuranceRatesSeeder_ks::class]);

        $this->assertSame(8, InsuranceRate::query()->where('pendana', 'KS')->count());

        $band = InsuranceRate::query()
            ->where('product', 'Platinum')
            ->where('pendana', 'KS')
            ->where('usia', '70-74')
            ->firstOrFail();
        $this->assertEqualsWithDelta(200.0, (float) $band->premium_per_million, 0.01);
    }
}
