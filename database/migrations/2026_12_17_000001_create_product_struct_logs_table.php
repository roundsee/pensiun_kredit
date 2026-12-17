<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_struct_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_struct_id')->nullable();
            $table->string('produk', 100)->index();
            $table->text('payload');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamps();

            $table->index(['produk', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_struct_logs');
    }
};
