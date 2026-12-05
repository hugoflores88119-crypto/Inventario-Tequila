<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('line', 20);
            $table->string('item_key', 50);
            $table->string('label', 100);
            $table->integer('value')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->unique(['line', 'item_key']);
            $table->index('line');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
