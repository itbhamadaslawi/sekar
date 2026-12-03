<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytKepangkatan extends Model
{
    protected $table = 'ryt_kepangkatan';
    protected $primaryKey = 'id_ryt_kepangkatan';

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function pangkat()
    {
        return $this->belongsTo(RefKepangkatan::class, 'pangkat_id', 'id_pangkat');
    }
}
