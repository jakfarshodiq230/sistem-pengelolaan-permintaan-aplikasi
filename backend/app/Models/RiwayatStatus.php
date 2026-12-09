<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class RiwayatStatus extends Model
{
    use HasFactory;

    protected $table = 'riwayat_status';

    public $timestamps = false;

    protected $fillable = [
        'permintaan_id',
        'status_dari',
        'status_ke',
        'user_id',
        'catatan',
        'waktu',
    ];

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException('Riwayat status bersifat permanen dan tidak boleh dihapus.');
        });
    }

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class, 'permintaan_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getStatusDariLabelAttribute(): string
    {
        if (! $this->status_dari) {
            return '—';
        }

        return Permintaan::STATUS_LABELS[$this->status_dari] ?? ucfirst($this->status_dari);
    }

    public function getStatusKeLabelAttribute(): string
    {
        return Permintaan::STATUS_LABELS[$this->status_ke] ?? ucfirst((string) $this->status_ke);
    }
}
