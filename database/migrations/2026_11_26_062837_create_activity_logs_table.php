
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Model yang mengalami perubahan
            $table->nullableMorphs('subject');

            // User yang melakukan aktivitas
            $table->nullableMorphs('causer');

            // Jenis aktivitas
            $table->string('event', 50);
            $table->string('description')->nullable();

            // Data sebelum dan sesudah perubahan
            $table->json('properties')->nullable();

            // Informasi akses
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('url')->nullable();

            $table->timestamps();

            $table->index('event');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
