<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefAgama extends Model
{
    use HasLog;

    protected $table = 'ref_agama';

    protected $primaryKey = 'id_agama';

    public $timestamps = false;

    protected $fillable = [
        'agama',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}
