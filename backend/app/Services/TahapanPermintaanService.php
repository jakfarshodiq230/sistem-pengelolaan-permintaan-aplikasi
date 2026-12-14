<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Lampiran;
use App\Models\Permintaan;
use App\Models\PermintaanTahapan;
use App\Models\RiwayatStatus;
use App\Models\TemplateTahapan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class TahapanPermintaanService
{
    /**
     * Bangkitkan step & sub-step penjadwalan otomatis dari Master Template saat permintaan disetujui.
     */
    public function generateFromTemplate(Permintaan $permintaan): void
    {
        if ($permintaan->semuaTahapan()->exists()) {
            return;
        }

        $templates = TemplateTahapan::where('jenis', $permintaan->jenis)
            ->whereNull('parent_id')
            ->where('aktif', true)
            ->with(['subTahapan' => fn ($q) => $q->where('aktif', true)->orderBy('urutan')->orderBy('id')])
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        if ($templates->isEmpty()) {
            return;
        }

        $startSchedule = Carbon::today('Asia/Jakarta');
        $endSchedule = $permintaan->target_tanggal
            ? $permintaan->target_tanggal->copy()->startOfDay()
            : $startSchedule->copy()->addDays(14);

        if ($endSchedule->lte($startSchedule)) {
            $endSchedule = $startSchedule->copy()->addDays(7);
        }

        $totalDays = max(1, $startSchedule->diffInDays($endSchedule) + 1);
        $stepCount = max(1, $templates->count());
        $daysPerStep = max(1, (int) floor($totalDays / $stepCount));

        foreach ($templates as $idx => $tpl) {
            $stStart = $startSchedule->copy()->addDays($idx * $daysPerStep);
            if ($stStart->gt($endSchedule)) {
                $stStart = $endSchedule->copy();
            }
            $stEnd = $idx === $stepCount - 1
                ? $endSchedule->copy()
                : $stStart->copy()->addDays(max(0, $daysPerStep - 1));
            if ($stEnd->gt($endSchedule)) {
                $stEnd = $endSchedule->copy();
            }

            $parentStep = PermintaanTahapan::create([
                'permintaan_id' => $permintaan->id,
                'parent_id' => null,
                'urutan' => $tpl->urutan,
                'nama_tahapan' => $tpl->nama_tahapan,
                'deskripsi' => $tpl->deskripsi_panduan,
                'status' => PermintaanTahapan::STATUS_BELUM,
                'wajib_bukti' => $tpl->wajib_bukti,
                'bobot' => $tpl->bobot,
                'estimasi_mulai' => $stStart->toDateString(),
                'estimasi_selesai' => $stEnd->toDateString(),
            ]);

            $subs = $tpl->subTahapan;
            $subCount = $subs->count();
            if ($subCount > 0) {
                $subSpan = max(1, (int) floor(max(1, $stStart->diffInDays($stEnd) + 1) / $subCount));
                foreach ($subs as $subIdx => $subTpl) {
                    $subStart = $stStart->copy()->addDays($subIdx * $subSpan);
                    if ($subStart->gt($stEnd)) {
                        $subStart = $stEnd->copy();
                    }
                    $subEnd = $subIdx === $subCount - 1
                        ? $stEnd->copy()
                        : $subStart->copy()->addDays(max(0, $subSpan - 1));
                    if ($subEnd->gt($stEnd)) {
                        $subEnd = $stEnd->copy();
                    }

                    PermintaanTahapan::create([
                        'permintaan_id' => $permintaan->id,
                        'parent_id' => $parentStep->id,
                        'urutan' => $subTpl->urutan,
                        'nama_tahapan' => $subTpl->nama_tahapan,
                        'deskripsi' => $subTpl->deskripsi_panduan,
                        'status' => PermintaanTahapan::STATUS_BELUM,
                        'wajib_bukti' => $subTpl->wajib_bukti,
                        'bobot' => $subTpl->bobot,
                        'estimasi_mulai' => $subStart->toDateString(),
                        'estimasi_selesai' => $subEnd->toDateString(),
                    ]);
                }
            }
        }
    }

    /**
     * Tambah step utama atau sub-step penjadwalan pekerjaan (Admin atau Developer tertugas).
     *
     * @throws DomainRuleException
     */
    public function addStep(Permintaan $permintaan, User $actor, array $data): PermintaanTahapan
    {
        $this->assertCanManageSchedule($permintaan, $actor);

        $parentId = ! empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        if ($parentId !== null) {
            $parent = PermintaanTahapan::where('id', $parentId)
                ->where('permintaan_id', $permintaan->id)
                ->whereNull('parent_id')
                ->first();
            if (! $parent) {
                throw new DomainRuleException('Step induk tidak ditemukan pada permintaan ini.', 422);
            }
        }

        $nextUrutan = (int) PermintaanTahapan::where('permintaan_id', $permintaan->id)
            ->where('parent_id', $parentId)
            ->max('urutan') + 1;

        return DB::transaction(function () use ($permintaan, $parentId, $nextUrutan, $data) {
            $created = PermintaanTahapan::create([
                'permintaan_id' => $permintaan->id,
                'parent_id' => $parentId,
                'urutan' => ! empty($data['urutan']) ? (int) $data['urutan'] : $nextUrutan,
                'nama_tahapan' => trim((string) $data['nama_tahapan']),
                'deskripsi' => isset($data['deskripsi']) ? trim((string) $data['deskripsi']) : null,
                'status' => PermintaanTahapan::STATUS_BELUM,
                'wajib_bukti' => array_key_exists('wajib_bukti', $data) ? (bool) $data['wajib_bukti'] : true,
                'bobot' => max(1, (int) ($data['bobot'] ?? 1)),
                'estimasi_mulai' => $data['estimasi_mulai'] ?? null,
                'estimasi_selesai' => $data['estimasi_selesai'] ?? null,
            ]);

            if ($parentId !== null) {
                $this->syncParentAggregate($parentId);
            }

            return $created;
        });
    }

    /**
     * Perbarui rincian jadwal atau pengaturan step oleh Admin (atau Developer tertugas).
     *
     * @throws DomainRuleException
     */
    public function updateStepSchedule(PermintaanTahapan $tahap, User $actor, array $data): PermintaanTahapan
    {
        $permintaan = $tahap->permintaan;
        $this->assertCanManageSchedule($permintaan, $actor);

        $tahap->update([
            'nama_tahapan' => trim((string) ($data['nama_tahapan'] ?? $tahap->nama_tahapan)),
            'deskripsi' => array_key_exists('deskripsi', $data) ? trim((string) $data['deskripsi']) : $tahap->deskripsi,
            'estimasi_mulai' => array_key_exists('estimasi_mulai', $data) ? $data['estimasi_mulai'] : $tahap->estimasi_mulai,
            'estimasi_selesai' => array_key_exists('estimasi_selesai', $data) ? $data['estimasi_selesai'] : $tahap->estimasi_selesai,
            'wajib_bukti' => ($actor->isAdmin() && array_key_exists('wajib_bukti', $data))
                ? (bool) $data['wajib_bukti']
                : $tahap->wajib_bukti,
            'bobot' => max(1, (int) ($data['bobot'] ?? $tahap->bobot)),
        ]);

        if ($tahap->parent_id !== null) {
            $this->syncParentAggregate($tahap->parent_id);
        }

        return $tahap->fresh(['lampiran', 'pelaksana', 'subTahapan']);
    }

    /**
     * Hapus step atau sub-step (khusus Admin sebelum permintaan selesai).
     *
     * @throws DomainRuleException
     */
    public function deleteStep(PermintaanTahapan $tahap, User $actor): void
    {
        if (! $actor->isAdmin()) {
            throw new DomainRuleException('Hanya Admin Diskominfo yang berhak menghapus tahapan pekerjaan.', 403);
        }

        $permintaan = $tahap->permintaan;
        if (in_array($permintaan->status, [Permintaan::STATUS_SELESAI, Permintaan::STATUS_DITOLAK], true)) {
            throw new DomainRuleException('Tahapan pada permintaan yang sudah ditutup tidak dapat dihapus.', 422);
        }

        $parentId = $tahap->parent_id;
        $tahap->delete();

        if ($parentId !== null) {
            $this->syncParentAggregate($parentId);
        }
    }

    /**
     * Ubah status step/sub-step beserta validasi wajib bukti penyelesaian (file + catatan).
     *
     * @throws DomainRuleException
     */
    public function updateStepStatus(
        PermintaanTahapan $tahap,
        User $actor,
        string $targetStatus,
        ?string $catatan = null,
        ?UploadedFile $buktiFile = null
    ): PermintaanTahapan {
        $permintaan = $tahap->permintaan;

        if (! $actor->isAdmin() && (! $actor->isDeveloper() || (int) $permintaan->developer_id !== (int) $actor->id)) {
            throw new DomainRuleException(
                'Hanya developer yang ditugaskan atau Admin yang berhak memperbarui progres tahapan.',
                403
            );
        }

        if ($permintaan->status !== Permintaan::STATUS_DIKERJAKAN) {
            throw new DomainRuleException(
                'Progres tahapan hanya dapat diperbarui ketika permintaan berstatus Dikerjakan.',
                422
            );
        }

        $targetStatus = strtolower(trim($targetStatus));
        if (! in_array($targetStatus, [
            PermintaanTahapan::STATUS_BELUM,
            PermintaanTahapan::STATUS_PROSES,
            PermintaanTahapan::STATUS_SELESAI,
            PermintaanTahapan::STATUS_DILEWATI,
        ], true)) {
            throw new DomainRuleException('Status tahapan tidak valid.', 422);
        }

        if ($targetStatus === PermintaanTahapan::STATUS_DILEWATI && ! $actor->isAdmin()) {
            throw new DomainRuleException('Hanya Admin Diskominfo yang dapat menandai tahapan sebagai Dilewati.', 403);
        }

        if (in_array($targetStatus, [PermintaanTahapan::STATUS_PROSES, PermintaanTahapan::STATUS_SELESAI], true)) {
            $this->assertSequentialOrder($tahap);
        }

        if ($targetStatus === PermintaanTahapan::STATUS_SELESAI && $tahap->subTahapan()->exists()) {
            $belumSub = $tahap->subTahapan()
                ->whereNotIn('status', [PermintaanTahapan::STATUS_SELESAI, PermintaanTahapan::STATUS_DILEWATI])
                ->count();
            if ($belumSub > 0) {
                throw new DomainRuleException(
                    "Step ini masih memiliki {$belumSub} sub-tahapan yang belum selesai.",
                    422
                );
            }
        }

        $catatanClean = trim((string) ($catatan ?? $tahap->catatan_hasil ?? ''));

        if ($targetStatus === PermintaanTahapan::STATUS_SELESAI && $tahap->wajib_bukti) {
            $errors = [];
            if ($catatanClean === '') {
                $errors['catatan_hasil'] = ['Catatan hasil penyelesaian tahapan wajib diisi.'];
            }
            if (! $buktiFile && ! $tahap->lampiran_id) {
                $errors['bukti'] = ['Berkas bukti penyelesaian (PDF, JPG, atau PNG) wajib diunggah untuk tahapan ini.'];
            }
            if (! empty($errors)) {
                throw new DomainRuleException(
                    'Tahapan ini mewajibkan catatan hasil dan unggahan berkas bukti penyelesaian.',
                    422,
                    $errors
                );
            }
        }

        return DB::transaction(function () use ($tahap, $permintaan, $actor, $targetStatus, $catatanClean, $buktiFile) {
            $lampiranId = $tahap->lampiran_id;

            if ($buktiFile instanceof UploadedFile) {
                $originalName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $buktiFile->getClientOriginalName());
                $storedPath = $buktiFile->store('lampiran', 'local');
                $lamp = Lampiran::create([
                    'permintaan_id' => $permintaan->id,
                    'nama_file' => substr((string) $originalName, 0, 255),
                    'path' => $storedPath,
                    'ukuran' => $buktiFile->getSize(),
                    'tipe' => $buktiFile->getMimeType() ?: 'application/octet-stream',
                ]);
                $lampiranId = $lamp->id;
            }

            $updates = [
                'status' => $targetStatus,
                'dikerjakan_oleh' => $actor->id,
                'catatan_hasil' => $catatanClean !== '' ? $catatanClean : $tahap->catatan_hasil,
                'lampiran_id' => $lampiranId,
            ];

            if ($targetStatus === PermintaanTahapan::STATUS_PROSES && ! $tahap->mulai_pada) {
                $updates['mulai_pada'] = now();
            }
            if ($targetStatus === PermintaanTahapan::STATUS_SELESAI) {
                if (! $tahap->mulai_pada) {
                    $updates['mulai_pada'] = now();
                }
                $updates['selesai_pada'] = now();
            } elseif ($targetStatus === PermintaanTahapan::STATUS_BELUM) {
                $updates['selesai_pada'] = null;
            }

            $tahap->update($updates);

            if ($tahap->parent_id !== null) {
                $this->syncParentAggregate($tahap->parent_id);
            }

            if ($targetStatus === PermintaanTahapan::STATUS_SELESAI) {
                RiwayatStatus::create([
                    'permintaan_id' => $permintaan->id,
                    'status_dari' => $permintaan->status,
                    'status_ke' => $permintaan->status,
                    'user_id' => $actor->id,
                    'catatan' => sprintf('[Tahap Selesai: %s] %s', $tahap->nama_tahapan, $catatanClean),
                    'waktu' => now(),
                ]);
                $permintaan->touch();
            }

            return $tahap->fresh(['lampiran', 'pelaksana', 'subTahapan']);
        });
    }

    /**
     * Sinkronkan status dan rentang jadwal Step Utama berdasarkan Sub-Step di bawahnya.
     */
    public function syncParentAggregate(int $parentId): void
    {
        $parent = PermintaanTahapan::with('subTahapan')->find($parentId);
        if (! $parent || $parent->subTahapan->isEmpty()) {
            return;
        }

        $children = $parent->subTahapan;
        $activeChildren = $children->where('status', '!=', PermintaanTahapan::STATUS_DILEWATI);

        $newStatus = PermintaanTahapan::STATUS_BELUM;
        if ($activeChildren->isEmpty() || $activeChildren->every(fn ($c) => $c->status === PermintaanTahapan::STATUS_SELESAI)) {
            $newStatus = PermintaanTahapan::STATUS_SELESAI;
        } elseif ($children->contains(fn ($c) => in_array($c->status, [PermintaanTahapan::STATUS_PROSES, PermintaanTahapan::STATUS_SELESAI], true))) {
            $newStatus = PermintaanTahapan::STATUS_PROSES;
        }

        $minStart = $children->pluck('estimasi_mulai')->filter()->min();
        $maxEnd = $children->pluck('estimasi_selesai')->filter()->max();

        $updates = [
            'status' => $newStatus,
            'estimasi_mulai' => $minStart ?: $parent->estimasi_mulai,
            'estimasi_selesai' => $maxEnd ?: $parent->estimasi_selesai,
        ];

        if ($newStatus === PermintaanTahapan::STATUS_PROSES && ! $parent->mulai_pada) {
            $updates['mulai_pada'] = now();
        }
        if ($newStatus === PermintaanTahapan::STATUS_SELESAI) {
            if (! $parent->mulai_pada) {
                $updates['mulai_pada'] = now();
            }
            $updates['selesai_pada'] = $parent->selesai_pada ?? now();
        } else {
            $updates['selesai_pada'] = null;
        }

        $parent->update($updates);
    }

    /**
     * Ambil satu tahap/sub-tahap paling awal yang belum selesai (urutan aktif saat ini).
     */
    public function getActiveLeafStep(Permintaan $permintaan): ?PermintaanTahapan
    {
        $parents = $permintaan->tahapan()->with('subTahapan')->get();
        foreach ($parents as $parent) {
            if ($parent->subTahapan->isNotEmpty()) {
                foreach ($parent->subTahapan as $sub) {
                    if (! $sub->isSelesaiAtauDilewati()) {
                        return $sub;
                    }
                }
            } elseif (! $parent->isSelesaiAtauDilewati()) {
                return $parent;
            }
        }

        return null;
    }

    /**
     * Pastikan developer tidak melompati step atau sub-step sebelumnya.
     *
     * @throws DomainRuleException
     */
    public function assertSequentialOrder(PermintaanTahapan $tahap): void
    {
        $parent = $tahap->parent_id ? $tahap->parent : $tahap;
        if (! $parent) {
            return;
        }

        $unfinishedPrevParent = PermintaanTahapan::where('permintaan_id', $tahap->permintaan_id)
            ->whereNull('parent_id')
            ->where(function ($q) use ($parent) {
                $q->where('urutan', '<', $parent->urutan)
                    ->orWhere(function ($q2) use ($parent) {
                        $q2->where('urutan', $parent->urutan)
                            ->where('id', '<', $parent->id);
                    });
            })
            ->whereNotIn('status', [PermintaanTahapan::STATUS_SELESAI, PermintaanTahapan::STATUS_DILEWATI])
            ->orderBy('urutan')
            ->first();

        if ($unfinishedPrevParent) {
            throw new DomainRuleException(
                "Tidak dapat melompati urutan. Selesaikan step \"{$unfinishedPrevParent->nama_tahapan}\" terlebih dahulu.",
                422,
                ['tahapan' => ['Tahapan harus dikerjakan secara berurutan.']]
            );
        }

        if ($tahap->parent_id !== null) {
            $unfinishedPrevSub = PermintaanTahapan::where('permintaan_id', $tahap->permintaan_id)
                ->where('parent_id', $tahap->parent_id)
                ->where(function ($q) use ($tahap) {
                    $q->where('urutan', '<', $tahap->urutan)
                        ->orWhere(function ($q2) use ($tahap) {
                            $q2->where('urutan', $tahap->urutan)
                                ->where('id', '<', $tahap->id);
                        });
                })
                ->whereNotIn('status', [PermintaanTahapan::STATUS_SELESAI, PermintaanTahapan::STATUS_DILEWATI])
                ->orderBy('urutan')
                ->first();

            if ($unfinishedPrevSub) {
                throw new DomainRuleException(
                    "Tidak dapat melompati urutan. Selesaikan sub-step \"{$unfinishedPrevSub->nama_tahapan}\" terlebih dahulu.",
                    422,
                    ['tahapan' => ['Sub-tahapan harus dikerjakan secara berurutan.']]
                );
            }
        }
    }

    private function assertCanManageSchedule(Permintaan $permintaan, User $actor): void
    {
        if (in_array($permintaan->status, [Permintaan::STATUS_SELESAI, Permintaan::STATUS_DITOLAK], true)) {
            throw new DomainRuleException('Tahapan pada permintaan yang sudah ditutup tidak dapat diubah.', 422);
        }

        if (! $actor->isAdmin()) {
            throw new DomainRuleException('Hanya Admin Diskominfo yang berhak menambah atau mengatur penjadwalan tahapan.', 403);
        }
    }
}
