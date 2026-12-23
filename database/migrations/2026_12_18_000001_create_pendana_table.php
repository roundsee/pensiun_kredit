<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pendana')) {
            Schema::create('pendana', function (Blueprint $table) {
                $table->id();
                $table->string('nama_pendana', 100);
                $table->string('alias_pendana', 20)->unique();
                $table->timestamps();
            });
        }

        $rows = [
            ['nama_pendana' => 'Artatama', 'alias_pendana' => 'AT'],
            ['nama_pendana' => 'BPR KS', 'alias_pendana' => 'KS'],
            ['nama_pendana' => 'BPR FUNDBANK', 'alias_pendana' => 'FB'],
            ['nama_pendana' => 'KB Bank', 'alias_pendana' => 'CKB'],
            ['nama_pendana' => 'Mantap', 'alias_pendana' => 'CMT'],
        ];

        foreach ($rows as $row) {
            $exists = DB::table('pendana')->where('alias_pendana', $row['alias_pendana'])->exists();
            if (!$exists) {
                DB::table('pendana')->insert($row + [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pendana');
    }
};
