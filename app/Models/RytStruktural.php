<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytStruktural extends Model
{
    protected $table = 'ryt_struktural';
    protected $primaryKey = 'id_ryt_struktural';

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function struktural()
    {
        return $this->belongsTo(RefStruktural::class, 'struktural_id', 'id_struktural');
    }

    public function penempatan()
    {
        return $this->belongsTo(RefPenempatan::class, 'penempatan_id', 'id_penempatan');
    }
}
