<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('id_pegawai', 50)
                ->nullable()
                ->unique()
                ->after('id');

            $table->boolean('is_sso')
                ->default(false)
                ->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_pegawai']);
            $table->dropColumn(['id_pegawai', 'is_sso']);
        });
    }
};