<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PerangkatDaerah;
use App\Models\Permintaan;
use App\Models\RiwayatStatus;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $perangkatDaerahList = $user->isAdmin() ? PerangkatDaerah::orderBy('nama')->get() : collect();

        return view('history.index', compact('perangkatDaerahList', 'user'));
    }

    /**
     * Endpoint JSON Server-Side DataTables untuk daftar permintaan berstatus Selesai.
     */
    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseQuery = Permintaan::query()
            ->with(['perangkatDaerah', 'pemohon', 'developer'])
            ->accessibleBy($user)
            ->where('status', Permintaan::STATUS_SELESAI);

        $recordsTotal = (clone $baseQuery)->count();

        $filteredQuery = clone $baseQuery;

        if ($prioritas = $request->input('prioritas')) {
            $filteredQuery->where('prioritas', $prioritas);
        }

        if ($jenis = $request->input('jenis')) {
            $filteredQuery->where('jenis', $jenis);
        }

        if ($user->isAdmin() && ($opdId = $request->input('perangkat_daerah_id'))) {
            $filteredQuery->where('perangkat_daerah_id', (int) $opdId);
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

        $rows = $items->map(function (Permintaan $item) {
            return [
                'id' => $item->id,
                'nomor' => $item->nomor,
                'judul' => $item->judul,
                'jenis' => $item->jenis,
                'jenis_label' => $item->jenis_label,
                'perangkat_daerah' => $item->perangkatDaerah?->nama ?? '-',
                'prioritas' => $item->prioritas,
                'prioritas_label' => $item->prioritas_label,
                'status' => $item->status,
                'status_label' => $item->status_label,
                'developer' => $item->developer?->nama ?? '-',
                'target_tanggal' => $item->target_tanggal?->format('d/m/Y') ?? '-',
                'updated_at' => $item->updated_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
                'detail_url' => route('permintaan.show', $item),
                'timeline_url' => route('history.timeline', $item),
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

        return ApiResponse::success($rows, 'Data history permintaan selesai berhasil dimuat.', 200, [
            'start' => $start,
            'length' => $length,
            'total' => $recordsFiltered,
        ]);
    }

    /**
     * Mengambil riwayat status lengkap (timeline) untuk popup modal di halaman History.
     */
    public function timeline(Permintaan $permintaan): JsonResponse
    {
        Gate::authorize('view', $permintaan);

        $permintaan->load(['perangkatDaerah', 'pemohon', 'developer', 'riwayatStatus.user']);

        return ApiResponse::success([
            'id' => $permintaan->id,
            'nomor' => $permintaan->nomor,
            'judul' => $permintaan->judul,
            'jenis_label' => $permintaan->jenis_label,
            'perangkat_daerah' => $permintaan->perangkatDaerah?->nama ?? '-',
            'pemohon' => $permintaan->pemohon?->nama ?? '-',
            'developer' => $permintaan->developer?->nama ?? '-',
            'status' => $permintaan->status,
            'status_label' => $permintaan->status_label,
            'catatan_penyelesaian' => $permintaan->catatan_penyelesaian,
            'detail_url' => route('permintaan.show', $permintaan),
            'riwayat' => $permintaan->riwayatStatus->map(function (RiwayatStatus $rw) {
                return [
                    'status_dari' => $rw->status_dari,
                    'status_dari_label' => $rw->status_dari_label,
                    'status_ke' => $rw->status_ke,
                    'status_ke_label' => $rw->status_ke_label,
                    'is_progres' => $rw->status_dari !== null && $rw->status_dari === $rw->status_ke,
                    'oleh' => $rw->user?->nama ?? '-',
                    'peran_pelaku' => $rw->user?->peran_label ?? '',
                    'catatan' => $rw->catatan,
                    'waktu_format' => $rw->waktu?->timezone('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB',
                ];
            })->values(),
        ], 'Riwayat timeline berhasil diambil.');
    }
}
