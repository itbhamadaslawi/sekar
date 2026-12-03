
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

            if (!Schema::hasColumn($tableName, 'updated_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->timestamp('updated_at')
                        ->nullable()
                        ->useCurrent()
                        ->useCurrentOnUpdate();
                });
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus kolom updated_at agar tidak menghilangkan
        // kolom yang mungkin sudah ada sebelum migration dijalankan.
    }
};
