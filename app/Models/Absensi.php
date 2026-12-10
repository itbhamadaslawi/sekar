<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLog;

class Absensi extends Model
{
    use HasLog;

    protected $table = 'absensi';

    protected $primaryKey = 'id_absensi';

    protected $fillable = [
        'kode',
        'nama',
        'nama_belakang',
        'nama_departemen',
        'tanggal_rekam',
        'rekam_waktu',
        'waktu_terlama',
        'waktu_terbaru',
        'waktu_pukulan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_rekam' => 'date',
            'rekam_waktu' => 'integer',
        ];
    }
}