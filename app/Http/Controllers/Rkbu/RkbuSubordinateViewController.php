<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\Rkbu\RkbuDetailModalAlkes;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Support\Rkbu\RkbuListFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class RkbuSubordinateViewController extends Controller
{
    private const MODULES = [
        'barjas' => ['title' => 'RKBU Barjas', 'model' => RkbuDetailBarjas::class, 'name' => 'nama_barang'],
        'persediaan' => ['title' => 'RKBU Persediaan', 'model' => RkbuDetailPersediaan::class, 'name' => 'nama_barang'],
        'modal_alkes' => ['title' => 'RKBU Modal Alkes', 'model' => RkbuDetailModalAlkes::class, 'name' => 'nama_barang'],
        'modal_kantor' => ['title' => 'RKBU Modal Kantor', 'model' => RkbuDetailModal::class, 'name' => 'nama_barang'],
        'pegawai' => ['title' => 'RKBU Pegawai', 'model' => RkbuDetailPegawai::class, 'name' => 'nama_pegawai'],
    ];

    public function index(Request $request, string $module)
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $positions = $this->managedPositionIds();
        abort_if($positions->isEmpty(), 403, 'Halaman ini hanya tersedia untuk KSP/Ka. Ins. dengan jabatan aktif.');

        $config = self::MODULES[$module];
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50'],
            'sub_kategori_rkbu_id' => ['nullable', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'sumber_dana_id' => ['nullable', 'uuid', 'exists:sumber_danas,id_sumber_dana'],
            'approval_status' => ['nullable', Rule::in(array_keys(RkbuListFilters::APPROVAL_STATUSES))],
            'pengusul_id' => ['nullable', 'uuid', 'exists:users,id'],
        ]);

        $tahunAnggaranId = Session::get('tahun_anggaran_id');
        $baseQuery = $config['model']::query()
            ->whereHas('rkbu', fn (Builder $rkbu) => $rkbu
                ->where('tahun_anggaran_id', $tahunAnggaranId)
                ->whereHas('creator', fn (Builder $creator) => $creator
                    ->whereIn('position_id', $positions)
                    ->orWhereHas('assignments', fn (Builder $assignment) => $assignment->whereIn('position_id', $positions))));

        $tableName = (new $config['model'])->getTable();
        $subcategories = SubKategoriRkbu::query()
            ->whereIn('id_sub_kategori_rkbu', (clone $baseQuery)
                ->join('rkbus', 'rkbus.id', '=', $tableName . '.rkbu_id')
                ->select('rkbus.sub_kategori_rkbu_id')
                ->distinct())
            ->orderBy('kode_sub_kategori_rkbu')
            ->get(['id_sub_kategori_rkbu', 'kode_sub_kategori_rkbu', 'nama_sub_kategori_rkbu']);
        $sumberDanas = SumberDana::query()
            ->whereIn('id_sumber_dana', (clone $baseQuery)
                ->join('rkbus', 'rkbus.id', '=', $tableName . '.rkbu_id')
                ->select('rkbus.sumber_dana_id')
                ->distinct())
            ->orderBy('nama_sumber_dana')
            ->get(['id_sumber_dana', 'nama_sumber_dana']);
        $pengusuls = User::query()
            ->whereIn('id', (clone $baseQuery)
                ->join('rkbus', 'rkbus.id', '=', $tableName . '.rkbu_id')
                ->select('rkbus.created_by')
                ->distinct())
            ->orderBy('nama')
            ->get(['id', 'nama']);

        $filteredQuery = (clone $baseQuery)
            ->when($validated['sub_kategori_rkbu_id'] ?? null, fn (Builder $query, $subId) => $query->whereHas('rkbu', fn (Builder $rkbu) => $rkbu->where('sub_kategori_rkbu_id', $subId)))
            ->when($validated['sumber_dana_id'] ?? null, fn (Builder $query, $fundId) => $query->whereHas('rkbu', fn (Builder $rkbu) => $rkbu->where('sumber_dana_id', $fundId)))
            ->when($validated['approval_status'] ?? null, fn (Builder $query, $status) => $query->whereHas('rkbu', fn (Builder $rkbu) => $rkbu->where('status', $status)))
            ->when($validated['pengusul_id'] ?? null, fn (Builder $query, $userId) => $query->whereHas('rkbu', fn (Builder $rkbu) => $rkbu->where('created_by', $userId)))
            ->when(trim((string) ($validated['q'] ?? '')) !== '', function (Builder $query) use ($validated, $config) {
                $term = '%' . addcslashes(trim($validated['q']), '%_\\') . '%';
                $query->where(function (Builder $search) use ($term, $config) {
                    $search->where($config['name'], 'like', $term)
                        ->when($config['model'] !== RkbuDetailPegawai::class, fn (Builder $q) => $q->orWhere('spesifikasi', 'like', $term))
                        ->orWhereHas('rkbu', fn (Builder $rkbu) => $rkbu
                            ->where('nomor_rkbu', 'like', $term)
                            ->orWhereHas('creator', fn (Builder $creator) => $creator->where('nama', 'like', $term))
                            ->orWhereHas('subKategoriRkbu', fn (Builder $subcategory) => $subcategory
                                ->where('nama_sub_kategori_rkbu', 'like', $term)
                                ->orWhere('kode_sub_kategori_rkbu', 'like', $term)));
                });
            });

        $totalCount = (clone $filteredQuery)->count();
        $totalBudget = (float) (clone $filteredQuery)->sum('total_anggaran');
        $approvedCount = (clone $filteredQuery)->whereHas('rkbu', fn (Builder $rkbu) => $rkbu->where('status', 'approved'))->count();
        $pendingCount = max(0, $totalCount - $approvedCount);

        $records = (clone $filteredQuery)
            ->with(['rkbu.subKategoriRkbu', 'rkbu.unit', 'rkbu.sumberDana', 'rkbu.creator'])
            ->latest()
            ->paginate((int) ($validated['per_page'] ?? 10))
            ->withQueryString();

        return view('rkbu.subordinate-view.index', [
            'config' => $config,
            'module' => $module,
            'records' => $records,
            'subcategories' => $subcategories,
            'sumberDanas' => $sumberDanas,
            'pengusuls' => $pengusuls,
            'filters' => $validated,
            'summary' => [
                'count' => $totalCount,
                'budget' => $totalBudget,
                'approved' => $approvedCount,
                'pending' => $pendingCount,
            ],
        ]);
    }

    public function previewAnalysis(string $module, string $id)
    {
        abort_unless(in_array($module, ['modal_alkes', 'modal_kantor'], true), 404);
        $positions = $this->managedPositionIds();
        abort_if($positions->isEmpty(), 403, 'Halaman ini hanya tersedia untuk KSP/Ka. Ins. dengan jabatan aktif.');

        $config = self::MODULES[$module];
        $config['model']::query()
            ->where('id', $id)
            ->whereHas('rkbu', fn (Builder $rkbu) => $rkbu
                ->where('tahun_anggaran_id', Session::get('tahun_anggaran_id'))
                ->whereHas('creator', fn (Builder $creator) => $creator
                    ->whereIn('position_id', $positions)
                    ->orWhereHas('assignments', fn (Builder $assignment) => $assignment->whereIn('position_id', $positions))))
            ->firstOrFail();

        $controller = $module === 'modal_alkes'
            ? app(RkbuModalAlkesController::class)
            : app(RkbuModalKantorController::class);

        return $controller->previewAnalysis($id);
    }

    private function managedPositionIds()
    {
        $activeAssignments = auth()->user()->assignments()
            ->with('position')
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn (Builder $query) => $query->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->get();

        $roots = $activeAssignments->filter(function ($assignment) {
            $level = trim((string) $assignment->position?->level_jabatan);
            return preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\.?\s*INS/i', $level) === 1;
        })->pluck('position_id');

        if ($roots->isEmpty()) {
            return collect();
        }

        $positions = Position::query()->get(['id', 'parent_id']);
        $ids = $roots->values();
        $frontier = $ids;
        while ($frontier->isNotEmpty()) {
            $children = $positions->whereIn('parent_id', $frontier)->pluck('id')->diff($ids)->values();
            if ($children->isEmpty()) {
                break;
            }
            $ids = $ids->merge($children)->unique()->values();
            $frontier = $children;
        }

        return $ids->reject(fn ($id) => $roots->contains($id))->values();
    }
}
