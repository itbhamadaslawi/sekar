<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLog;

class ProgramKerja extends Model
{
    use HasLog;

    protected $table = 'program_kerja';

    protected $primaryKey = 'id_proker';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'tahun_proker',
        'nama',
        'keterangan',
        'status',
        'dokumen',
    ];
}
