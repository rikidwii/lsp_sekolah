<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kompetensi', function (Blueprint $table) {
            $table->string('standar_rujukan')->nullable()->after('judul_unit');
            $table->unsignedTinyInteger('jumlah_elemen')->default(0)->after('standar_rujukan');
        });
    }

    public function down(): void
    {
        Schema::table('unit_kompetensi', function (Blueprint $table) {
            $table->dropColumn(['standar_rujukan', 'jumlah_elemen']);
        });
    }
};