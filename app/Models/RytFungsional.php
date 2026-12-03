<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytFungsional extends Model
{
    protected $table = 'ryt_fungsional';
    protected $primaryKey = 'id_ryt_fungsional';

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function fungsional()
    {
        return $this->belongsTo(RefFungsional::class, 'fungsional_id', 'id_fungsional');
    }
}
