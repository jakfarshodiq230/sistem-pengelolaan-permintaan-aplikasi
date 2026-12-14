<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('perangkatDaerah');
        $baseQuery = Permintaan::query()->accessibleBy($user);

        $totalPermintaan = (clone $baseQuery)->count();

        // Hitung per status (6 status)
        $rawStatusCounts = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $statusCounts = [];
        foreach (Permintaan::STATUS_LIST as $st) {
            $statusCounts[$st] = (int) ($rawStatusCounts[$st] ?? 0);
        }

        // Hitung per jenis permintaan (untuk semua peran)
        $rawJenisCounts = (clone $baseQuery)
            ->select('jenis', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('jenis')
            ->pluck('jumlah', 'jenis');

        $jenisCounts = [
            'aplikasi_baru' => (int) ($rawJenisCounts['aplikasi_baru'] ?? 0),
            'pengembangan_fitur' => (int) ($rawJenisCounts['pengembangan_fitur'] ?? 0),
            'perbaikan_bug' => (int) ($rawJenisCounts['perbaikan_bug'] ?? 0),
        ];

        // Hitung per prioritas (untuk semua peran sesuai scope)
        $rawPrioritas = (clone $baseQuery)
            ->select('prioritas', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('prioritas')
            ->get();

        $prioritasCounts = [
            'tinggi' => (int) ($rawPrioritas->firstWhere('prioritas', 'tinggi')->jumlah ?? 0),
            'sedang' => (int) ($rawPrioritas->firstWhere('prioritas', 'sedang')->jumlah ?? 0),
            'rendah' => (int) ($rawPrioritas->firstWhere('prioritas', 'rendah')->jumlah ?? 0),
            'belum' => (int) ($rawPrioritas->whereNull('prioritas')->sum('jumlah')),
        ];

        // Metrik KPI ringkas yang mudah dipahami
        $kpiAntrean = $statusCounts['diajukan'] + $statusCounts['diverifikasi'];
        $kpiDiproses = $statusCounts['disetujui'] + $statusCounts['dikerjakan'];
        $kpiSelesai = $statusCounts['selesai'];
        $kpiDitolak = $statusCounts['ditolak'];
        $rasioSelesai = $totalPermintaan > 0 ? round(($kpiSelesai / $totalPermintaan) * 100) : 0;

        // Statistik khusus Admin Diskominfo (Bagian 3.4: per perangkat daerah & beban developer)
        $perOpd = collect();
        $bebanDeveloper = collect();

        if ($user->isAdmin()) {
            $perOpd = PerangkatDaerah::query()
                ->withCount('permintaan')
                ->orderByDesc('permintaan_count')
                ->orderBy('nama')
                ->get();

            $bebanDeveloper = User::where('peran', User::ROLE_DEVELOPER)
                ->withCount([
                    'permintaanDitugaskan as total_tugas',
                    'permintaanDitugaskan as tugas_disetujui' => fn ($q) => $q->where('status', Permintaan::STATUS_DISETUJUI),
                    'permintaanDitugaskan as tugas_dikerjakan' => fn ($q) => $q->where('status', Permintaan::STATUS_DIKERJAKAN),
                    'permintaanDitugaskan as tugas_aktif' => fn ($q) => $q->whereIn('status', [
                        Permintaan::STATUS_DISETUJUI,
                        Permintaan::STATUS_DIKERJAKAN,
                    ]),
                    'permintaanDitugaskan as tugas_selesai' => fn ($q) => $q->where('status', Permintaan::STATUS_SELESAI),
                ])
                ->orderBy('nama')
                ->get();
        }

        $terbaru = (clone $baseQuery)
            ->with(['perangkatDaerah', 'developer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'totalPermintaan',
            'statusCounts',
            'jenisCounts',
            'prioritasCounts',
            'kpiAntrean',
            'kpiDiproses',
            'kpiSelesai',
            'kpiDitolak',
            'rasioSelesai',
            'perOpd',
            'bebanDeveloper',
            'terbaru'
        ));
    }

    /**
     * Unduh berkas APK Android rilis resmi dari folder /release atau penyimpanan hosting.
     */
    public function downloadApk(): BinaryFileResponse|RedirectResponse
    {
        $fileName = 'sipp-app-diskominfo-v1.0.0.apk';
        $candidates = [
            //base_path('../release/' . $fileName),
            storage_path('app/release/' . $fileName),
            //public_path($fileName),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return response()->download($path, $fileName, [
                    'Content-Type' => 'application/vnd.android.package-archive',
                ]);
            }
        }

        return back()->with('error', 'Berkas APK Android (' . $fileName . ') belum tersedia di server.');
    }
}
