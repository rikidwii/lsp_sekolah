<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            // Daftar peluang karir (array JSON) yang tampil di halaman detail skema. Boleh kosong.
            $table->json('peluang_karir')->nullable()->after('deskripsi');
        });
    }

    public function down(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->dropColumn('peluang_karir');
        });
    }
};