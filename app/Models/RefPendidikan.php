<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefPendidikan extends Model
{
    use HasLog;

    protected $table = 'ref_pendidikan';

    protected $primaryKey = 'id_pendidikan';

    public $timestamps = false;

    protected $fillable = [
        'pendidikan',
        'jenjang',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
