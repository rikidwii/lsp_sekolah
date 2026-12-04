<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE asesor_profiles MODIFY status_verifikasi ENUM('menunggu','disetujui','ditolak','perlu_revisi') NOT NULL DEFAULT 'menunggu'");

        Schema::table('asesor_profiles', function (Blueprint $table) {
            $table->foreignId('diverifikasi_oleh')->nullable()->after('catatan_verifikasi')->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable()->after('diverifikasi_oleh');
        });
    }

    public function down(): void
    {
        Schema::table('asesor_profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn('diverifikasi_pada');
        });

        DB::table('asesor_profiles')->where('status_verifikasi', 'perlu_revisi')->update(['status_verifikasi' => 'menunggu']);
        DB::statement("ALTER TABLE asesor_profiles MODIFY status_verifikasi ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu'");
    }
};