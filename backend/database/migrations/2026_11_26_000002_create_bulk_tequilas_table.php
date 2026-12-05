<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_tequilas', function (Blueprint $table) {
            $table->id();
            $table->string('item_key', 50)->unique();
            $table->string('label', 100);
            $table->unsignedInteger('liters')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_tequilas');
    }
};
