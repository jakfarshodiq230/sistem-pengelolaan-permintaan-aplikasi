<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permintaan extends Model
{
    use HasFactory;

    protected $table = 'permintaan';

    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DIVERIFIKASI = 'diverifikasi';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DIKERJAKAN = 'dikerjakan';
    public const STATUS_SELESAI = 'selesai';

    public const STATUS_LIST = [
        self::STATUS_DIAJUKAN,
        self::STATUS_DIVERIFIKASI,
        self::STATUS_DITOLAK,
        self::STATUS_DISETUJUI,
        self::STATUS_DIKERJAKAN,
        self::STATUS_SELESAI,
    ];

    public const STATUS_LABELS = [
        self::STATUS_DIAJUKAN => 'Diajukan',
        self::STATUS_DIVERIFIKASI => 'Diverifikasi',
        self::STATUS_DITOLAK => 'Ditolak',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_DIKERJAKAN => 'Dikerjakan',
        self::STATUS_SELESAI => 'Selesai',
    ];

    public const STATUS_BADGES = [
        self::STATUS_DIAJUKAN => 'secondary',
        self::STATUS_DIVERIFIKASI => 'info',
        self::STATUS_DITOLAK => 'danger',
        self::STATUS_DISETUJUI => 'primary',
        self::STATUS_DIKERJAKAN => 'warning',
        self::STATUS_SELESAI => 'success',
    ];

    public const JENIS_LABELS = [
        'aplikasi_baru' => 'Aplikasi Baru',
        'pengembangan_fitur' => 'Pengembangan Fitur',
        'perbaikan_bug' => 'Perbaikan Bug',
        'it_support' => 'IT Support',
        'lainnya' => 'Lainnya',
    ];

    public const PRIORITAS_LABELS = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
    ];

    public const PRIORITAS_BADGES = [
        'rendah' => 'secondary',
        'sedang' => 'warning',
        'tinggi' => 'danger',
    ];

    protected $fillable = [
        'nomor',
        'judul',
        'jenis',
        'deskripsi',
        'target_tanggal',
        'prioritas',
        'status',
        'alasan_penolakan',
        'catatan_penyelesaian',
        'perangkat_daerah_id',
        'pemohon_id',
        'developer_id',
    ];

    protected function casts(): array
    {
        return [
            'target_tanggal' => 'date',
        ];
    }

    public function perangkatDaerah(): BelongsTo
    {
        return $this->belongsTo(PerangkatDaerah::class, 'perangkat_daerah_id');
    }

    public function pemohon(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pemohon_id');
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'developer_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'permintaan_id')->orderBy('waktu', 'asc')->orderBy('id', 'asc');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'permintaan_id')->orderBy('id', 'asc');
    }

    public function tahapan(): HasMany
    {
        return $this->hasMany(PermintaanTahapan::class, 'permintaan_id')
            ->whereNull('parent_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function semuaTahapan(): HasMany
    {
        return $this->hasMany(PermintaanTahapan::class, 'permintaan_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    /**
     * Hitung progres persentase & jumlah item pekerjaan yang dapat dieksekusi (leaf steps/sub-steps).
     *
     * @return array{persen:int, selesai:int, total:int, belum:int}
     */
    public function getRingkasanTahapanAttribute(): array
    {
        $steps = $this->relationLoaded('tahapan')
            ? $this->tahapan
            : $this->tahapan()->with('subTahapan')->get();

        if ($steps->isEmpty()) {
            $done = $this->status === self::STATUS_SELESAI ? 100 : 0;
            return ['persen' => $done, 'selesai' => 0, 'total' => 0, 'belum' => 0];
        }

        $total = 0;
        $selesai = 0;
        $totalBobot = 0;
        $selesaiBobot = 0;

        foreach ($steps as $step) {
            $children = $step->relationLoaded('subTahapan')
                ? $step->subTahapan
                : $step->subTahapan()->get();

            $targets = $children->isNotEmpty() ? $children : collect([$step]);

            foreach ($targets as $item) {
                if ($item->status === PermintaanTahapan::STATUS_DILEWATI) {
                    continue;
                }
                $total++;
                $w = max(1, (int) $item->bobot);
                $totalBobot += $w;
                if ($item->status === PermintaanTahapan::STATUS_SELESAI) {
                    $selesai++;
                    $selesaiBobot += $w;
                }
            }
        }

        $persen = $totalBobot > 0 ? (int) round(($selesaiBobot / $totalBobot) * 100) : 100;

        return [
            'persen' => $persen,
            'selesai' => $selesai,
            'total' => $total,
            'belum' => max(0, $total - $selesai),
        ];
    }

    /**
     * Status jadwal keseluruhan tiket terhadap target_tanggal atau sub-tahapan yang terlambat.
     *
     * @return array{kode:string, label:string}
     */
    public function getStatusJadwalAttribute(): array
    {
        if ($this->status === self::STATUS_SELESAI) {
            return ['kode' => 'tepat_waktu', 'label' => 'Selesai'];
        }
        if ($this->status === self::STATUS_DITOLAK) {
            return ['kode' => 'dilewati', 'label' => 'Ditutup'];
        }

        $steps = $this->relationLoaded('tahapan')
            ? $this->tahapan
            : $this->tahapan()->with('subTahapan')->get();

        $lateCount = 0;
        foreach ($steps as $step) {
            $children = $step->relationLoaded('subTahapan') ? $step->subTahapan : $step->subTahapan()->get();
            $targets = $children->isNotEmpty() ? $children : collect([$step]);
            foreach ($targets as $t) {
                if ($t->status_jadwal['kode'] === 'terlambat') {
                    $lateCount++;
                }
            }
        }

        if ($lateCount > 0) {
            return ['kode' => 'terlambat', 'label' => "{$lateCount} Tahap Terlambat"];
        }

        if ($this->target_tanggal) {
            $today = \Carbon\Carbon::today('Asia/Jakarta');
            $diff = $this->target_tanggal->copy()->startOfDay()->diffInDays($today, false);
            if ($diff > 0) {
                return ['kode' => 'terlambat', 'label' => "Lewat Target {$diff} hr"];
            }
            if ($diff >= -3) {
                $sisa = abs($diff);
                return ['kode' => 'mendekati', 'label' => $sisa === 0 ? 'Target Hari Ini' : "Sisa {$sisa} hr"];
            }
        }

        return ['kode' => 'aman', 'label' => 'Sesuai Jadwal'];
    }

    /**
     * Scope data permintaan sesuai hak akses peran pengguna (Bagian 3.1).
     */
    public function scopeAccessibleBy(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        if ($user->isDeveloper()) {
            return $query->where('developer_id', $user->id);
        }

        // Operator hanya boleh melihat permintaan perangkat daerahnya sendiri
        return $query->where('perangkat_daerah_id', $user->perangkat_daerah_id);
    }

    /**
     * Generate nomor permintaan otomatis berbentuk REQ-YYYY-XXXX.
     */
    public static function generateNomor(?int $year = null): string
    {
        $year = $year ?? (int) now()->format('Y');
        $prefix = sprintf('REQ-%d-', $year);

        $last = static::query()
            ->where('nomor', 'like', $prefix . '%')
            ->orderByDesc('nomor')
            ->value('nomor');

        $nextSequence = 1;
        if ($last) {
            $parts = explode('-', $last);
            $lastNum = (int) end($parts);
            $nextSequence = $lastNum + 1;
        }

        return sprintf('%s%04d', $prefix, $nextSequence);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getStatusBadgeAttribute(): string
    {
        return self::STATUS_BADGES[$this->status] ?? 'secondary';
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis] ?? (string) $this->jenis;
    }

    public function getPrioritasLabelAttribute(): string
    {
        return $this->prioritas ? (self::PRIORITAS_LABELS[$this->prioritas] ?? ucfirst($this->prioritas)) : 'Belum Ditetapkan';
    }

    public function getPrioritasBadgeAttribute(): string
    {
        return $this->prioritas ? (self::PRIORITAS_BADGES[$this->prioritas] ?? 'secondary') : 'light text-dark border';
    }
}
