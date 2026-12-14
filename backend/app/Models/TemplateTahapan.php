<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateTahapan extends Model
{
    use HasFactory;

    protected $table = 'template_tahapan';

    protected $fillable = [
        'jenis',
        'parent_id',
        'urutan',
        'nama_tahapan',
        'deskripsi_panduan',
        'wajib_bukti',
        'bobot',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'wajib_bukti' => 'boolean',
            'aktif' => 'boolean',
            'urutan' => 'integer',
            'bobot' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function subTahapan(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }
}
