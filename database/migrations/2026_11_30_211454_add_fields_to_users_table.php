<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('phone');
            $table->enum('tingkat_admin', ['super_admin', 'staf'])->nullable()->after('role');
            $table->timestamp('terakhir_aktif')->nullable()->after('status');
        });

        // Akun admin yang sudah ada dijadikan Super Admin
        DB::table('users')->where('role', 'admin')->update(['tingkat_admin' => 'super_admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nip', 'tingkat_admin', 'terakhir_aktif']);
        });
    }
};