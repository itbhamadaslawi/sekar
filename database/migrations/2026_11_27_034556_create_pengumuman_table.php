
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengumuman', function (Blueprint $table) {
            $table->id();

            $table->timestamp('tanggal')->useCurrent();

            $table->string('judul', 100);

            $table->text('pengumuman');

            $table->string('lampiran')->nullable();
            $table->string('lampiran_nama')->nullable();

            $table->string('oleh', 20);

            $table->tinyInteger('status')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman');
    }
};
