<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PermintaanStatusService
{
    /**
     * Peta perpindahan status yang diizinkan sesuai Bagian 3.2.
     */
    public const ALLOWED_TRANSITIONS = [
        Permintaan::STATUS_DIAJUKAN => [
            Permintaan::STATUS_DIVERIFIKASI,
            Permintaan::STATUS_DITOLAK,
        ],
        Permintaan::STATUS_DIVERIFIKASI => [
            Permintaan::STATUS_DISETUJUI,
        ],
        Permintaan::STATUS_DISETUJUI => [
            Permintaan::STATUS_DIKERJAKAN,
        ],
        Permintaan::STATUS_DIKERJAKAN => [
            Permintaan::STATUS_SELESAI,
        ],
        Permintaan::STATUS_DITOLAK => [],
        Permintaan::STATUS_SELESAI => [],
    ];

    /**
     * Ubah status permintaan dengan penegakan aturan bisnis & RBAC di server.
     *
     * @throws DomainRuleException
     */
    public function transition(Permintaan $permintaan, User $actor, string $targetStatus, array $payload = []): Permintaan
    {
        $currentStatus = $permintaan->status;
        $targetStatus = strtolower(trim($targetStatus));

        if (! in_array($targetStatus, Permintaan::STATUS_LIST, true)) {
            throw new DomainRuleException(
                'Status tujuan tidak dikenal oleh sistem.',
                422,
                ['status' => ['Status tidak valid.']]
            );
        }

        $allowedTargets = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];
        if (! in_array($targetStatus, $allowedTargets, true)) {
            throw new DomainRuleException(
                sprintf(
                    'Perpindahan status dari "%s" ke "%s" tidak diizinkan oleh aturan sistem.',
                    Permintaan::STATUS_LABELS[$currentStatus] ?? $currentStatus,
                    Permintaan::STATUS_LABELS[$targetStatus] ?? $targetStatus
                ),
                422,
                ['status' => ['Transisi status tidak diizinkan.']]
            );
        }

        // Validasi pelaku (RBAC) dan syarat wajib per transisi (Bagian 3.2)
        $catatan = isset($payload['catatan']) ? trim((string) $payload['catatan']) : '';

        switch ($targetStatus) {
            case Permintaan::STATUS_DIVERIFIKASI:
                if (! $actor->isAdmin()) {
                    throw new DomainRuleException('Hanya Admin Diskominfo yang berhak memverifikasi permintaan.', 403);
                }
                $catatan = $catatan !== '' ? $catatan : 'Permintaan telah diverifikasi oleh Admin Diskominfo.';
                break;

            case Permintaan::STATUS_DITOLAK:
                if (! $actor->isAdmin()) {
                    throw new DomainRuleException('Hanya Admin Diskominfo yang berhak menolak permintaan.', 403);
                }
                $alasan = trim((string) ($payload['alasan_penolakan'] ?? $catatan));
                if ($alasan === '') {
                    throw new DomainRuleException(
                        'Alasan penolakan wajib diisi saat menolak permintaan.',
                        422,
                        ['alasan_penolakan' => ['Alasan penolakan wajib diisi.']]
                    );
                }
                $catatan = $alasan;
                break;

            case Permintaan::STATUS_DISETUJUI:
                if (! $actor->isAdmin()) {
                    throw new DomainRuleException('Hanya Admin Diskominfo yang berhak menyetujui dan menugaskan developer.', 403);
                }
                $prioritas = $payload['prioritas'] ?? $permintaan->prioritas;
                $developerId = $payload['developer_id'] ?? $permintaan->developer_id;

                $fieldErrors = [];
                if (! in_array($prioritas, ['rendah', 'sedang', 'tinggi'], true)) {
                    $fieldErrors['prioritas'] = ['Prioritas (Rendah / Sedang / Tinggi) wajib ditetapkan sebelum disetujui.'];
                }

                $developer = $developerId ? User::where('id', $developerId)->where('peran', User::ROLE_DEVELOPER)->first() : null;
                if (! $developer) {
                    $fieldErrors['developer_id'] = ['Developer yang ditugaskan wajib dipilih dari daftar akun berperan Developer.'];
                }

                if (! empty($fieldErrors)) {
                    throw new DomainRuleException(
                        'Prioritas dan developer wajib ditetapkan untuk menyetujui permintaan.',
                        422,
                        $fieldErrors
                    );
                }

                if ($catatan === '') {
                    $catatan = sprintf(
                        'Permintaan disetujui dengan prioritas %s dan ditugaskan kepada %s.',
                        ucfirst($prioritas),
                        $developer->nama
                    );
                }
                break;

            case Permintaan::STATUS_DIKERJAKAN:
                if (! $actor->isDeveloper() || (int) $permintaan->developer_id !== (int) $actor->id) {
                    throw new DomainRuleException(
                        'Hanya developer yang ditugaskan pada permintaan ini yang berhak memulai pengerjaan.',
                        403
                    );
                }
                $catatan = $catatan !== '' ? $catatan : 'Developer mulai mengerjakan permintaan.';
                break;

            case Permintaan::STATUS_SELESAI:
                if (! $actor->isDeveloper() || (int) $permintaan->developer_id !== (int) $actor->id) {
                    throw new DomainRuleException(
                        'Hanya developer yang ditugaskan pada permintaan ini yang berhak menyelesaikan pekerjaan.',
                        403
                    );
                }
                $catatanSelesai = trim((string) ($payload['catatan_penyelesaian'] ?? $catatan));
                if ($catatanSelesai === '') {
                    throw new DomainRuleException(
                        'Catatan penyelesaian wajib diisi saat menandai permintaan Selesai.',
                        422,
                        ['catatan_penyelesaian' => ['Catatan penyelesaian wajib diisi.']]
                    );
                }
                $ringkasan = $permintaan->ringkasan_tahapan;
                if ($ringkasan['total'] > 0 && $ringkasan['belum'] > 0) {
                    throw new DomainRuleException(
                        "Masih ada {$ringkasan['belum']} dari {$ringkasan['total']} tahapan/sub-tahapan pekerjaan yang belum diselesaikan.",
                        422,
                        ['tahapan' => ['Seluruh tahapan dan bukti penyelesaian wajib diselesaikan terlebih dahulu.']]
                    );
                }
                $catatan = $catatanSelesai;
                break;
        }

        return DB::transaction(function () use ($permintaan, $actor, $currentStatus, $targetStatus, $payload, $catatan) {
            $updates = ['status' => $targetStatus];

            if ($targetStatus === Permintaan::STATUS_DITOLAK) {
                $updates['alasan_penolakan'] = $catatan;
            }

            if ($targetStatus === Permintaan::STATUS_DISETUJUI) {
                $updates['prioritas'] = $payload['prioritas'] ?? $permintaan->prioritas;
                $updates['developer_id'] = (int) ($payload['developer_id'] ?? $permintaan->developer_id);
            }

            if ($targetStatus === Permintaan::STATUS_SELESAI) {
                $updates['catatan_penyelesaian'] = $catatan;
            }

            $permintaan->update($updates);

            if ($targetStatus === Permintaan::STATUS_DISETUJUI) {
                app(TahapanPermintaanService::class)->generateFromTemplate($permintaan);
            }

            RiwayatStatus::create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => $currentStatus,
                'status_ke' => $targetStatus,
                'user_id' => $actor->id,
                'catatan' => $catatan,
                'waktu' => now(),
            ]);

            return $permintaan->fresh([
                'perangkatDaerah',
                'pemohon',
                'developer',
                'riwayatStatus.user',
                'lampiran',
                'tahapan.subTahapan.lampiran',
                'tahapan.lampiran',
            ]);
        });
    }

    /**
     * Tambahkan catatan progres oleh developer yang sedang mengerjakan permintaan.
     *
     * @throws DomainRuleException
     */
    public function addProgressNote(Permintaan $permintaan, User $actor, string $catatan, ?int $tahapanId = null): RiwayatStatus
    {
        if (! $actor->isDeveloper() || (int) $permintaan->developer_id !== (int) $actor->id) {
            throw new DomainRuleException(
                'Hanya developer yang ditugaskan yang dapat menambahkan catatan progres.',
                403
            );
        }

        if ($permintaan->status !== Permintaan::STATUS_DIKERJAKAN) {
            throw new DomainRuleException(
                'Catatan progres hanya dapat ditambahkan ketika permintaan berstatus Dikerjakan.',
                422,
                ['catatan' => ['Permintaan belum atau sudah tidak dalam status Dikerjakan.']]
            );
        }

        $catatan = trim($catatan);
        if ($catatan === '') {
            throw new DomainRuleException(
                'Isi catatan progres tidak boleh kosong.',
                422,
                ['catatan' => ['Catatan progres wajib diisi.']]
            );
        }

        $prefix = '[Progres] ';
        $tahapanService = app(TahapanPermintaanService::class);
        $activeStep = $tahapanService->getActiveLeafStep($permintaan);

        if ($permintaan->semuaTahapan()->exists()) {
            $targetStep = $tahapanId
                ? \App\Models\PermintaanTahapan::with('parent')
                    ->where('id', $tahapanId)
                    ->where('permintaan_id', $permintaan->id)
                    ->first()
                : $activeStep;

            if (! $targetStep) {
                throw new DomainRuleException(
                    'Pilih step atau sub-step yang sedang dikerjakan.',
                    422,
                    ['tahapan_id' => ['Tahap pekerjaan wajib dipilih.']]
                );
            }

            if ($targetStep->subTahapan()->exists()) {
                throw new DomainRuleException(
                    'Pilih sub-step pekerjaan di bawah "' . $targetStep->nama_tahapan . '".',
                    422,
                    ['tahapan_id' => ['Pilih sub-step yang spesifik.']]
                );
            }

            // Pastikan tidak mencatat progres pada step masa depan yang melompati urutan
            $tahapanService->assertSequentialOrder($targetStep);

            $stepLabel = $targetStep->parent
                ? "Step {$targetStep->parent->urutan}.{$targetStep->urutan}: {$targetStep->nama_tahapan}"
                : "Step {$targetStep->urutan}: {$targetStep->nama_tahapan}";
            $prefix = "[Progres · {$stepLabel}] ";
        }

        return DB::transaction(function () use ($permintaan, $actor, $catatan, $prefix) {
            $permintaan->touch();

            return RiwayatStatus::create([
                'permintaan_id' => $permintaan->id,
                'status_dari' => Permintaan::STATUS_DIKERJAKAN,
                'status_ke' => Permintaan::STATUS_DIKERJAKAN,
                'user_id' => $actor->id,
                'catatan' => $prefix . $catatan,
                'waktu' => now(),
            ]);
        });
    }
}
