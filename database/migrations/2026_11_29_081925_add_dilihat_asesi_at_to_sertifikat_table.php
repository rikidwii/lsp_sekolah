<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sertifikat', function (Blueprint $table) {
            // Diisi saat asesi pertama kali membuka / mengunduh sertifikatnya.
            // Dipakai dashboard untuk menentukan kapan progres skema ini boleh digantikan skema berikutnya.
            $table->timestamp('dilihat_asesi_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $table) {
            $table->dropColumn('dilihat_asesi_at');
        });
    }
};