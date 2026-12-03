
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_kepegawaian', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->string('nama_dokumen', 100);
            $table->string('tahun_dokumen', 4);
            $table->text('dokumen');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_kepegawaian');
    }
};
