<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermintaanTahapan extends Model
{
    use HasFactory;

    protected $table = 'permintaan_tahapan';

    public const STATUS_BELUM = 'belum';
    public const STATUS_PROSES = 'proses';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DILEWATI = 'dilewati';

    public const STATUS_LABELS = [
        self::STATUS_BELUM => 'Belum Mulai',
        self::STATUS_PROSES => 'Sedang Dikerjakan',
        self::STATUS_SELESAI => 'Selesai',
        self::STATUS_DILEWATI => 'Dilewati',
    ];

    protected $fillable = [
        'permintaan_id',
        'parent_id',
        'urutan',
        'nama_tahapan',
        'deskripsi',
        'status',
        'wajib_bukti',
        'bobot',
        'estimasi_mulai',
        'estimasi_selesai',
        'dikerjakan_oleh',
        'catatan_hasil',
        'lampiran_id',
        'mulai_pada',
        'selesai_pada',
    ];

    protected function casts(): array
    {
        return [
            'wajib_bukti' => 'boolean',
            'urutan' => 'integer',
            'bobot' => 'integer',
            'estimasi_mulai' => 'date',
            'estimasi_selesai' => 'date',
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    public function permintaan(): BelongsTo
    {
        return $this->belongsTo(Permintaan::class, 'permintaan_id');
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

    public function pelaksana(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dikerjakan_oleh');
    }

    public function lampiran(): BelongsTo
    {
        return $this->belongsTo(Lampiran::class, 'lampiran_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function isLeaf(): bool
    {
        if ($this->relationLoaded('subTahapan')) {
            return $this->subTahapan->isEmpty();
        }

        return ! $this->subTahapan()->exists();
    }

    public function isSelesaiAtauDilewati(): bool
    {
        return in_array($this->status, [self::STATUS_SELESAI, self::STATUS_DILEWATI], true);
    }

    /**
     * Hitung persentase progres tahap ini (jika punya sub-tahapan, hitung dari anaknya).
     */
    public function getProgresPersenAttribute(): int
    {
        $children = $this->relationLoaded('subTahapan')
            ? $this->subTahapan
            : $this->subTahapan()->get();

        if ($children->isEmpty()) {
            return $this->isSelesaiAtauDilewati() ? 100 : ($this->status === self::STATUS_PROSES ? 50 : 0);
        }

        $totalBobot = 0;
        $selesaiBobot = 0;
        foreach ($children as $child) {
            if ($child->status === self::STATUS_DILEWATI) {
                continue;
            }
            $w = max(1, (int) $child->bobot);
            $totalBobot += $w;
            if ($child->status === self::STATUS_SELESAI) {
                $selesaiBobot += $w;
            }
        }

        if ($totalBobot === 0) {
            return 100;
        }

        return (int) round(($selesaiBobot / $totalBobot) * 100);
    }

    /**
     * Indikator status jadwal terhadap estimasi_selesai.
     *
     * @return array{kode:string, label:string, hari_selisih:int}
     */
    public function getStatusJadwalAttribute(): array
    {
        if (! $this->estimasi_selesai) {
            return ['kode' => 'tanpa_jadwal', 'label' => 'Tanpa Jadwal', 'hari_selisih' => 0];
        }

        $deadline = $this->estimasi_selesai->copy()->startOfDay();
        $today = Carbon::today('Asia/Jakarta');

        if ($this->status === self::STATUS_SELESAI) {
            $actual = ($this->selesai_pada ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta')->startOfDay();
            $late = $deadline->diffInDays($actual, false);
            if ($late > 0) {
                return ['kode' => 'selesai_terlambat', 'label' => "Selesai (+{$late} hr)", 'hari_selisih' => $late];
            }
            return ['kode' => 'tepat_waktu', 'label' => 'Tepat Waktu', 'hari_selisih' => 0];
        }

        if ($this->status === self::STATUS_DILEWATI) {
            return ['kode' => 'dilewati', 'label' => 'Dilewati', 'hari_selisih' => 0];
        }

        $diff = $deadline->diffInDays($today, false); // >0 berarti sudah lewat tenggat
        if ($diff > 0) {
            return ['kode' => 'terlambat', 'label' => "Terlambat {$diff} hr", 'hari_selisih' => $diff];
        }

        if ($diff >= -2) {
            $sisa = abs($diff);
            $label = $sisa === 0 ? 'Jatuh Tempo Hari Ini' : "Sisa {$sisa} hr";
            return ['kode' => 'mendekati', 'label' => $label, 'hari_selisih' => $diff];
        }

        return ['kode' => 'aman', 'label' => 'Sesuai Jadwal', 'hari_selisih' => $diff];
    }
}
