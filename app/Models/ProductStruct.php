<?php

namespace App\Models;

use App\Services\ProductStructLogService;
use Illuminate\Database\Eloquent\Model;

class ProductStruct extends Model
{
    protected $table = 'product_struct';

    protected $fillable = [
        'produk',
        'kantor_bayar',
        'pendana',
        'plafond_min',
        'plafond_max',
        'tenor_max',
        'rate_percent',
        'provisi_percent',
        'usia_masuk_min',
        'usia_max',
        'admin_percent',
        'blokir_angsuran',
        'taspen',
        'tata_laksana',
        'tata_laksana_plus_percent',
        'max_ext_fee',
        'admin_angsuran_percent',
        'dbr_percent',
        'asabri',
        'materai',
        'data_maintenance',
        'usia_masuk_max',
        'simpanan_pokok',
        'sort_order',
    ];

    /**
     * BPRKS adalah nama lama pendana yang kini memakai alias KS
     * (konsisten dengan alias lain seperti AT/CKB). Nilai lama di DB
     * tetap terbaca sebagai KS; migrasi membersihkan data tersimpan.
     */
    public function getPendanaAttribute($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $pendana = trim((string) $value);

        return strtoupper($pendana) === 'BPRKS' ? 'KS' : $pendana;
    }

    protected static function booted(): void
    {
        static::updating(function (ProductStruct $struct): void {
            if (! $struct->isDirty()) {
                return;
            }

            app(ProductStructLogService::class)->snapshot($struct);
        });
    }
}
