
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');

            // Identitas personil
            $table->string('kode', 50);
            $table->string('nama');
            $table->string('nama_belakang')->nullable();
            $table->string('nama_departemen', 100)->nullable();

            // Data rekaman absensi
            $table->date('tanggal_rekam');
            $table->unsignedInteger('rekam_waktu')->default(0);

            // Waktu absensi
            $table->time('waktu_terlama')->nullable();
            $table->time('waktu_terbaru')->nullable();

            // Menyimpan seluruh waktu pukulan, contoh:
            // 08:28:39;15:48:05
            $table->text('waktu_pukulan')->nullable();

            $table->timestamps();

            // Index untuk pencarian dan laporan
            $table->index('kode');
            $table->index('tanggal_rekam');
            $table->index('nama_departemen');
            $table->index(['kode', 'tanggal_rekam']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi');
    }
};
