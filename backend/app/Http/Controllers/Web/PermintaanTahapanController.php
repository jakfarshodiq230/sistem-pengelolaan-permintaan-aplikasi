<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use App\Models\PermintaanTahapan;
use App\Services\TahapanPermintaanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PermintaanTahapanController extends Controller
{
    public function __construct(
        private readonly TahapanPermintaanService $tahapanService
    ) {}

    public function store(Request $request, Permintaan $permintaan): RedirectResponse
    {
        Gate::authorize('view', $permintaan);

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'nama_tahapan' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'estimasi_mulai' => ['nullable', 'date'],
            'estimasi_selesai' => ['nullable', 'date', 'after_or_equal:estimasi_mulai'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:20'],
        ], [
            'nama_tahapan.required' => 'Nama tahapan atau sub-pekerjaan wajib diisi.',
            'estimasi_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        try {
            $this->tahapanService->addStep($permintaan, $request->user(), [
                ...$validated,
                'wajib_bukti' => $request->has('wajib_bukti') ? $request->boolean('wajib_bukti') : true,
            ]);

            return redirect()
                ->route('permintaan.show', $permintaan)
                ->with('success', 'Tahapan / sub-tahapan penjadwalan berhasil ditambahkan.');
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateSchedule(Request $request, Permintaan $permintaan, PermintaanTahapan $tahapan): RedirectResponse
    {
        Gate::authorize('view', $permintaan);
        abort_if((int) $tahapan->permintaan_id !== (int) $permintaan->id, 404);

        $validated = $request->validate([
            'nama_tahapan' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'estimasi_mulai' => ['nullable', 'date'],
            'estimasi_selesai' => ['nullable', 'date', 'after_or_equal:estimasi_mulai'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        try {
            $payload = $validated;
            if ($request->user()->isAdmin()) {
                $payload['wajib_bukti'] = $request->boolean('wajib_bukti');
            }
            $this->tahapanService->updateStepSchedule($tahapan, $request->user(), $payload);

            return redirect()
                ->route('permintaan.show', $permintaan)
                ->with('success', 'Penjadwalan tahapan berhasil diperbarui.');
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Permintaan $permintaan, PermintaanTahapan $tahapan): RedirectResponse
    {
        Gate::authorize('view', $permintaan);
        abort_if((int) $tahapan->permintaan_id !== (int) $permintaan->id, 404);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'catatan_hasil' => ['nullable', 'string', 'max:2000'],
            'bukti' => [
                'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:2048',
            ],
        ], [
            'bukti.mimes' => 'Bukti penyelesaian hanya boleh berformat PDF, JPG, atau PNG.',
            'bukti.max' => 'Ukuran berkas bukti maksimal 2 MB.',
        ]);

        try {
            $this->tahapanService->updateStepStatus(
                $tahapan,
                $request->user(),
                $validated['status'],
                $validated['catatan_hasil'] ?? null,
                $request->file('bukti')
            );

            return redirect()
                ->route('permintaan.show', $permintaan)
                ->with('success', 'Progres tahapan "' . $tahapan->nama_tahapan . '" berhasil diperbarui.');
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, Permintaan $permintaan, PermintaanTahapan $tahapan): RedirectResponse
    {
        Gate::authorize('view', $permintaan);
        abort_if((int) $tahapan->permintaan_id !== (int) $permintaan->id, 404);

        try {
            $this->tahapanService->deleteStep($tahapan, $request->user());
            return redirect()
                ->route('permintaan.show', $permintaan)
                ->with('success', 'Tahapan berhasil dihapus.');
        } catch (DomainRuleException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
