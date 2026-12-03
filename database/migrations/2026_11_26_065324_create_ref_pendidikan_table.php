
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_pendidikan', function (Blueprint $table) {
            $table->increments('id_pendidikan');
            $table->string('pendidikan', 50);
            $table->string('jenjang', 25);
            $table->text('keterangan');

            $table->timestamp('created_at')
                ->useCurrent()
                ->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_pendidikan');
    }
};
