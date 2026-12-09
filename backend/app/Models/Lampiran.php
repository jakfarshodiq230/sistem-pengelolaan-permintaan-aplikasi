<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    use HasFactory;

    protected $table = 'lampiran';

    protected $fillable = [
        'permintaan_id',
        'nama_file',
        'path',
        'ukuran',
        'tipe',
    ];

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class, 'permintaan_id');
    }

    public function getUkuranFormatAttribute(): string
    {
        if ($this->ukuran >= 1048576) {
            return number_format($this->ukuran / 1048576, 2, ',', '.') . ' MB';
        }

        return number_format($this->ukuran / 1024, 1, ',', '.') . ' KB';
    }
}
