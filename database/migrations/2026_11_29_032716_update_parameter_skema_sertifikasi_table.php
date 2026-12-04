<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->date('tanggal_pelaksanaan')->nullable()->after('kuota_gelombang');
            $table->time('waktu_mulai')->nullable()->after('tanggal_pelaksanaan');
            $table->foreignId('diperbarui_oleh')->nullable()->after('dibuat_oleh')->constrained('users')->nullOnDelete();
            $table->timestamp('diperbarui_pada')->nullable();

            $table->dropColumn(['biaya', 'durasi_ujian', 'subsidi_siswa']);
        });
    }

    public function down(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diperbarui_oleh');
            $table->dropColumn(['tanggal_pelaksanaan', 'waktu_mulai', 'diperbarui_pada']);

            $table->decimal('biaya', 12, 2)->nullable();
            $table->string('durasi_ujian')->nullable();
            $table->boolean('subsidi_siswa')->default(false);
        });
    }
};