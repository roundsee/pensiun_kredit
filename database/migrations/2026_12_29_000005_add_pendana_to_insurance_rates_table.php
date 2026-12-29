<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('insurance_rates')) {
            return;
        }

        if (! Schema::hasColumn('insurance_rates', 'pendana')) {
            Schema::table('insurance_rates', function (Blueprint $table) {
                $table->string('pendana', 20)->nullable()->after('bank_tujuan');
            });
        }

        $this->backfillPendana();
    }

    public function down(): void
    {
        if (! Schema::hasTable('insurance_rates')) {
            return;
        }

        Schema::table('insurance_rates', function (Blueprint $table) {
            if (Schema::hasColumn('insurance_rates', 'pendana')) {
                $table->dropColumn('pendana');
            }
        });
    }

    /**
     * Isi pendana dari bank_tujuan untuk row lama:
     * KB -> CKB, MANTAP/BRI -> AT. Row generik (tanpa bank) dibiarkan null
     * agar tetap berlaku untuk semua pendana sebagai fallback.
     */
    private function backfillPendana(): void
    {
        if (! Schema::hasColumn('insurance_rates', 'bank_tujuan')) {
            return;
        }

        $rows = DB::table('insurance_rates')
            ->select(['id', 'bank_tujuan'])
            ->where(function ($query) {
                $query->whereNull('pendana')->orWhere('pendana', '');
            })
            ->get();

        foreach ($rows as $row) {
            $bank = strtoupper(trim((string) ($row->bank_tujuan ?? '')));
            while (preg_match('/^(BANK|PT)\s+/', $bank, $matches) === 1) {
                $bank = trim(substr($bank, strlen($matches[0])));
            }

            $pendana = match ($bank) {
                'KB' => 'CKB',
                'MANTAP', 'BRI' => 'AT',
                default => '',
            };
            if ($pendana === '') {
                continue;
            }

            DB::table('insurance_rates')
                ->where('id', $row->id)
                ->update(['pendana' => $pendana]);
        }
    }
};
