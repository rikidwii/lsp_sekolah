<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tempat_uji', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('lokasi')->nullable();
            $table->unsignedSmallInteger('kapasitas')->default(0);
            $table->string('keterangan')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('jadwal_asesmen', function (Blueprint $table) {
            $table->foreignId('tempat_uji_id')->nullable()->after('asesor_id')->constrained('tempat_uji')->nullOnDelete();
            $table->foreignId('asesor_pendamping_id')->nullable()->after('tempat_uji_id')->constrained('users')->nullOnDelete();
            $table->enum('kategori', ['reguler', 'remedial', 'mandiri'])->default('reguler')->after('asesor_pendamping_id');
            $table->enum('sesi', ['pagi', 'siang', 'full_day', 'kustom'])->default('pagi')->after('kategori');
            $table->enum('moda', ['offline', 'online', 'hybrid'])->default('offline')->after('lokasi');
            $table->string('alokasi_meja')->nullable()->after('moda');
            $table->text('instruksi_peserta')->nullable()->after('kuota');
            $table->text('catatan_logistik')->nullable()->after('instruksi_peserta');
            $table->enum('status', ['draft', 'terbit', 'dibatalkan'])->default('draft')->after('catatan_logistik');
            $table->boolean('kirim_undangan')->default(true);
            $table->boolean('terbitkan_surat_tugas')->default(true);
            $table->boolean('tampilkan_banner')->default(true);
            $table->timestamp('diterbitkan_pada')->nullable();

            $table->index(['status', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_asesmen', function (Blueprint $table) {
            $table->dropIndex(['status', 'tanggal']);
            $table->dropConstrainedForeignId('tempat_uji_id');
            $table->dropConstrainedForeignId('asesor_pendamping_id');
            $table->dropColumn([
                'kategori', 'sesi', 'moda', 'alokasi_meja', 'instruksi_peserta', 'catatan_logistik',
                'status', 'kirim_undangan', 'terbitkan_surat_tugas', 'tampilkan_banner', 'diterbitkan_pada',
            ]);
        });

        Schema::dropIfExists('tempat_uji');
    }
};