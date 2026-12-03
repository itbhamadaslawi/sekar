
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = [
        'ryt_pendidikan',
        'ryt_kepangkatan',
        'ryt_fungsional',
        'ryt_struktural',
        'ryt_penempatan',
        'ryt_dokumen',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (Schema::hasColumn($tableName, 'updated_at')) {
                    $table->dateTime('updated_at')->nullable()->default(null)->change();
                } else {
                    $table->dateTime('updated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        // Tidak mengubah kembali kolom updated_at.
    }
};
