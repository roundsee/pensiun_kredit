<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductStructLog extends Model
{
    protected $table = 'product_struct_logs';

    protected $fillable = [
        'product_struct_id',
        'produk',
        'payload',
        'changed_by',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function productStruct(): BelongsTo
    {
        return $this->belongsTo(ProductStruct::class);
    }
}
