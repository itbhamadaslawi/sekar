<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;

class RefDokumen extends Model
{
    use HasLog;

    protected $table = 'ref_dokumen';

    protected $primaryKey = 'id_dokumen';

    public $timestamps = false;

    protected $fillable = [
        'dokumen',
        'keterangan',
        'untuk',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function riwayatDokumen()
    {
        return $this->hasMany(
            RytDokumen::class,
            'dokumen_id',
            'id_dokumen'
        );
    }


}
