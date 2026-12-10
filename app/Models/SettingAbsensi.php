<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SettingAbsensi extends Model
{
    protected $table = 'setting_absensi';

    protected $primaryKey = 'id_setting_absensi';

    protected $fillable = [
        'kode',
        'is_struktural',
    ];

    protected $casts = [
        'is_struktural' => 'boolean',
    ];

    public function absensi()
    {
        return $this->belongsTo(
            Absensi::class,
            'kode',
            'kode'
        );
    }
}
