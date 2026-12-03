
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_kerja', function (Blueprint $table) {
            $table->increments('id_proker');

            $table->string('tahun_proker', 20);
            $table->string('nama', 100);
            $table->text('keterangan');

            $table->enum('status', ['Berjalan', 'Selesai'])
                ->default('Berjalan');

            $table->text('dokumen')->nullable();

            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')
                ->nullable()
                ->useCurrent()
                ->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_kerja');
    }
};
