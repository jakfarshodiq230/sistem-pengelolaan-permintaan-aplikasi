<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\PermintaanStatusService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PermintaanController extends Controller
{
    public function __construct(
        private readonly PermintaanStatusService $statusService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $perangkatDaerahList = $user->isAdmin() ? PerangkatDaerah::orderBy('nama')->get() : collect();

        return view('permintaan.index', compact('perangkatDaerahList', 'user'));
    }

    /**
     * Endpoint JSON Server-Side DataTables & Fetch API (hanya memuat per halaman LIMIT/OFFSET agar ringan di server).
     */
    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = Permintaan::query()
            ->with(['perangkatDaerah', 'pemohon', 'developer'])
            ->accessibleBy($user);

        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = clone $baseQuery;

        if ($request->filled('status') && in_array($request->string('status')->toString(), Permintaan::STATUS_LIST, true)) {
            $filteredQuery->where('status', $request->string('status')->toString());
        }

        if ($request->filled('prioritas') && in_array($request->string('prioritas')->toString(), ['rendah', 'sedang', 'tinggi'], true)) {
            $filteredQuery->where('prioritas', $request->string('prioritas')->toString());
        }

        if ($request->filled('jenis') && in_array($request->string('jenis')->toString(), ['aplikasi_baru', 'pengembangan_fitur', 'perbaikan_bug'], true)) {
            $filteredQuery->where('jenis', $request->string('jenis')->toString());
        }

        if ($user->isAdmin() && $request->filled('perangkat_daerah_id')) {
            $filteredQuery->where('perangkat_daerah_id', (int) $request->input('perangkat_daerah_id'));
        }

        $searchValue = trim((string) ($request->input('search.value') ?? $request->input('q') ?? ''));
        if ($searchValue !== '') {
            $filteredQuery->where(function ($q) use ($searchValue) {
                $q->where('nomor', 'like', "%{$searchValue}%")
                    ->orWhere('judul', 'like', "%{$searchValue}%")
                    ->orWhereHas('perangkatDaerah', fn ($opd) => $opd->where('nama', 'like', "%{$searchValue}%"))
                    ->orWhereHas('developer', fn ($dev) => $dev->where('nama', 'like', "%{$searchValue}%"));
            });
        }

        $recordsFiltered = (clone $filteredQuery)->count();

        // Pengurutan kolom server-side
        $sortableColumns = [
            0 => 'nomor',
            1 => 'judul',
            2 => 'perangkat_daerah_id',
            3 => 'prioritas',
            4 => 'status',
            5 => 'developer_id',
            6 => 'target_tanggal',
            7 => 'updated_at',
        ];
        $orderColIdx = $request->input('order.0.column');
        $start = max(0, (int) $request->input('start', 0));
        $length = min(100, max(1, (int) $request->input('length', 10)));

        if ($orderColIdx !== null && isset($sortableColumns[(int) $orderColIdx])) {
            $orderColumn = $sortableColumns[(int) $orderColIdx];
            $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
            $filteredQuery->orderBy($orderColumn, $orderDir)->orderByDesc('id');
        } else {
            $filteredQuery->orderByDesc('created_at')->orderByDesc('id');
        }

        $items = $filteredQuery
            ->skip($start)
            ->take($length)
            ->get();

        $rows = $items->map(function (Permintaan $item) use ($user) {
            return [
                'id' => $item->id,
                'nomor' => $item->nomor,
                'judul' => $item->judul,
                'jenis' => $item->jenis,
                'jenis_label' => $item->jenis_label,
                'perangkat_daerah' => $item->perangkatDaerah?->nama ?? '-',
                'prioritas' => $item->prioritas,
                'prioritas_label' => $item->prioritas_label,
                'prioritas_badge' => $item->prioritas_badge,
                'status' => $item->status,
                'status_label' => $item->status_label,
                'status_badge' => $item->status_badge,
                'developer' => $item->developer?->nama ?? '-',
                'target_tanggal' => $item->target_tanggal?->format('d/m/Y') ?? '-',
                'updated_at' => $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'detail_url' => route('permintaan.show', $item),
                'can_edit' => Gate::forUser($user)->allows('update', $item),
                'edit_url' => route('permintaan.edit', $item),
            ];
        })->values();

        if ($request->has('draw')) {
            return response()->json([
                'success' => true,
                'draw' => (int) $request->input('draw'),
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $rows,
            ]);
        }

        return ApiResponse::success($rows, 'Data tabel permintaan berhasil dimuat.', 200, [
            'start' => $start,
            'length' => $length,
            'total' => $recordsFiltered,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Permintaan::class);

        return view('permintaan.form', [
            'permintaan' => null,
            'isEdit' => false,
            'user' => $request->user()->load('perangkatDaerah'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Permintaan::class);
        $user = $request->user();

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'jenis' => ['required', Rule::in(array_keys(Permintaan::JENIS_LABELS))],
            'deskripsi' => ['required', 'string', 'min:10'],
            'target_tanggal' => ['required', 'date', 'after_or_equal:today'],
            'lampiran' => ['nullable', 'array', 'max:5'],
            'lampiran.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:2048',
            ],
        ], [
            'judul.required' => 'Judul permintaan wajib diisi.',
            'judul.min' => 'Judul permintaan minimal 5 karakter.',
            'jenis.required' => 'Jenis permintaan wajib dipilih.',
            'deskripsi.required' => 'Deskripsi kebutuhan wajib diisi.',
            'deskripsi.min' => 'Deskripsi kebutuhan minimal 10 karakter.',
            'target_tanggal.required' => 'Target waktu penyelesaian wajib diisi.',
            'target_tanggal.after_or_equal' => 'Target waktu tidak boleh sebelum hari ini.',
            'lampiran.max' => 'Maksimal 5 berkas lampiran.',
            'lampiran.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, atau PNG.',
            'lampiran.*.mimetypes' => 'Tipe MIME berkas tidak sah. Gunakan PDF, JPG, atau PNG asli.',
            'lampiran.*.max' => 'Ukuran setiap berkas lampiran maksimal 2 MB (2.048 KB).',
        ]);

        $permintaan = DB::transaction(function () use ($validated, $request, $user) {
            $item = Permintaan::create([
                'nomor' => Permintaan::generateNomor(),
                'judul' => $validated['judul'],
                'jenis' => $validated['jenis'],
                'deskripsi' => $validated['deskripsi'],
                'target_tanggal' => $validated['target_tanggal'],
                'status' => Permintaan::STATUS_DIAJUKAN,
                'perangkat_daerah_id' => $user->perangkat_daerah_id,
                'pemohon_id' => $user->id,
            ]);

            RiwayatStatus::create([
                'permintaan_id' => $item->id,
                'status_dari' => null,
                'status_ke' => Permintaan::STATUS_DIAJUKAN,
                'user_id' => $user->id,
                'catatan' => 'Permintaan baru diajukan oleh operator perangkat daerah.',
                'waktu' => now(),
            ]);

            if ($request->hasFile('lampiran')) {
                foreach ($request->file('lampiran') as $file) {
                    $this->simpanBerkasLampiran($item, $file);
                }
            }

            return $item;
        });

        return redirect()->route('permintaan.show', $permintaan)
            ->with('success', 'Permintaan ' . $permintaan->nomor . ' berhasil diajukan.');
    }

    public function show(Request $request, Permintaan $permintaan): View
    {
        Gate::authorize('view', $permintaan);

        $permintaan->load([
            'perangkatDaerah',
            'pemohon',
            'developer',
            'riwayatStatus.user',
            'lampiran',
            'tahapan.lampiran',
            'tahapan.pelaksana',
            'tahapan.subTahapan.lampiran',
            'tahapan.subTahapan.pelaksana',
        ]);

        $user = $request->user();
        $developers = $user->isAdmin()
            ? User::where('peran', User::ROLE_DEVELOPER)->orderBy('nama')->get()
            : collect();

        $ringkasanTahapan = $permintaan->ringkasan_tahapan;
        $statusJadwal = $permintaan->status_jadwal;
        $activeLeafStep = app(\App\Services\TahapanPermintaanService::class)->getActiveLeafStep($permintaan);

        return view('permintaan.show', compact(
            'permintaan',
            'user',
            'developers',
            'ringkasanTahapan',
            'statusJadwal',
            'activeLeafStep'
        ));
    }

    public function edit(Request $request, Permintaan $permintaan): View
    {
        Gate::authorize('update', $permintaan);
        $permintaan->load('lampiran');

        return view('permintaan.form', [
            'permintaan' => $permintaan,
            'isEdit' => true,
            'user' => $request->user()->load('perangkatDaerah'),
        ]);
    }

    public function update(Request $request, Permintaan $permintaan): RedirectResponse
    {
        Gate::authorize('update', $permintaan);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'jenis' => ['required', Rule::in(array_keys(Permintaan::JENIS_LABELS))],
            'deskripsi' => ['required', 'string', 'min:10'],
            'target_tanggal' => ['required', 'date'],
            'hapus_lampiran' => ['nullable', 'array'],
            'hapus_lampiran.*' => ['integer'],
            'lampiran' => ['nullable', 'array', 'max:5'],
            'lampiran.*' => [
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'mimetypes:application/pdf,image/jpeg,image/png',
                'max:2048',
            ],
        ], [
            'judul.required' => 'Judul permintaan wajib diisi.',
            'jenis.required' => 'Jenis permintaan wajib dipilih.',
            'deskripsi.required' => 'Deskripsi kebutuhan wajib diisi.',
            'target_tanggal.required' => 'Target waktu penyelesaian wajib diisi.',
            'lampiran.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, atau PNG.',
            'lampiran.*.mimetypes' => 'Tipe MIME berkas tidak sah. Gunakan PDF, JPG, atau PNG asli.',
            'lampiran.*.max' => 'Ukuran setiap berkas lampiran maksimal 2 MB (2.048 KB).',
        ]);

        DB::transaction(function () use ($validated, $request, $permintaan) {
            $permintaan->update([
                'judul' => $validated['judul'],
                'jenis' => $validated['jenis'],
                'deskripsi' => $validated['deskripsi'],
                'target_tanggal' => $validated['target_tanggal'],
            ]);

            if (! empty($validated['hapus_lampiran'])) {
                $lampiranHapus = $permintaan->lampiran()
                    ->whereIn('id', $validated['hapus_lampiran'])
                    ->get();

                foreach ($lampiranHapus as $l) {
                    Storage::disk('local')->delete($l->path);
                    $l->delete();
                }
            }

            if ($request->hasFile('lampiran')) {
                foreach ($request->file('lampiran') as $file) {
                    $this->simpanBerkasLampiran($permintaan, $file);
                }
            }
        });

        return redirect()->route('permintaan.show', $permintaan)
            ->with('success', 'Permintaan ' . $permintaan->nomor . ' berhasil diperbarui.');
    }

    public function destroy(Permintaan $permintaan): RedirectResponse
    {
        Gate::authorize('delete', $permintaan);

        $nomor = $permintaan->nomor;
        $permintaan->load('lampiran');

        DB::transaction(function () use ($permintaan) {
            foreach ($permintaan->lampiran as $l) {
                Storage::disk('local')->delete($l->path);
            }
            $permintaan->delete();
        });

        return redirect()->route('permintaan.index')
            ->with('success', 'Permintaan ' . $nomor . ' berhasil dihapus.');
    }

    public function updateStatus(Request $request, Permintaan $permintaan): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $permintaan);

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'alasan_penolakan' => ['nullable', 'string', 'max:2000'],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:2000'],
            'prioritas' => ['nullable', 'string', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'developer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $updated = $this->statusService->transition(
                $permintaan,
                $request->user(),
                $validated['status'],
                $validated
            );

            if ($request->expectsJson()) {
                return ApiResponse::success([
                    'id' => $updated->id,
                    'status' => $updated->status,
                    'status_label' => $updated->status_label,
                    'status_badge' => $updated->status_badge,
                    'prioritas_label' => $updated->prioritas_label,
                    'developer' => $updated->developer?->nama,
                ], 'Status permintaan berhasil diubah menjadi ' . $updated->status_label . '.');
            }

            return redirect()->route('permintaan.show', $permintaan)
                ->with('success', 'Status permintaan berhasil diubah menjadi ' . $updated->status_label . '.');
        } catch (DomainRuleException $e) {
            if ($request->expectsJson()) {
                return ApiResponse::error($e->getMessage(), $e->httpStatus, $e->errors ?: null);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function addProgres(Request $request, Permintaan $permintaan): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $permintaan);

        $validated = $request->validate([
            'tahapan_id' => ['nullable', 'integer'],
            'catatan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan progres wajib diisi.',
            'catatan.min' => 'Catatan progres minimal 3 karakter.',
        ]);

        try {
            $riwayat = $this->statusService->addProgressNote(
                $permintaan,
                $request->user(),
                $validated['catatan'],
                isset($validated['tahapan_id']) ? (int) $validated['tahapan_id'] : null
            );

            if ($request->expectsJson()) {
                return ApiResponse::success([
                    'id' => $riwayat->id,
                    'catatan' => \App\Support\HtmlSanitizer::clean($riwayat->catatan),
                    'oleh' => $request->user()->nama,
                    'waktu' => $riwayat->waktu->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
                ], 'Catatan progres berhasil disimpan.');
            }

            return redirect()->route('permintaan.show', $permintaan)
                ->with('success', 'Catatan progres berhasil ditambahkan.');
        } catch (DomainRuleException $e) {
            if ($request->expectsJson()) {
                return ApiResponse::error($e->getMessage(), $e->httpStatus, $e->errors ?: null);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function previewLampiran(Permintaan $permintaan, Lampiran $lampiran): BinaryFileResponse|StreamedResponse
    {
        Gate::authorize('view', $permintaan);

        if ((int) $lampiran->permintaan_id !== (int) $permintaan->id) {
            abort(404, 'Lampiran tidak ditemukan pada permintaan ini.');
        }

        if (! Storage::disk('local')->exists($lampiran->path)) {
            abort(404, 'Berkas fisik lampiran tidak ditemukan.');
        }

        $allowedInlineMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ];

        // Bila tipe di luar PDF/JPG/PNG, paksa unduh demi keamanan (anti-XSS)
        if (! in_array($lampiran->tipe, $allowedInlineMimes, true)) {
            return $this->downloadLampiran($permintaan, $lampiran);
        }

        $safeFilename = str_replace(['"', "\r", "\n"], '', $lampiran->nama_file);

        return response()->file(Storage::disk('local')->path($lampiran->path), [
            'Content-Type' => $lampiran->tipe,
            'Content-Disposition' => 'inline; filename="' . $safeFilename . '"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadLampiran(Permintaan $permintaan, Lampiran $lampiran): StreamedResponse
    {
        Gate::authorize('view', $permintaan);

        if ((int) $lampiran->permintaan_id !== (int) $permintaan->id) {
            abort(404, 'Lampiran tidak ditemukan pada permintaan ini.');
        }

        if (! Storage::disk('local')->exists($lampiran->path)) {
            abort(404, 'Berkas fisik lampiran tidak ditemukan.');
        }

        return Storage::disk('local')->download(
            $lampiran->path,
            $lampiran->nama_file,
            [
                'Content-Type' => $lampiran->tipe,
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    private function simpanBerkasLampiran(Permintaan $permintaan, UploadedFile $file): Lampiran
    {
        // Sanitasi nama file tampilan & simpan dengan nama acak aman di storage/app/private/lampiran
        $originalName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $file->getClientOriginalName());
        $storedPath = $file->store('lampiran', 'local');

        return Lampiran::create([
            'permintaan_id' => $permintaan->id,
            'nama_file' => substr((string) $originalName, 0, 255),
            'path' => $storedPath,
            'ukuran' => $file->getSize(),
            'tipe' => $file->getMimeType() ?: 'application/octet-stream',
        ]);
    }
}
