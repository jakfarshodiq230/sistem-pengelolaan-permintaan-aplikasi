<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_DEVELOPER = 'developer';
    public const ROLE_OPERATOR = 'operator';

    public const PERAN_LABELS = [
        self::ROLE_ADMIN => 'Admin Diskominfo',
        self::ROLE_DEVELOPER => 'Developer',
        self::ROLE_OPERATOR => 'Operator Perangkat Daerah',
    ];

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'peran',
        'perangkat_daerah_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class, 'perangkat_daerah_id');
    }

    public function permintaanDiajukan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'pemohon_id');
    }

    public function permintaanDitugaskan(): HasMany
    {
        return $this->hasMany(Permintaan::class, 'developer_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->peran === self::ROLE_ADMIN;
    }

    public function isDeveloper(): bool
    {
        return $this->peran === self::ROLE_DEVELOPER;
    }

    public function isOperator(): bool
    {
        return $this->peran === self::ROLE_OPERATOR;
    }

    public function getPeranLabelAttribute(): string
    {
        return self::PERAN_LABELS[$this->peran] ?? ucfirst((string) $this->peran);
    }
}
