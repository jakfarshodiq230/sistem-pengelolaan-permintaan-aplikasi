<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('perangkatDaerah');
        $baseQuery = Permintaan::query()->accessibleBy($user);

        $totalPermintaan = (clone $baseQuery)->count();

        $rawStatusCounts = (clone $baseQuery)
            ->select('status', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $statusCounts = [];
        foreach (Permintaan::STATUS_LIST as $st) {
            $statusCounts[$st] = (int) ($rawStatusCounts[$st] ?? 0);
        }

        // Statistik khusus Admin Diskominfo (Bagian 3.4: per perangkat daerah & per prioritas)
        $perOpd = collect();
        $prioritasCounts = [];
        $bebanDeveloper = collect();

        if ($user->isAdmin()) {
            $perOpd = PerangkatDaerah::query()
                ->withCount('permintaan')
                ->orderByDesc('permintaan_count')
                ->orderBy('nama')
                ->get();

            $rawPrioritas = Permintaan::query()
                ->select('prioritas', DB::raw('COUNT(*) as jumlah'))
                ->groupBy('prioritas')
                ->get();

            $prioritasCounts = [
                'tinggi' => (int) ($rawPrioritas->firstWhere('prioritas', 'tinggi')->jumlah ?? 0),
                'sedang' => (int) ($rawPrioritas->firstWhere('prioritas', 'sedang')->jumlah ?? 0),
                'rendah' => (int) ($rawPrioritas->firstWhere('prioritas', 'rendah')->jumlah ?? 0),
                'belum' => (int) ($rawPrioritas->whereNull('prioritas')->sum('jumlah')),
            ];

            $bebanDeveloper = User::where('peran', User::ROLE_DEVELOPER)
                ->withCount([
                    'permintaanDitugaskan as total_tugas',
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
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'totalPermintaan',
            'statusCounts',
            'perOpd',
            'prioritasCounts',
            'bebanDeveloper',
            'terbaru'
        ));
    }
}
