<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\HasLog;

class Pegawai extends Model
{
    use HasLog;

    protected $table = 'pegawai';

    protected $primaryKey = 'id_pegawai';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = true;

    protected $fillable = [
        'foto',
        'nama',
        'gelar_depan',
        'gelar_belakang',
        'tmp_lahir',
        'tgl_lahir',
        'ibu_kandung',
        'jk',
        'warganegara',
        'agama_id',
        'nik',
        'alamat',
        'kabupaten',
        'status_pegawai',
        'kepegawaian',
        'jenis_pegawai',
        'nipy',
        'nidn',
        'tahun_masuk',
        'disabilitas',
        'perkawinan',
        'is_active',
        'is_dosen',
    ];

    protected function casts(): array
    {
        return [
            'tgl_lahir' => 'date',
            'is_active' => 'boolean',
            'is_dosen' => 'boolean',
        ];
    }

    // Relasi agama
    public function agama()
    {
        return $this->belongsTo(
            RefAgama::class,
            'agama_id',
            'id_agama'
        );
    }

    // Riwayat pendidikan
    public function riwayatPendidikan()
    {
        return $this->hasMany(
            RytPendidikan::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    // Riwayat kepangkatan
    public function riwayatKepangkatan()
    {
        return $this->hasMany(
            RytKepangkatan::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    // Riwayat fungsional
    public function riwayatFungsional()
    {
        return $this->hasMany(
            RytFungsional::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    // Riwayat struktural
    public function riwayatStruktural()
    {
        return $this->hasMany(
            RytStruktural::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    // Riwayat penempatan
    public function riwayatPenempatan()
    {
        return $this->hasMany(
            RytPenempatan::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    // Riwayat dokumen
    public function riwayatDokumen()
    {
        return $this->hasMany(
            RytDokumen::class,
            'pegawai_id',
            'id_pegawai'
        );
    }

    public function serdos()
    {
        return $this->hasMany(
            \App\Models\Serdos::class,
            'pegawai_id',
            'id_pegawai'
        );
    }
}
