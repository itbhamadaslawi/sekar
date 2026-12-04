
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serdos', function (Blueprint $table) {
            $table->increments('id_serdos');

            $table->unsignedInteger('pegawai_id');
            $table->integer('tahun')->nullable();
            $table->text('sk_serdos')->nullable();
            $table->string('tunjangan', 12)->nullable();

            $table->enum('status', ['Aktif', 'Tidak Aktif'])
                ->default('Aktif');

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrentOnUpdate();

            $table->foreign('pegawai_id')
                ->references('id_pegawai')
                ->on('pegawai')
                ->cascadeOnDelete();

            $table->index('tahun');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serdos');
    }
};
