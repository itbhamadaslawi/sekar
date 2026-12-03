<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefStruktural extends Model
{
    use HasLog;

    protected $table = 'ref_struktural';

    protected $primaryKey = 'id_struktural';

    protected $fillable = [
        'struktural',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}