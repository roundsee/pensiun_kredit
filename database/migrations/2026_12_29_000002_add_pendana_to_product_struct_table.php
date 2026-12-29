<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        if (! Schema::hasColumn('product_struct', 'pendana')) {
            Schema::table('product_struct', function (Blueprint $table) {
                $table->string('pendana', 20)->nullable()->after('kantor_bayar');
            });
        }

        $this->backfillPendana();
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_struct')) {
            return;
        }

        Schema::table('product_struct', function (Blueprint $table) {
            if (Schema::hasColumn('product_struct', 'pendana')) {
                $table->dropColumn('pendana');
            }
        });
    }

    /**
     * Isi pendana dari kode produk / kantor bayar untuk row lama:
     * AT-MANTAP-... -> AT, CKB-KB-... -> CKB,
     * MANTAP/BRI -> AT, KB -> CKB. Row tanpa keduanya dibiarkan null.
     */
    private function backfillPendana(): void
    {
        $hasKantorBayar = Schema::hasColumn('product_struct', 'kantor_bayar');

        $query = DB::table('product_struct')->select(['id', 'produk']);
        if ($hasKantorBayar) {
            $query->addSelect('kantor_bayar');
        }

        foreach ($query->get() as $row) {
            $pendana = $this->derivePendana(
                (string) ($row->produk ?? ''),
                $hasKantorBayar ? (string) ($row->kantor_bayar ?? '') : ''
            );
            if ($pendana === '') {
                continue;
            }

            DB::table('product_struct')
                ->where('id', $row->id)
                ->where(function ($query) {
                    $query->whereNull('pendana')->orWhere('pendana', '');
                })
                ->update(['pendana' => $pendana]);
        }
    }

    private function derivePendana(string $produk, string $kantorBayar): string
    {
        $segments = array_values(array_filter(
            array_map('trim', explode('-', trim($produk))),
            fn ($segment) => $segment !== ''
        ));

        if (count($segments) >= 4) {
            return strtoupper($segments[0]);
        }

        $bank = trim($kantorBayar) !== '' ? trim($kantorBayar) : (count($segments) === 3 ? $segments[0] : '');
        $bank = strtoupper($bank);
        while (preg_match('/^(BANK|PT)\s+/', $bank, $matches) === 1) {
            $bank = trim(substr($bank, strlen($matches[0])));
        }

        return match ($bank) {
            'KB' => 'CKB',
            'MANTAP', 'BRI' => 'AT',
            default => '',
        };
    }
};
