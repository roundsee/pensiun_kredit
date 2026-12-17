<?php

namespace App\Services;

use App\Models\ProductStruct;
use App\Models\ProductStructLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class ProductStructLogService
{
    /**
     * Simpan snapshot nilai product_struct SEBELUM perubahan dilakukan.
     */
    public function snapshot(ProductStruct $struct): void
    {
        if (! Schema::hasTable('product_struct_logs')) {
            return;
        }

        ProductStructLog::query()->create([
            'product_struct_id' => $struct->getKey(),
            'produk' => (string) $struct->getOriginal('produk'),
            'payload' => $struct->getOriginal(),
            'changed_by' => auth()->check() ? auth()->id() : null,
        ]);
    }

    /**
     * Cari versi product_struct yang berlaku pada suatu waktu.
     *
     * Log menyimpan nilai sebelum update, sehingga versi yang dipakai pada
     * waktu T adalah snapshot pada log pertama yang dicatat setelah T.
     * Bila tidak ada log setelah T, pakai nilai product_struct saat ini.
     *
     * @param  array<int, string>  $keys
     * @return array{data: array<string, mixed>|null, from_log: bool}
     */
    public function resolveAt(array $keys, mixed $at): array
    {
        $result = ['data' => null, 'from_log' => false];

        if (! Schema::hasTable('product_struct_logs')) {
            return $result;
        }

        $threshold = null;
        if ($at !== null && $at !== '') {
            $threshold = rescue(fn () => Carbon::parse($at), null, false);
            if ($threshold === null) {
                return $result;
            }
        }

        foreach ($keys as $key) {
            $key = trim((string) $key);
            if ($key === '') {
                continue;
            }

            $result['from_log'] = false;
            $data = null;

            if ($threshold !== null) {
                $log = ProductStructLog::query()
                    ->where('produk', $key)
                    ->where('created_at', '>', $threshold->toDateTimeString())
                    ->orderBy('created_at')
                    ->first();

                if ($log !== null && is_array($log->payload) && $log->payload !== []) {
                    $data = $log->payload;
                    $result['from_log'] = true;
                }
            }

            if ($data === null) {
                $struct = ProductStruct::query()->where('produk', $key)->first();
                if ($struct !== null) {
                    $data = $struct->getAttributes();
                }
            }

            if ($data !== null) {
                $result['data'] = $data;

                return $result;
            }
        }

        return $result;
    }
}
