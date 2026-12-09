<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthApiController extends Controller
{
    /**
     * POST /api/login
     * Menerima username (atau email) dan password; mengembalikan token Bearer dan data pengguna.
     */
    public function login(Request $request): JsonResponse
    {
        $identifier = $request->input('username')
            ?? $request->input('email')
            ?? $request->input('login');

        $validator = Validator::make(
            [
                'username' => $identifier,
                'password' => $request->input('password'),
            ],
            [
                'username' => ['required', 'string'],
                'password' => ['required', 'string'],
            ],
            [
                'username.required' => 'Username atau email wajib diisi.',
                'password.required' => 'Password wajib diisi.',
            ]
        );

        if ($validator->fails()) {
            return ApiResponse::error(
                'Validasi input gagal.',
                422,
                $validator->errors()->toArray()
            );
        }

        $user = User::with('perangkatDaerah')
            ->where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            return ApiResponse::error('Login gagal. Username/email atau password salah.', 401);
        }

        $deviceName = substr((string) ($request->input('device_name') ?: $request->userAgent() ?: 'api-client'), 0, 100);
        $plainTextToken = $user->createToken($deviceName)->plainTextToken;

        return ApiResponse::success(
            [
                'token' => $plainTextToken,
                'access_token' => $plainTextToken,
                'token_type' => 'Bearer',
                'user' => $this->transformUser($user),
            ],
            'Login berhasil.'
        );
    }

    /**
     * POST /api/logout
     * Mencabut token Bearer yang sedang dipakai.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();
        if ($token) {
            $token->delete();
        }

        return ApiResponse::success(null, 'Logout berhasil. Token telah dicabut.');
    }

    /**
     * GET /api/me
     * Mengembalikan data pengguna yang sedang login.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('perangkatDaerah');

        return ApiResponse::success(
            $this->transformUser($user),
            'Data pengguna berhasil diambil.'
        );
    }

    private function transformUser(User $user): array
    {
        return [
            'id' => $user->id,
            'nama' => $user->nama,
            'username' => $user->username,
            'email' => $user->email,
            'peran' => $user->peran,
            'peran_label' => $user->peran_label,
            'perangkat_daerah_id' => $user->perangkat_daerah_id,
            'perangkat_daerah' => $user->perangkatDaerah?->nama,
            'perangkat_daerah_kode' => $user->perangkatDaerah?->kode,
        ];
    }
}
