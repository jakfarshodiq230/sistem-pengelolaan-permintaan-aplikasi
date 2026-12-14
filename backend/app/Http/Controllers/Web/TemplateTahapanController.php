<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use App\Models\TemplateTahapan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TemplateTahapanController extends Controller
{
    public function index(Request $request): View
    {
        $selectedJenis = (string) $request->query('jenis', 'aplikasi_baru');
        if (! array_key_exists($selectedJenis, Permintaan::JENIS_LABELS)) {
            $selectedJenis = 'aplikasi_baru';
        }

        $templates = TemplateTahapan::where('jenis', $selectedJenis)
            ->whereNull('parent_id')
            ->with('subTahapan')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        return view('master.template-tahapan', [
            'selectedJenis' => $selectedJenis,
            'jenisLabels' => Permintaan::JENIS_LABELS,
            'templates' => $templates,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'string', Rule::in(array_keys(Permintaan::JENIS_LABELS))],
            'parent_id' => ['nullable', 'integer', 'exists:template_tahapan,id'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'nama_tahapan' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi_panduan' => ['nullable', 'string', 'max:1000'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:20'],
            'wajib_bukti' => ['nullable', 'boolean'],
        ]);

        $parentId = ! empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        $nextUrutan = (int) TemplateTahapan::where('jenis', $validated['jenis'])
            ->where('parent_id', $parentId)
            ->max('urutan') + 1;

        TemplateTahapan::create([
            'jenis' => $validated['jenis'],
            'parent_id' => $parentId,
            'urutan' => $validated['urutan'] ?? $nextUrutan,
            'nama_tahapan' => trim($validated['nama_tahapan']),
            'deskripsi_panduan' => $validated['deskripsi_panduan'] ?? null,
            'bobot' => $validated['bobot'] ?? 1,
            'wajib_bukti' => $request->boolean('wajib_bukti', true),
            'aktif' => true,
        ]);

        return redirect()
            ->route('master.template-tahapan.index', ['jenis' => $validated['jenis']])
            ->with('success', 'Template tahapan berhasil ditambahkan.');
    }

    public function update(Request $request, TemplateTahapan $templateTahapan): RedirectResponse
    {
        $validated = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'nama_tahapan' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi_panduan' => ['nullable', 'string', 'max:1000'],
            'bobot' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $templateTahapan->update([
            'urutan' => (int) $validated['urutan'],
            'nama_tahapan' => trim($validated['nama_tahapan']),
            'deskripsi_panduan' => $validated['deskripsi_panduan'] ?? null,
            'bobot' => (int) $validated['bobot'],
            'wajib_bukti' => $request->boolean('wajib_bukti'),
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()
            ->route('master.template-tahapan.index', ['jenis' => $templateTahapan->jenis])
            ->with('success', 'Template tahapan berhasil diperbarui.');
    }

    public function destroy(TemplateTahapan $templateTahapan): RedirectResponse
    {
        $jenis = $templateTahapan->jenis;
        $templateTahapan->delete();

        return redirect()
            ->route('master.template-tahapan.index', ['jenis' => $jenis])
            ->with('success', 'Template tahapan berhasil dihapus.');
    }
}
