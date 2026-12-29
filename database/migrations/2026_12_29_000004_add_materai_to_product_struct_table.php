<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        Schema::table('product_struct', function (Blueprint $table) {
            if (! Schema::hasColumn('product_struct', 'materai')) {
                // Sebelumnya materai selalu hardcode 80000 di kalkulasi;
                // default kolom mempertahankan nilai itu untuk row lama.
                $table->decimal('materai', 18, 2)->nullable()->default(80000)->after('asabri');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        Schema::table('product_struct', function (Blueprint $table) {
            if (Schema::hasColumn('product_struct', 'materai')) {
                $table->dropColumn('materai');
            }
        });
    }
};
