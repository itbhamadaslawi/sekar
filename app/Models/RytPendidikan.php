<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytPendidikan extends Model
{
    protected $table = 'ryt_pendidikan';
    protected $primaryKey = 'id_ryt_pendidikan';

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function pendidikan()
    {
        return $this->belongsTo(RefPendidikan::class, 'pendidikan_id', 'id_pendidikan');
    }
}
