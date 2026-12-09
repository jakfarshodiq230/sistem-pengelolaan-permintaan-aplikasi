<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PerangkatDaerah extends Model
{
    use HasFactory;

    protected $table = 'perangkat_daerah';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'alamat',
        'telepon',
    ];

    public const JENIS_LABELS = [
        'dinas' => 'Dinas',
        'badan' => 'Badan',
        'kecamatan' => 'Kecamatan',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'perangkat_daerah_id');
    }

    public function permintaan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'perangkat_daerah_id');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis] ?? ucfirst((string) $this->jenis);
    }
}
