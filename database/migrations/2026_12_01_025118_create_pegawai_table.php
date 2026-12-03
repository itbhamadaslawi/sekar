<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->increments('id_pegawai');

            $table->text('foto');
            $table->string('nama', 100);
            $table->string('gelar_depan', 50)->nullable();
            $table->string('gelar_belakang', 50)->nullable();

            $table->string('tmp_lahir', 100);
            $table->date('tgl_lahir');
            $table->string('ibu_kandung', 100);

            $table->enum('jk', ['Laki-laki', 'Perempuan']);
            $table->string('warganegara', 100);
            $table->unsignedInteger('agama_id');

            $table->string('nik', 16);
            $table->text('alamat');
            $table->string('kabupaten', 100);

            $table->enum('status_pegawai', ['NON PNS', 'PNS']);

            $table->enum('kepegawaian', [
                'KONTRAK',
                'CALON PEGAWAI',
                'PEGAWAI TETAP',
            ]);

            $table->enum('jenis_pegawai', [
                'TENDIK',
                'DOSEN TETAP',
                'TENAGA PENUNJANG',
                'DOSEN TIDAK TETAP',
            ]);

            $table->string('nipy', 50)->nullable();
            $table->string('nidn', 12)->nullable();

            $table->string('tahun_masuk', 4);

            $table->enum('disabilitas', [
                'NON DISABILITAS',
                'DISABILITAS',
            ]);

            $table->string('perkawinan', 100);

            $table->boolean('is_active');
            $table->boolean('is_dosen');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
