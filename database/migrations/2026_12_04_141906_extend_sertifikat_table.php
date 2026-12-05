<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Draf sertifikat boleh belum punya nomor dan tanggal terbit.
        DB::statement("ALTER TABLE sertifikat MODIFY status ENUM('draf','aktif','kadaluarsa','dicabut') NOT NULL DEFAULT 'aktif'");
        DB::statement('ALTER TABLE sertifikat MODIFY nomor_sertifikat VARCHAR(255) NULL');
        DB::statement('ALTER TABLE sertifikat MODIFY tanggal_terbit DATE NULL');

        Schema::table('sertifikat', function (Blueprint $table) {
            $table->string('file_nama')->nullable()->after('file_path');
            $table->unsignedInteger('file_ukuran_kb')->nullable()->after('file_nama');
            $table->char('file_checksum', 64)->nullable()->after('file_ukuran_kb');
        });
    }

    public function down(): void
    {
        Schema::table('sertifikat', function (Blueprint $table) {
            $table->dropColumn(['file_nama', 'file_ukuran_kb', 'file_checksum']);
        });

        // Draf tidak dikenal di skema lama, jadi dihapus agar kolom bisa dikembalikan menjadi wajib.
        DB::table('sertifikat')->where('status', 'draf')->delete();
        DB::table('sertifikat')->whereNull('nomor_sertifikat')->orWhereNull('tanggal_terbit')->delete();

        DB::statement("ALTER TABLE sertifikat MODIFY status ENUM('aktif','kadaluarsa','dicabut') NOT NULL DEFAULT 'aktif'");
        DB::statement('ALTER TABLE sertifikat MODIFY nomor_sertifikat VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE sertifikat MODIFY tanggal_terbit DATE NOT NULL');
    }
};