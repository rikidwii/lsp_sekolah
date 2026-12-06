
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->enum('tipe', ['Klaster', 'Okupasi', 'KKNI'])
                ->default('Klaster')
                ->after('nama_skema');
        });
    }

    public function down(): void
    {
        Schema::table('skema_sertifikasi', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });
    }
};
