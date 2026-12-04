<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Serdos extends Model
{
    protected $table = 'serdos';

    protected $primaryKey = 'id_serdos';

    protected $fillable = [
        'pegawai_id',
        'tahun',
        'sk_serdos',
        'tunjangan',
        'status',
    ];

    public function pegawai()
    {
        return $this->belongsTo(
            Pegawai::class,
            'pegawai_id',
            'id_pegawai'
        );
    }
}