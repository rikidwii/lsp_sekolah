<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->enum('jenis_skema', ['klaster', 'okupasi', 'kkni'])->default('klaster')->after('kategori');
            $table->json('peluang_karir')->nullable()->after('deskripsi');
            $table->boolean('subsidi_siswa')->default(false)->after('biaya');
            $table->string('file_silabus')->nullable()->after('batas_daftar');
            $table->json('persyaratan_dokumen')->nullable()->after('file_silabus');
        });
    }

    public function down(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->dropColumn(['jenis_skema', 'peluang_karir', 'subsidi_siswa', 'file_silabus', 'persyaratan_dokumen']);
        });
    }
};