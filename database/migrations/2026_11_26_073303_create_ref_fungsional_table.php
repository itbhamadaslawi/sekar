
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_fungsional', function (Blueprint $table) {
            $table->increments('id_fungsional');
            $table->string('fungsional', 100);
            $table->string('keterangan', 100);
            $table->enum('untuk', ['Tendik', 'Dosen'])
                ->default('Tendik');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_fungsional');
    }
};
