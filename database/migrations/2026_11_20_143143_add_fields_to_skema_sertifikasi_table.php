<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            if (!Schema::hasColumn('skema_sertifikasi', 'jenis_skema')) {
                $table->enum('jenis_skema', ['klaster', 'okupasi', 'kkni'])->default('klaster')->after('kategori');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'peluang_karir')) {
                $table->json('peluang_karir')->nullable()->after('deskripsi');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'subsidi_siswa')) {
                $table->boolean('subsidi_siswa')->default(false)->after('biaya');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'file_silabus')) {
                $table->string('file_silabus')->nullable()->after('batas_daftar');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'persyaratan_dokumen')) {
                $table->json('persyaratan_dokumen')->nullable()->after('file_silabus');
            }
        });
    }

    public function down(): void
    {
        $kolom = array_filter(
            ['jenis_skema', 'peluang_karir', 'subsidi_siswa', 'file_silabus', 'persyaratan_dokumen'],
            fn ($k) => Schema::hasColumn('skema_sertifikasi', $k)
        );

        if ($kolom) {
            Schema::table('skema_sertifikasi', function (Blueprint $table) use ($kolom) {
                $table->dropColumn(array_values($kolom));
            });
        }
    }
};