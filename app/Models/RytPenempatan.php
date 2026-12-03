<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytPenempatan extends Model
{
    protected $table = 'ryt_penempatan';
    protected $primaryKey = 'id_ryt_penempatan';

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function penempatan()
    {
        return $this->belongsTo(RefPenempatan::class, 'penempatan_id', 'id_penempatan');
    }
}
