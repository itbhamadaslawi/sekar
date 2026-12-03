<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RytDokumen extends Model
{
    protected $table = 'ryt_dokumen';
    protected $primaryKey = 'id_ryt_dokumen';

    public $timestamps = false;

    protected $guarded = [];

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id', 'id_pegawai');
    }

    public function jenisDokumen()
    {
        return $this->belongsTo(RefDokumen::class, 'dokumen_id', 'id_dokumen');
    }
}
