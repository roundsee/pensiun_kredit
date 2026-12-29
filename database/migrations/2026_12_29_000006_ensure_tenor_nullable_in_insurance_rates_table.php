<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penegasan ulang: insurance_rates.tenor harus nullable karena tarif
     * berbasis usia (mis. pendana KS) tidak memiliki tenor. Migrasi
     * 2026_09_25 sebelumnya sudah mengubahnya, tetapi database yang
     * di-restore dari dump lama bisa kembali NOT NULL sehingga insert
     * tarif usia gagal (SQLSTATE 23000).
     */
    public function up(): void
    {
        if (! Schema::hasTable('insurance_rates') || ! Schema::hasColumn('insurance_rates', 'tenor')) {
            return;
        }

        Schema::table('insurance_rates', function (Blueprint $table): void {
            $table->integer('tenor')->nullable()->change();
        });

        // Nilai 0 dipakai sebagian alur lama sebagai penanda tanpa tenor.
        DB::table('insurance_rates')
            ->where('tenor', 0)
            ->update(['tenor' => null]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('insurance_rates') || ! Schema::hasColumn('insurance_rates', 'tenor')) {
            return;
        }

        if (DB::table('insurance_rates')->whereNull('tenor')->exists()) {
            throw new RuntimeException('Cannot restore insurance_rates.tenor while age-only rates exist.');
        }

        Schema::table('insurance_rates', function (Blueprint $table): void {
            $table->integer('tenor')->nullable(false)->change();
        });
    }
};
