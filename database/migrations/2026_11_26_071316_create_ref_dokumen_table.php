
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->string('dokumen', 50);
            $table->text('keterangan');
            $table->enum('untuk', ['Umum', 'Dosen', 'Tendik']);
            $table->timestamp('created_at')
                ->useCurrent()
                ->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_dokumen');
    }
};
