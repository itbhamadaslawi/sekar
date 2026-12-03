<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefPenempatan extends Model
{
    use HasLog;

    protected $table = 'ref_penempatan';

    protected $primaryKey = 'id_penempatan';

    public $timestamps = false;

    protected $fillable = [
        'penempatan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
