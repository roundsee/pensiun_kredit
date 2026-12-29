<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode produk kini ditentukan juga oleh pendana:
     * [pendana]-[bank tujuan]-[produk]-[jenis pensiun].
     *
     * Row product_struct lama diberi awalan pendana yang sedang berjalan:
     * KB -> CKB, MANTAP/BRI -> AT (Arthatama). Row tanpa segmen bank
     * (mis. "Platinum-Sendiri") dibiarkan sebagai fallback.
     */
    public function up(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        $this->renamePrefixes([
            'KB-' => 'CKB-KB-',
            'MANTAP-' => 'AT-MANTAP-',
            'BRI-' => 'AT-BRI-',
        ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        $this->renamePrefixes([
            'CKB-KB-' => 'KB-',
            'AT-MANTAP-' => 'MANTAP-',
            'AT-BRI-' => 'BRI-',
        ]);
    }

    /**
     * @param  array<string, string>  $prefixes  awalan lama => awalan baru
     */
    private function renamePrefixes(array $prefixes): void
    {
        $rows = DB::table('product_struct')->select(['id', 'produk'])->get();

        foreach ($rows as $row) {
            $produk = trim((string) $row->produk);
            if ($produk === '') {
                continue;
            }

            foreach ($prefixes as $oldPrefix => $newPrefix) {
                if (stripos($produk, $oldPrefix) !== 0) {
                    continue;
                }

                $newProduk = $newPrefix.substr($produk, strlen($oldPrefix));

                $targetExists = DB::table('product_struct')
                    ->where('produk', $newProduk)
                    ->exists();
                if (! $targetExists) {
                    DB::table('product_struct')
                        ->where('id', $row->id)
                        ->update(['produk' => $newProduk]);
                }

                break;
            }
        }
    }
};
