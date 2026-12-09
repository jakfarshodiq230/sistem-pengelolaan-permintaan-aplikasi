<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PerangkatDaerahController extends Controller
{
    public function index(): View
    {
        $items = PerangkatDaerah::withCount(['users', 'permintaan'])
            ->orderBy('jenis')
            ->orderBy('nama')
            ->get();

        return view('master.perangkat-daerah', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:perangkat_daerah,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['dinas', 'badan', 'kecamatan'])],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
        ], [
            'kode.required' => 'Kode perangkat daerah wajib diisi.',
            'kode.unique' => 'Kode perangkat daerah sudah terdaftar.',
            'nama.required' => 'Nama perangkat daerah wajib diisi.',
            'jenis.required' => 'Jenis perangkat daerah wajib dipilih.',
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        PerangkatDaerah::create($validated);

        return redirect()->route('master.perangkat-daerah.index')
            ->with('success', 'Data perangkat daerah berhasil ditambahkan.');
    }

    public function update(Request $request, PerangkatDaerah $perangkatDaerah): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('perangkat_daerah', 'kode')->ignore($perangkatDaerah->id)],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['dinas', 'badan', 'kecamatan'])],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
        ], [
            'kode.required' => 'Kode perangkat daerah wajib diisi.',
            'kode.unique' => 'Kode perangkat daerah sudah dipakai entitas lain.',
            'nama.required' => 'Nama perangkat daerah wajib diisi.',
            'jenis.required' => 'Jenis perangkat daerah wajib dipilih.',
        ]);

        $validated['kode'] = strtoupper(trim($validated['kode']));
        $perangkatDaerah->update($validated);

        return redirect()->route('master.perangkat-daerah.index')
            ->with('success', 'Data perangkat daerah berhasil diperbarui.');
    }

    public function destroy(PerangkatDaerah $perangkatDaerah): RedirectResponse
    {
        if ($perangkatDaerah->users()->exists() || $perangkatDaerah->permintaan()->exists()) {
            return back()->with('error', 'Perangkat daerah tidak dapat dihapus karena masih memiliki pengguna atau data permintaan terkait.');
        }

        $perangkatDaerah->delete();

        return redirect()->route('master.perangkat-daerah.index')
            ->with('success', 'Data perangkat daerah berhasil dihapus.');
    }
}
