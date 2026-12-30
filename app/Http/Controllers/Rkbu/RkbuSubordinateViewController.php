<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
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
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\MasterBackend\SettingInput\JudulHeader;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\RkbuFilteredReportExport;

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
        $baseQuery = $this->baseQuery($config, $positions, $tahunAnggaranId);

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

        $filteredQuery = $this->applyFilters(clone $baseQuery, $validated, $config);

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

    public function print(Request $request, string $module)
    {
        [$records, $config] = $this->exportRecords($request, $module);
        if (in_array($module, ['barjas', 'modal_kantor', 'modal_alkes'], true)) {
            return Pdf::loadView('rkbu.rkbu_barjas.pdf', [
                'records' => $records,
                'judulHeader' => JudulHeader::first(),
                'tahunAnggaran' => session('tahun_anggaran'),
                'totalAnggaran' => $records->sum('total_anggaran'),
                'signatures' => $this->signatureHierarchy(),
            ])->setPaper('a4', 'portrait')
                ->stream('rkbu-pantauan-' . $module . '-' . now()->format('Ymd-His') . '.pdf');
        }
        if ($module === 'persediaan') {
            $pdf = Pdf::loadView('rkbu.rkbu_persediaan.pdf', [
                'records' => $records,
                'judulHeader' => JudulHeader::first(),
                'tahunAnggaran' => session('tahun_anggaran'),
                'totalAnggaran' => $records->sum('total_anggaran'),
                'signatures' => $this->signatureHierarchy(),
            ])->setPaper('a4', 'landscape');
            $pdf->render();
            $pdf->getCanvas()->page_text(48, 565, 'Halaman {PAGE_NUM}/{PAGE_COUNT}', null, 8, [0, 0, 0]);
            return $pdf->stream('rkbu-pantauan-persediaan-' . now()->format('Ymd-His') . '.pdf');
        }
        return Pdf::loadView('rkbu.subordinate-view.pdf', [
            'records' => $records, 'config' => $config, 'judulHeader' => JudulHeader::first(),
            'tahunAnggaran' => session('tahun_anggaran'), 'totalAnggaran' => $records->sum('total_anggaran'),
            'signatures' => $this->signatureHierarchy(),
        ])->setPaper('a4', 'landscape')->stream('rkbu-pantauan-' . $module . '-' . now()->format('Ymd-His') . '.pdf');
    }

    public function excel(Request $request, string $module)
    {
        [$records, $config] = $this->exportRecords($request, $module);
        $first = $records->first();
        $subKegiatan = $first?->rkbu?->subKegiatan;
        $kegiatan = $subKegiatan?->kegiatan;
        $data = [
            'module' => $module,
            'title' => $config['title'],
            'records' => $records,
            'judulHeader' => JudulHeader::first(),
            'tahunAnggaran' => session('tahun_anggaran'),
            'totalAnggaran' => $records->sum('total_anggaran'),
            'program' => $kegiatan?->program,
            'kegiatan' => $kegiatan,
            'subKegiatan' => $subKegiatan,
            'signatures' => $this->signatureHierarchy(),
        ];

        return Excel::download(new RkbuFilteredReportExport($data), 'rkbu-' . $module . '-' . now()->format('Ymd-His') . '.xlsx');
    }

    private function exportRecords(Request $request, string $module): array
    {
        abort_unless(isset(self::MODULES[$module]), 404);
        $positions = $this->managedPositionIds();
        abort_if($positions->isEmpty(), 403);
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'sub_kategori_rkbu_id' => ['nullable', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'sumber_dana_id' => ['nullable', 'uuid', 'exists:sumber_danas,id_sumber_dana'],
            'approval_status' => ['nullable', Rule::in(array_keys(RkbuListFilters::APPROVAL_STATUSES))],
            'pengusul_id' => ['nullable', 'uuid', 'exists:users,id'],
        ]);
        $config = self::MODULES[$module];
        $query = $this->applyFilters($this->baseQuery($config, $positions, Session::get('tahun_anggaran_id')), $validated, $config)
            ->with(['rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu', 'rkbu.unit', 'rkbu.sumberDana', 'rkbu.creator', 'rkbu.subKegiatan.kegiatan.program', 'rkbu.tahunAnggaran'])
            ->latest();
        $records = $query->get()->sortBy(fn ($record) =>
            ($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($record->{$config['name']} ?? '')
        )->values();
        return [$records, $config];
    }

    private function baseQuery(array $config, $positions, $tahunAnggaranId): Builder
    {
        return $config['model']::query()->whereHas('rkbu', fn (Builder $rkbu) => $rkbu
            ->where('tahun_anggaran_id', $tahunAnggaranId)
            ->whereHas('creator', fn (Builder $creator) => $creator->whereIn('position_id', $positions)
                ->orWhereHas('assignments', fn (Builder $assignment) => $assignment->whereIn('position_id', $positions))));
    }

    private function applyFilters(Builder $query, array $filters, array $config): Builder
    {
        return $query
            ->when($filters['sub_kategori_rkbu_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('rkbu', fn (Builder $r) => $r->where('sub_kategori_rkbu_id', $id)))
            ->when($filters['sumber_dana_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('rkbu', fn (Builder $r) => $r->where('sumber_dana_id', $id)))
            ->when($filters['approval_status'] ?? null, fn (Builder $q, $status) => $q->whereHas('rkbu', fn (Builder $r) => $r->where('status', $status)))
            ->when($filters['pengusul_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('rkbu', fn (Builder $r) => $r->where('created_by', $id)))
            ->when(trim((string) ($filters['q'] ?? '')) !== '', function (Builder $q) use ($filters, $config) {
                $term = '%' . addcslashes(trim($filters['q']), '%_\\') . '%';
                $q->where(fn (Builder $s) => $s->where($config['name'], 'like', $term)
                    ->when($config['model'] !== RkbuDetailPegawai::class, fn (Builder $x) => $x->orWhere('spesifikasi', 'like', $term))
                    ->orWhereHas('rkbu', fn (Builder $r) => $r->where('nomor_rkbu', 'like', $term)
                        ->orWhereHas('creator', fn (Builder $u) => $u->where('nama', 'like', $term))
                        ->orWhereHas('subKategoriRkbu', fn (Builder $sub) => $sub->where('nama_sub_kategori_rkbu', 'like', $term)->orWhere('kode_sub_kategori_rkbu', 'like', $term))));
            });
    }

    private function signatureHierarchy(): array
    {
        $active = fn ($query) => $query->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($q) => $q->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()));
        $roots = auth()->user()->assignments()->with('position')->where($active)->get()
            ->filter(fn ($a) => preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\\.?\\s*INS/i', (string) $a->position?->level_jabatan));
        $result = [];
        foreach ($roots as $root) {
            $position = $root->position;
            $result[] = [
                'role' => $position?->nama_jabatan ?: 'KSP / Ka. Ins.',
                'name' => $root->user?->nama ?? auth()->user()->nama,
                'nip' => $root->user?->nip ?? auth()->user()->nip,
            ];
            while ($position?->parent_id) {
                $position = Position::find($position->parent_id);
                if (! $position || ! preg_match('/kabag|kabid|kepala\s+bagian|kepala\s+bidang/i', (string) ($position->nama_jabatan . ' ' . $position->level_jabatan))) continue;
                $assignment = PositionAssignment::with('user')
                    ->where('position_id', $position->id)
                    ->where($active)
                    ->whereHas('user', fn (Builder $user) => $user->where('status_user', 'aktif'))
                    ->orderByDesc('tanggal_mulai')
                    ->orderByDesc('created_at')
                    ->first();
                if ($assignment) $result[] = [
                    'role' => $position->nama_jabatan ?: $position->level_jabatan,
                    'name' => $assignment->user?->nama ?? '',
                    'nip' => $assignment->user?->nip ?? '',
                ];
            }
        }

        if (! collect($result)->contains(fn ($item) => preg_match('/kabag|kabid|kepala\s+bagian|kepala\s+bidang/i', (string) ($item['role'] ?? '')))) {
            $rootPosition = $roots->first()?->position;
            $leaderPosition = Position::query()
                ->where(function (Builder $query) {
                    $query->where('nama_jabatan', 'like', '%kabag%')
                        ->orWhere('nama_jabatan', 'like', '%kabid%')
                        ->orWhere('nama_jabatan', 'like', '%kepala bagian%')
                        ->orWhere('nama_jabatan', 'like', '%kepala bidang%')
                        ->orWhere('level_jabatan', 'like', '%kabag%')
                        ->orWhere('level_jabatan', 'like', '%kabid%')
                        ->orWhere('level_jabatan', 'like', '%kepala bagian%')
                        ->orWhere('level_jabatan', 'like', '%kepala bidang%');
                })
                ->when($rootPosition?->unit_id, fn (Builder $query, $unitId) => $query->where('unit_id', $unitId))
                ->whereHas('assignments', fn (Builder $assignment) => $assignment
                    ->where($active)
                    ->whereHas('user', fn (Builder $user) => $user->where('status_user', 'aktif')))
                ->first();

            if ($leaderPosition) {
                $assignment = PositionAssignment::with('user')
                    ->where('position_id', $leaderPosition->id)
                    ->where($active)
                    ->whereHas('user', fn (Builder $user) => $user->where('status_user', 'aktif'))
                    ->orderByDesc('tanggal_mulai')
                    ->orderByDesc('created_at')
                    ->first();
                if ($assignment) $result[] = [
                    'role' => $leaderPosition->nama_jabatan ?: $leaderPosition->level_jabatan,
                    'name' => $assignment->user?->nama ?? '',
                    'nip' => $assignment->user?->nip ?? '',
                ];
            }
        }

        return collect($result)->unique(fn ($item) => $item['role'] . $item['name'])->values()->all();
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
