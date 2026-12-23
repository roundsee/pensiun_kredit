<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pendana extends Model
{
    protected $table = 'pendana';

    protected $fillable = [
        'nama_pendana',
        'alias_pendana',
    ];
}
