
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sso_accounts', function (Blueprint $table) {
            $table->id('id_sso_account');

            // Identitas dari Keycloak
            $table->string('sso_sub', 191)->unique();
            $table->string('email')->nullable()->index();
            $table->string('username')->nullable();
            $table->string('nama')->nullable();

            // Relasi yang diisi oleh Superadmin
            $table->string('id_pegawai', 50)->nullable()->index();
            $table->string('kode_absensi', 100)->nullable()->index();

            // Status sinkronisasi
            $table->enum('status_sinkronisasi', [
                'belum_sinkron',
                'tersinkron',
            ])->default('belum_sinkron')->index();

            // Waktu aktivitas
            $table->timestamp('terakhir_login')->nullable();
            $table->timestamp('tanggal_sinkronisasi')->nullable();

            // Data profil asli dari SSO jika diperlukan
            $table->json('data_sso')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sso_accounts');
    }
};
