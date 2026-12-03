<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLog;

class DokumenKepegawaian extends Model
{
    use HasLog;

    protected $table = 'dokumen_kepegawaian';

    protected $primaryKey = 'id_dokumen';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    protected $fillable = [
        'nama_dokumen',
        'tahun_dokumen',
        'dokumen',
    ];
}
