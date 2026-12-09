<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserMasterController extends Controller
{
    public function index(): View
    {
        $users = User::with('perangkatDaerah')
            ->orderBy('peran')
            ->orderBy('nama')
            ->get();

        $perangkatDaerahList = PerangkatDaerah::orderBy('nama')->get();

        return view('master.users', compact('users', 'perangkatDaerahList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash:ascii', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'peran' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_DEVELOPER, User::ROLE_OPERATOR])],
            'perangkat_daerah_id' => [
                Rule::requiredIf(fn () => $request->input('peran') === User::ROLE_OPERATOR),
                'nullable',
                'exists:perangkat_daerah,id',
            ],
        ], [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah dipakai pengguna lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih untuk peran Operator.',
        ]);

        User::create([
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'peran' => $validated['peran'],
            'perangkat_daerah_id' => $validated['perangkat_daerah_id'] ?? null,
        ]);

        return redirect()->route('master.users.index')
            ->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'peran' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_DEVELOPER, User::ROLE_OPERATOR])],
            'perangkat_daerah_id' => [
                Rule::requiredIf(fn () => $request->input('peran') === User::ROLE_OPERATOR),
                'nullable',
                'exists:perangkat_daerah,id',
            ],
        ], [
            'perangkat_daerah_id.required' => 'Perangkat daerah wajib dipilih untuk peran Operator.',
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'peran' => $validated['peran'],
            'perangkat_daerah_id' => $validated['perangkat_daerah_id'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return redirect()->route('master.users.index')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ((int) $request->user()->id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        if (
            $user->permintaanDiajukan()->exists()
            || $user->permintaanDitugaskan()->exists()
            || $user->riwayatStatus()->exists()
        ) {
            return back()->with('error', 'Pengguna tidak dapat dihapus karena telah tercatat pada data permintaan atau riwayat status.');
        }

        $user->tokens()->delete();
        $user->delete();

        return redirect()->route('master.users.index')
            ->with('success', 'Akun pengguna berhasil dihapus.');
    }
}
