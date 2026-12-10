<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLog;

class SsoAccount extends Model
{
    use HasLog;

    protected $table = 'sso_accounts';

    protected $primaryKey = 'id_sso_account';

    protected $fillable = [
        'sso_sub',
        'email',
        'username',
        'nama',
        'id_pegawai',
        'kode_absensi',
        'status_sinkronisasi',
        'terakhir_login',
        'tanggal_sinkronisasi',
        'data_sso',
    ];

    protected $casts = [
        'terakhir_login' => 'datetime',
        'tanggal_sinkronisasi' => 'datetime',
        'data_sso' => 'array',
    ];

    public function pegawai()
    {
        return $this->belongsTo(
            Pegawai::class,
            'id_pegawai',
            'id_pegawai'
        );
    }

    public function scopeBelumSinkron($query)
    {
        return $query->where('status_sinkronisasi', 'belum_sinkron');
    }

    public function scopeTersinkron($query)
    {
        return $query->where('status_sinkronisasi', 'tersinkron');
    }
}
