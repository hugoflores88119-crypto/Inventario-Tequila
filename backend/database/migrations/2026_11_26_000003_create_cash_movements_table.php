<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid')->unique();
            $table->uuid('device_id')->nullable();
            $table->string('type', 10);
            $table->unsignedInteger('amount');
            $table->string('nota', 255)->default('');
            $table->string('time', 5)->default('');
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_movements');
    }
};
