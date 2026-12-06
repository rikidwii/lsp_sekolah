<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            // Jenis skema dari admin: Klaster / Okupasi / KKNI (dipakai badge & warna di portal asesi)
            $table->enum('tipe', ['Klaster', 'Okupasi', 'KKNI'])->default('Klaster')->after('nama_skema');
            // Dokumen silabus opsional dari admin (tombol "Detail Silabus")
            $table->string('file_silabus')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->dropColumn(['tipe', 'file_silabus']);
        });
    }
};