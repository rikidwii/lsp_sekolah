<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skema_asesor', function (Blueprint $table) {
            $table->foreignId('skema_id')->constrained('skema_sertifikasi')->cascadeOnDelete();
            $table->foreignId('asesor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['skema_id', 'asesor_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skema_asesor');
    }
};