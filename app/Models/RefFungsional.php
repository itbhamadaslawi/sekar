<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefFungsional extends Model
{
    use HasLog;

    protected $table = 'ref_fungsional';

    protected $primaryKey = 'id_fungsional';

    protected $fillable = [
        'fungsional',
        'keterangan',
        'untuk',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
