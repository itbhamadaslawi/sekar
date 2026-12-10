
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setting_absensi', function (Blueprint $table) {
            $table->dropUnique(['id_pegawai']);
            $table->dropColumn('id_pegawai');
        });

        Schema::table('setting_absensi', function (Blueprint $table) {
            $table->string('kode')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('setting_absensi', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });

        Schema::table('setting_absensi', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pegawai')->unique();
        });
    }
};
