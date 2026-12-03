<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefKepangkatan extends Model
{
    use HasLog;

    protected $table = 'ref_kepangkatan';

    protected $primaryKey = 'id_pangkat';

    public $timestamps = false;

    protected $fillable = [
        'pangkat',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
