
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Riwayat Pendidikan
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_pendidikan', function (Blueprint $table) {
            $table->integer('id_ryt_pendidikan')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('pendidikan_id');

            $table->string('nama_sekolah', 100);
            $table->string('jurusan', 100);
            $table->string('nim', 25);
            $table->string('tahun_masuk', 4);
            $table->string('tahun_lulus', 4);
            $table->string('nomor_ijazah', 100);
            $table->text('dokumen');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('pegawai_id');
            $table->index('pendidikan_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat Kepangkatan
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_kepangkatan', function (Blueprint $table) {
            $table->integer('id_ryt_kepangkatan')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('pangkat_id');

            $table->string('no_sk', 100);
            $table->date('tgl_sk');
            $table->date('tmt_sk');
            $table->integer('lama_tahun');
            $table->integer('lama_bulan');
            $table->text('dokumen');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('pegawai_id');
            $table->index('pangkat_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat Fungsional
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_fungsional', function (Blueprint $table) {
            $table->integer('id_ryt_fungsional')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('fungsional_id');

            $table->integer('skor')->nullable();
            $table->string('no_sk', 100);
            $table->date('tmt_sk');
            $table->text('dokumen');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('pegawai_id');
            $table->index('fungsional_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat Struktural
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_struktural', function (Blueprint $table) {
            $table->integer('id_ryt_struktural')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('struktural_id');
            $table->integer('penempatan_id');

            $table->string('no_sk', 100);
            $table->date('tmt_sk');
            $table->text('dokumen');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('pegawai_id');
            $table->index('struktural_id');
            $table->index('penempatan_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat Penempatan
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_penempatan', function (Blueprint $table) {
            $table->integer('id_ryt_penempatan')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('penempatan_id');

            $table->string('bagian', 100);
            $table->string('no_sk', 100);
            $table->date('tgl_sk');
            $table->text('dokumen');
            $table->tinyInteger('is_active');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->useCurrent()
                ->useCurrentOnUpdate();

            $table->index('pegawai_id');
            $table->index('penempatan_id');
        });

        /*
        |--------------------------------------------------------------------------
        | Riwayat Dokumen
        |--------------------------------------------------------------------------
        */
        Schema::create('ryt_dokumen', function (Blueprint $table) {
            $table->integer('id_ryt_dokumen')->autoIncrement()->primary();

            $table->integer('pegawai_id');
            $table->integer('dokumen_id');

            $table->string('nama_dokumen', 255)->nullable();
            $table->string('keterangan', 255)->nullable();

            $table->timestamp('created_at')->useCurrent();

            $table->index('pegawai_id');
            $table->index('dokumen_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ryt_dokumen');
        Schema::dropIfExists('ryt_penempatan');
        Schema::dropIfExists('ryt_struktural');
        Schema::dropIfExists('ryt_fungsional');
        Schema::dropIfExists('ryt_kepangkatan');
        Schema::dropIfExists('ryt_pendidikan');
    }
};
