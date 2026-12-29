<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BPRKS adalah nama lama pendana yang kini memakai alias KS di
     * dropdown pendana (konsisten dengan alias lain seperti AT/CKB).
     * Normalisasi nilai tersimpan product_struct.pendana: BPRKS -> KS.
     * Kode produk (kolom produk) tidak diubah.
     */
    public function up(): void
    {
        if (! Schema::hasTable('product_struct') || ! Schema::hasColumn('product_struct', 'pendana')) {
            return;
        }

        DB::table('product_struct')
            ->whereRaw("UPPER(TRIM(pendana)) = 'BPRKS'")
            ->update(['pendana' => 'KS']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_struct') || ! Schema::hasColumn('product_struct', 'pendana')) {
            return;
        }

        // Hanya row berkode produk BPRKS-... yang dikembalikan;
        // row yang memang selalu KS tidak disentuh.
        DB::table('product_struct')
            ->where('pendana', 'KS')
            ->where('produk', 'like', 'BPRKS-%')
            ->update(['pendana' => 'BPRKS']);
    }
};
