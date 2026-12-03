<?php

namespace App\Models;

use App\Traits\HasLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Pengumuman extends Model
{
    use HasLog;

    protected $table = 'pengumuman';

    protected $fillable = [
        'tanggal',
        'judul',
        'pengumuman',
        'lampiran',
        'lampiran_nama',
        'oleh',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'status' => 'integer',
        ];
    }

    // Relasi pengguna yang sudah membaca pengumuman
    public function pembaca(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'pengumuman_dibaca',
            'pengumuman_id',
            'user_id'
        )->withPivot('dibaca_pada');
    }

    // URL lampiran
    public function getLampiranUrlAttribute(): ?string
    {
        return $this->lampiran
            ? Storage::disk('public')->url($this->lampiran)
            : null;
    }

    // Status pengumuman
    public function getIsTerbitAttribute(): bool
    {
        return $this->status === 1;
    }
}
