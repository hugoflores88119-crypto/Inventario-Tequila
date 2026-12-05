<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('device_id')->nullable();
            $table->timestamp('closed_at');
            $table->timestamps();

            $table->index('closed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
    }
};
