<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            if (!Schema::hasColumn('skema_sertifikasi', 'tanggal_pelaksanaan')) {
                $table->date('tanggal_pelaksanaan')->nullable()->after('kuota_gelombang');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'waktu_mulai')) {
                $table->time('waktu_mulai')->nullable()->after('tanggal_pelaksanaan');
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'diperbarui_oleh')) {
                $table->foreignId('diperbarui_oleh')->nullable()->after('dibuat_oleh')
                      ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'diperbarui_pada')) {
                $table->timestamp('diperbarui_pada')->nullable();
            }
        });

        $hapus = array_filter(
            ['biaya', 'durasi_ujian', 'subsidi_siswa'],
            fn ($k) => Schema::hasColumn('skema_sertifikasi', $k)
        );

        if ($hapus) {
            Schema::table('skema_sertifikasi', function (Blueprint $table) use ($hapus) {
                $table->dropColumn(array_values($hapus));
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('skema_sertifikasi', 'diperbarui_oleh')) {
            Schema::table('skema_sertifikasi', function (Blueprint $table) {
                $table->dropConstrainedForeignId('diperbarui_oleh');
            });
        }

        $hapus = array_filter(
            ['tanggal_pelaksanaan', 'waktu_mulai', 'diperbarui_pada'],
            fn ($k) => Schema::hasColumn('skema_sertifikasi', $k)
        );

        if ($hapus) {
            Schema::table('skema_sertifikasi', function (Blueprint $table) use ($hapus) {
                $table->dropColumn(array_values($hapus));
            });
        }

        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            if (!Schema::hasColumn('skema_sertifikasi', 'biaya')) {
                $table->decimal('biaya', 12, 2)->nullable();
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'durasi_ujian')) {
                $table->string('durasi_ujian')->nullable();
            }
            if (!Schema::hasColumn('skema_sertifikasi', 'subsidi_siswa')) {
                $table->boolean('subsidi_siswa')->default(false);
            }
        });
    }
};