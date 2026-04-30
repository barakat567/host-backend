<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('unit_number');
            $table->string('floor')->nullable();
            $table->string('building')->nullable();
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->string('guest_name')->nullable();
            $table->string('guest_mobile', 20)->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('checkout_at')->nullable();
            $table->string('whatsapp_link')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
