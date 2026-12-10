
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('setting_absensi', function (Blueprint $table) {
            $table->id('id_setting_absensi');

            $table->unsignedBigInteger('id_pegawai')->unique();

            $table->boolean('is_struktural')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('setting_absensi');
    }
};
