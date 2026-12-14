<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\Permintaan;
use App\Models\PermintaanTahapan;
use App\Models\RiwayatStatus;
use App\Models\User;
use App\Services\PermintaanStatusService;
use App\Services\TahapanPermintaanService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PermintaanApiController extends Controller
{
    public function __construct(
        private readonly PermintaanStatusService $statusService,
        private readonly TahapanPermintaanService $tahapanService
    ) {}

    /**
     * GET /api/permintaan
     * Daftar permintaan sesuai hak akses; parameter opsional: status, prioritas, jenis, search, page, per_page.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(Permintaan::STATUS_LIST)],
            'prioritas' => ['nullable', 'string', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'jenis' => ['nullable', 'string', Rule::in(array_keys(Permintaan::JENIS_LABELS))],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $perPage = (int) ($validated['per_page'] ?? 10);

        $query = Permintaan::query()
            ->with(['perangkatDaerah', 'pemohon', 'developer', 'tahapan.subTahapan'])
            ->accessibleBy($user);

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['prioritas'])) {
            $query->where('prioritas', $validated['prioritas']);
        }

        if (! empty($validated['jenis'])) {
            $query->where('jenis', $validated['jenis']);
        }

        if (! empty($validated['search'])) {
            $keyword = trim($validated['search']);
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor', 'like', "%{$keyword}%")
                    ->orWhere('judul', 'like', "%{$keyword}%");
            });
        }

        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')->paginate($perPage);

        $items = collect($paginator->items())
            ->map(fn (Permintaan $item) => $this->transformSummary($item))
            ->values()
            ->all();

        return ApiResponse::success(
            $items,
            'Data permintaan berhasil diambil',
            200,
            [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ]
        );
    }

    /**
     * GET /api/permintaan/{id}
     * Detail permintaan beserta riwayat status dan lampiran.
     * Penting: 404 bila ID tidak ada; 403 bila milik perangkat daerah lain / bukan hak aksesnya.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $permintaan = Permintaan::with([
            'perangkatDaerah',
            'pemohon',
            'developer',
            'riwayatStatus.user',
            'lampiran',
            'tahapan.lampiran',
            'tahapan.pelaksana',
            'tahapan.subTahapan.lampiran',
            'tahapan.subTahapan.pelaksana',
        ])->find($id);

        if (! $permintaan) {
            return ApiResponse::error('Data permintaan tidak ditemukan.', 404);
        }

        if (Gate::forUser($request->user())->denies('view', $permintaan)) {
            return ApiResponse::error('Anda tidak berhak mengakses data permintaan ini.', 403);
        }

        return ApiResponse::success(
            $this->transformDetail($permintaan),
            'Detail permintaan berhasil diambil'
        );
    }

    /**
     * POST /api/permintaan (Endpoint nilai tambah)
     * Operator mengajukan permintaan baru lewat API.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        if (Gate::forUser($user)->denies('create', Permintaan::class)) {
            return ApiResponse::error('Hanya operator perangkat daerah yang dapat mengajukan permintaan baru.', 403);
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'jenis' => ['required', 'string', Rule::in(array_keys(Permintaan::JENIS_LABELS))],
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
            'jenis.required' => 'Jenis permintaan wajib dipilih.',
            'jenis.in' => 'Jenis permintaan harus salah satu dari aplikasi_baru, pengembangan_fitur, atau perbaikan_bug.',
            'deskripsi.required' => 'Deskripsi kebutuhan wajib diisi.',
            'target_tanggal.required' => 'Target tanggal wajib diisi.',
            'target_tanggal.after_or_equal' => 'Target tanggal tidak boleh sebelum hari ini.',
            'lampiran.max' => 'Maksimal 5 berkas lampiran.',
            'lampiran.*.mimes' => 'Lampiran hanya boleh berformat PDF, JPG, atau PNG.',
            'lampiran.*.mimetypes' => 'Tipe berkas tidak sah. Gunakan PDF, JPG, atau PNG.',
            'lampiran.*.max' => 'Ukuran setiap berkas lampiran maksimal 2 MB.',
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
                'catatan' => 'Permintaan diajukan melalui API/Mobile.',
                'waktu' => now(),
            ]);

            if ($request->hasFile('lampiran')) {
                $files = $request->file('lampiran');
                $files = is_array($files) ? $files : [$files];
                foreach ($files as $file) {
                    if ($file instanceof UploadedFile) {
                        $originalName = preg_replace('/[^A-Za-z0-9._\- ]/', '_', $file->getClientOriginalName());
                        $storedPath = $file->store('lampiran', 'local');
                        Lampiran::create([
                            'permintaan_id' => $item->id,
                            'nama_file' => substr((string) $originalName, 0, 255),
                            'path' => $storedPath,
                            'ukuran' => $file->getSize(),
                            'tipe' => $file->getMimeType() ?: 'application/octet-stream',
                        ]);
                    }
                }
            }

            return $item->load(['perangkatDaerah', 'pemohon', 'developer', 'riwayatStatus.user', 'lampiran']);
        });

        return ApiResponse::success(
            $this->transformDetail($permintaan),
            'Permintaan berhasil diajukan.',
            200
        );
    }

    /**
     * PATCH|POST /api/permintaan/{id}/status (Endpoint nilai tambah)
     * Mengubah status permintaan sesuai aturan state machine Bagian 3.2.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $permintaan = Permintaan::find($id);
        if (! $permintaan) {
            return ApiResponse::error('Data permintaan tidak ditemukan.', 404);
        }

        if (Gate::forUser($request->user())->denies('view', $permintaan)) {
            return ApiResponse::error('Anda tidak berhak mengakses permintaan ini.', 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'alasan_penolakan' => ['nullable', 'string', 'max:2000'],
            'catatan_penyelesaian' => ['nullable', 'string', 'max:2000'],
            'prioritas' => ['nullable', 'string', Rule::in(['rendah', 'sedang', 'tinggi'])],
            'developer_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $updated = $this->statusService->transition(
            $permintaan,
            $request->user(),
            $validated['status'],
            $validated
        );

        return ApiResponse::success(
            $this->transformDetail($updated),
            'Status permintaan berhasil diperbarui menjadi ' . $updated->status_label . '.'
        );
    }

    /**
     * POST /api/permintaan/{id}/progres (Endpoint nilai tambah)
     * Developer menambahkan catatan progres saat status Dikerjakan.
     */
    public function addProgres(Request $request, int $id): JsonResponse
    {
        $permintaan = Permintaan::find($id);
        if (! $permintaan) {
            return ApiResponse::error('Data permintaan tidak ditemukan.', 404);
        }

        $validated = $request->validate([
            'tahapan_id' => ['nullable', 'integer'],
            'catatan' => ['required', 'string', 'min:3', 'max:2000'],
        ], [
            'catatan.required' => 'Catatan progres wajib diisi.',
        ]);

        $this->statusService->addProgressNote(
            $permintaan,
            $request->user(),
            $validated['catatan'],
            isset($validated['tahapan_id']) ? (int) $validated['tahapan_id'] : null
        );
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

        return ApiResponse::success(
            $this->transformDetail($permintaan),
            'Catatan progres berhasil ditambahkan.'
        );
    }

    /**
     * POST /api/permintaan/{id}/tahapan
     * Menambahkan step utama atau sub-step penjadwalan pekerjaan.
     */
    public function storeTahapan(Request $request, int $id): JsonResponse
    {
        $permintaan = Permintaan::find($id);
        if (! $permintaan) {
            return ApiResponse::error('Data permintaan tidak ditemukan.', 404);
        }

        if (Gate::forUser($request->user())->denies('view', $permintaan)) {
            return ApiResponse::error('Anda tidak berhak mengakses permintaan ini.', 403);
        }

        $validated = $request->validate([
            'parent_id' => ['nullable', 'integer'],
            'nama_tahapan' => ['required', 'string', 'min:3', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'estimasi_mulai' => ['nullable', 'date'],
            'estimasi_selesai' => ['nullable', 'date', 'after_or_equal:estimasi_mulai'],
            'bobot' => ['nullable', 'integer', 'min:1', 'max:20'],
            'wajib_bukti' => ['nullable', 'boolean'],
        ]);

        $this->tahapanService->addStep($permintaan, $request->user(), $validated);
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

        return ApiResponse::success(
            $this->transformDetail($permintaan),
            'Tahapan penjadwalan berhasil ditambahkan.'
        );
    }

    /**
     * POST|PATCH /api/permintaan/{id}/tahapan/{tahapanId}
     * Memperbarui status step/sub-step dan mengunggah bukti penyelesaian (PDF/JPG/PNG).
     */
    public function updateTahapanStatus(Request $request, int $id, int $tahapanId): JsonResponse
    {
        $permintaan = Permintaan::find($id);
        if (! $permintaan) {
            return ApiResponse::error('Data permintaan tidak ditemukan.', 404);
        }

        if (Gate::forUser($request->user())->denies('view', $permintaan)) {
            return ApiResponse::error('Anda tidak berhak mengakses permintaan ini.', 403);
        }

        $tahapan = PermintaanTahapan::where('id', $tahapanId)
            ->where('permintaan_id', $permintaan->id)
            ->first();
        if (! $tahapan) {
            return ApiResponse::error('Tahapan tidak ditemukan.', 404);
        }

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
        ]);

        $this->tahapanService->updateStepStatus(
            $tahapan,
            $request->user(),
            $validated['status'],
            $validated['catatan_hasil'] ?? null,
            $request->file('bukti')
        );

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

        return ApiResponse::success(
            $this->transformDetail($permintaan),
            'Status tahapan berhasil diperbarui.'
        );
    }

    /**
     * GET /api/dashboard (Endpoint ringkasan untuk mobile Kepala Bidang / pengguna)
     */
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = Permintaan::query()->accessibleBy($user);

        $total = (clone $baseQuery)->count();
        $perStatus = [];
        foreach (Permintaan::STATUS_LIST as $st) {
            $perStatus[$st] = (clone $baseQuery)->where('status', $st)->count();
        }

        $perPrioritas = [
            'tinggi' => (clone $baseQuery)->where('prioritas', 'tinggi')->count(),
            'sedang' => (clone $baseQuery)->where('prioritas', 'sedang')->count(),
            'rendah' => (clone $baseQuery)->where('prioritas', 'rendah')->count(),
        ];

        return ApiResponse::success([
            'total' => $total,
            'per_status' => $perStatus,
            'per_prioritas' => $perPrioritas,
        ], 'Ringkasan dashboard berhasil diambil.');
    }

    /**
     * GET /api/developers (Daftar developer untuk penugasan Admin)
     */
    public function developers(): JsonResponse
    {
        $devs = User::where('peran', User::ROLE_DEVELOPER)
            ->orderBy('nama')
            ->get(['id', 'nama', 'username', 'email']);

        return ApiResponse::success($devs, 'Daftar developer berhasil diambil.');
    }

    /**
     * GET /api/lampiran-signed/{permintaan}/{lampiran}
     * Menyajikan berkas lampiran PDF/Gambar melalui URL bertanda tangan sementara (signed:relative).
     */
    public function streamSignedLampiran(Request $request, int $permintaanId, int $lampiranId): BinaryFileResponse|JsonResponse
    {
        $lampiran = Lampiran::where('id', $lampiranId)
            ->where('permintaan_id', $permintaanId)
            ->first();

        if (! $lampiran || ! Storage::disk('local')->exists($lampiran->path)) {
            return ApiResponse::error('Berkas lampiran tidak ditemukan.', 404);
        }

        $allowedInline = ['application/pdf', 'image/jpeg', 'image/png'];
        $disposition = (! $request->boolean('download') && in_array($lampiran->tipe, $allowedInline, true))
            ? 'inline'
            : 'attachment';

        $safeName = str_replace(['"', "\r", "\n"], '', $lampiran->nama_file);

        return response()->file(Storage::disk('local')->path($lampiran->path), [
            'Content-Type' => $lampiran->tipe,
            'Content-Disposition' => $disposition . '; filename="' . $safeName . '"',
            'X-Content-Type-Options' => 'nosniff',
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    /**
     * GET /api/lampiran-viewer/{permintaan}/{lampiran}
     * Halaman HTML ringan berbasis PDF.js agar WebView Android/iOS dapat merender halaman PDF secara inline.
     */
    public function viewSignedPdfHtml(int $permintaanId, int $lampiranId): Response|JsonResponse
    {
        $lampiran = Lampiran::where('id', $lampiranId)
            ->where('permintaan_id', $permintaanId)
            ->first();

        if (! $lampiran || ! Storage::disk('local')->exists($lampiran->path)) {
            return ApiResponse::error('Berkas lampiran tidak ditemukan.', 404);
        }

        $fileUrl = URL::temporarySignedRoute(
            'api.lampiran.signed',
            now()->addMinutes(60),
            ['permintaan' => $permintaanId, 'lampiran' => $lampiranId],
            false
        );

        return response()->view('permintaan.mobile-pdf-viewer', [
            'lampiran' => $lampiran,
            'fileUrl' => $fileUrl,
        ]);
    }

    private function transformSummary(Permintaan $item): array
    {
        $ringkasan = $item->ringkasan_tahapan;
        $jadwal = $item->status_jadwal;

        return [
            'id' => $item->id,
            'nomor' => $item->nomor,
            'judul' => $item->judul,
            'jenis' => $item->jenis,
            'jenis_label' => $item->jenis_label,
            'status' => $item->status,
            'status_label' => $item->status_label,
            'prioritas' => $item->prioritas,
            'prioritas_label' => $item->prioritas_label,
            'perangkat_daerah' => $item->perangkatDaerah?->nama,
            'perangkat_daerah_id' => $item->perangkat_daerah_id,
            'pemohon' => $item->pemohon?->nama,
            'developer' => $item->developer?->nama,
            'target_tanggal' => $item->target_tanggal?->format('Y-m-d'),
            'progres_persen' => $ringkasan['persen'],
            'tahapan_selesai' => $ringkasan['selesai'],
            'tahapan_total' => $ringkasan['total'],
            'status_jadwal' => $jadwal['kode'],
            'status_jadwal_label' => $jadwal['label'],
            'created_at' => $item->created_at?->timezone('Asia/Jakarta')->toIso8601String(),
            'updated_at' => $item->updated_at?->timezone('Asia/Jakarta')->toIso8601String(),
        ];
    }

    private function transformDetail(Permintaan $item): array
    {
        $transformLampiran = function ($l) use ($item) {
            return [
                'id' => $l->id,
                'nama_file' => $l->nama_file,
                'ukuran' => $l->ukuran,
                'ukuran_format' => $l->ukuran_format,
                'tipe' => $l->tipe,
                'preview_path' => URL::temporarySignedRoute(
                    'api.lampiran.signed',
                    now()->addMinutes(60),
                    ['permintaan' => $item->id, 'lampiran' => $l->id],
                    false
                ),
                'viewer_path' => URL::temporarySignedRoute(
                    'api.lampiran.viewer',
                    now()->addMinutes(60),
                    ['permintaan' => $item->id, 'lampiran' => $l->id],
                    false
                ),
            ];
        };

        $transformTahapan = function (PermintaanTahapan $t) use ($transformLampiran, &$transformTahapan) {
            $subs = $t->relationLoaded('subTahapan') ? $t->subTahapan : collect();
            $jadwal = $t->status_jadwal;

            return [
                'id' => $t->id,
                'parent_id' => $t->parent_id,
                'urutan' => $t->urutan,
                'nama_tahapan' => $t->nama_tahapan,
                'deskripsi' => $t->deskripsi,
                'status' => $t->status,
                'status_label' => $t->status_label,
                'wajib_bukti' => $t->wajib_bukti,
                'bobot' => $t->bobot,
                'progres_persen' => $t->progres_persen,
                'estimasi_mulai' => $t->estimasi_mulai?->format('Y-m-d'),
                'estimasi_selesai' => $t->estimasi_selesai?->format('Y-m-d'),
                'status_jadwal' => $jadwal['kode'],
                'status_jadwal_label' => $jadwal['label'],
                'catatan_hasil' => $t->catatan_hasil,
                'pelaksana' => $t->pelaksana?->nama,
                'bukti' => $t->lampiran ? $transformLampiran($t->lampiran) : null,
                'sub_tahapan' => $subs->map(fn (PermintaanTahapan $sub) => $transformTahapan($sub))->values()->all(),
            ];
        };

        return array_merge($this->transformSummary($item), [
            'deskripsi' => $item->deskripsi,
            'alasan_penolakan' => $item->alasan_penolakan,
            'catatan_penyelesaian' => $item->catatan_penyelesaian,
            'pemohon_detail' => $item->pemohon ? [
                'id' => $item->pemohon->id,
                'nama' => $item->pemohon->nama,
                'username' => $item->pemohon->username,
            ] : null,
            'developer_detail' => $item->developer ? [
                'id' => $item->developer->id,
                'nama' => $item->developer->nama,
                'username' => $item->developer->username,
            ] : null,
            'tahapan' => $item->tahapan->map(fn (PermintaanTahapan $t) => $transformTahapan($t))->values()->all(),
            'riwayat_status' => $item->riwayatStatus->map(fn (RiwayatStatus $r) => [
                'id' => $r->id,
                'status_dari' => $r->status_dari,
                'status_dari_label' => $r->status_dari_label,
                'status_ke' => $r->status_ke,
                'status_ke_label' => $r->status_ke_label,
                'catatan' => $r->catatan,
                'user_id' => $r->user_id,
                'oleh' => $r->user?->nama,
                'peran_pelaku' => $r->user?->peran_label,
                'waktu' => $r->waktu?->timezone('Asia/Jakarta')->toIso8601String(),
                'waktu_format' => $r->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
            ])->values()->all(),
            'lampiran' => $item->lampiran->map($transformLampiran)->values()->all(),
        ]);
    }
}
