
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_agama', function (Blueprint $table) {
            $table->increments('id_agama');
            $table->string('agama', 50);
            $table->text('keterangan');
            $table->timestamp('created_at')
                ->useCurrent()
                ->useCurrentOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_agama');
    }
};
