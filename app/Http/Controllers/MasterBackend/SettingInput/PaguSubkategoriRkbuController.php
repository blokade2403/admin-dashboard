<?php

namespace App\Http\Controllers\MasterBackend\SettingInput;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\PaguSubkategoriRkbu;
use App\Models\MasterBackend\SettingInput\PaguAnggaran;
use App\Models\MasterBackend\SettingInput\PaguSubkategoriRkbuHistory;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\Rkbu\Rkbu;
use App\Services\Workflow\PaguAnggaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PaguSubkategoriRkbuController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            abort_unless($user && ($user->hasRole('Administrator') || $user->hasRole('Super Admin')), 403);
            return $next($request);
        });
    }

    public function index(Request $request, PaguAnggaranService $service)
    {
        $years = TahunAnggaran::orderByDesc('nama_tahun_anggaran')->get();
        $yearId = $request->input('tahun_anggaran_id') ?: session('tahun_anggaran_id');
        if (! $years->contains('id', $yearId)) $yearId = $years->firstWhere('status', 'aktif')?->id ?? $years->first()?->id;
        $usedSubcategoryScopes = PaguSubkategoriRkbu::query()
            ->get(['tahun_anggaran_id', 'sub_kategori_rkbu_id', 'jenis_sumber_dana'])
            ->groupBy('sub_kategori_rkbu_id')
            ->map(fn ($paguRows) => $paguRows
                ->map(fn ($pagu) => $pagu->tahun_anggaran_id . '::' . $pagu->jenis_sumber_dana)
                ->unique()
                ->implode('|'));
        $subPaguBySource = PaguSubkategoriRkbu::query()->where('tahun_anggaran_id', $yearId)
            ->selectRaw('jenis_sumber_dana, SUM(jumlah_pagu) as total_pagu, COUNT(*) as jumlah_input')
            ->groupBy('jenis_sumber_dana')->get()->keyBy('jenis_sumber_dana');
        $anggaranPaguBySource = PaguAnggaran::query()->where('tahun_anggaran_id', $yearId)
            ->selectRaw('jenis_sumber_dana, SUM(jumlah_pagu) as total_pagu')
            ->groupBy('jenis_sumber_dana')->get()->keyBy('jenis_sumber_dana');
        $summaryBySource = collect(['BLUD', 'Non BLUD'])->mapWithKeys(function ($source) use ($subPaguBySource, $anggaranPaguBySource) {
            $paguInput = (float) ($subPaguBySource->get($source)?->total_pagu ?? 0);
            $paguAnggaran = (float) ($anggaranPaguBySource->get($source)?->total_pagu ?? 0);
            return [$source => [
                'pagu_anggaran' => $paguAnggaran,
                'pagu_subkategori' => $paguInput,
                'selisih' => $paguAnggaran - $paguInput,
                'jumlah_input' => (int) ($subPaguBySource->get($source)?->jumlah_input ?? 0),
            ]];
        });
        $summary = [
            'pagu_anggaran' => $summaryBySource->sum('pagu_anggaran'),
            'pagu_subkategori' => $summaryBySource->sum('pagu_subkategori'),
            'selisih' => $summaryBySource->sum('selisih'),
            'jumlah_input' => $summaryBySource->sum('jumlah_input'),
        ];
        $subkategoris = SubKategoriRkbu::with('kategori')->orderBy('kode_sub_kategori_rkbu')->get();
        $rows = $subkategoris->flatMap(function ($sub) use ($yearId, $service) {
            $rkbus = Rkbu::where('tahun_anggaran_id', $yearId)
                ->where('sub_kategori_rkbu_id', $sub->id_sub_kategori_rkbu)
                ->with(['sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas'])
                ->get();

            return collect(['BLUD', 'Non BLUD'])->map(function ($source) use ($sub, $yearId, $service, $rkbus) {
                $setting = PaguSubkategoriRkbu::where('tahun_anggaran_id', $yearId)->where('sub_kategori_rkbu_id', $sub->id_sub_kategori_rkbu)->where('jenis_sumber_dana', $source)->first();
                $matchingRkbus = $rkbus->filter(fn ($rkbu) => $service->rkbuMatchesFundingSource($rkbu, $source));
                $draftTotal = $matchingRkbus->where('status', 'draft')->sum(fn ($rkbu) => $service->detailTotal($rkbu));
                $inProgressTotal = $matchingRkbus
                    ->whereIn('status', ['proses', 'revision'])
                    ->sum(fn ($rkbu) => $service->detailTotal($rkbu));
                $validatedTotal = $matchingRkbus
                    ->where('status', 'approved')
                    ->sum(fn ($rkbu) => $service->detailTotal($rkbu));

                return (object) [
                    'sub' => $sub,
                    'source' => $source,
                    'pagu' => $setting,
                    'draft' => $draftTotal,
                    'in_progress' => $inProgressTotal,
                    'validated' => $validatedTotal,
                ];
            });
        });
        $summaryBySource = $summaryBySource->map(function (array $sourceSummary, string $source) use ($rows) {
            $sourceSummary['nilai_rkbu_approved'] = (float) $rows
                ->where('source', $source)
                ->sum('validated');
            $sourceSummary['selisih_setelah_approved'] = $sourceSummary['pagu_subkategori']
                - $sourceSummary['nilai_rkbu_approved'];

            return $sourceSummary;
        });
        $summary['nilai_rkbu_approved'] = (float) $summaryBySource->sum('nilai_rkbu_approved');
        $summary['selisih_setelah_approved'] = (float) $summaryBySource->sum('selisih_setelah_approved');
        $summary['pagu_draft'] = (float) $rows->sum('draft');
        $records = $rows->filter(fn ($row) => $row->pagu !== null)->map(function ($row) {
            $record = $row->pagu;
            $record->setAttribute('nilai_rkbu_draft', (float) $row->draft);
            $record->setAttribute('nilai_rkbu_approved', (float) $row->validated);
            $record->setAttribute('sisa_pagu_approved', (float) $record->jumlah_pagu - (float) $row->validated);

            return $record;
        })->values();

        return view('master_backend.setting_input.manage', [
            'config' => 'pagu_subkategori',
            'records' => $records,
            'years' => $years,
            'yearId' => $yearId,
            'subkategoris' => $subkategoris,
            'usedSubcategoryScopes' => $usedSubcategoryScopes,
            'tahunAnggaranNames' => $years->pluck('nama_tahun_anggaran', 'id'),
            'summary' => $summary,
            'summaryBySource' => $summaryBySource,
        ]);
    }

    public function create(Request $request)
    {
        return $this->form(new PaguSubkategoriRkbu([
            'tahun_anggaran_id' => $request->query('tahun_anggaran_id', session('tahun_anggaran_id')),
            'sub_kategori_rkbu_id' => $request->query('sub_kategori_rkbu_id'),
            'jenis_sumber_dana' => $request->query('jenis_sumber_dana'),
        ]), 'store');
    }

    public function store(Request $request)
    {
        $validated = $this->validated($request);
        DB::transaction(function () use ($request, $validated) {
            $pagu = PaguSubkategoriRkbu::create($validated);
            $this->recordHistory($request, $pagu, 'dibuat', null, $pagu->jumlah_pagu);
        });
        return redirect()->route('pagu_subkategori.index', ['tahun_anggaran_id' => $request->tahun_anggaran_id])->with('success', 'Pagu subkategori berhasil ditambahkan.');
    }

    public function edit(PaguSubkategoriRkbu $paguSubkategori)
    {
        return $this->form($paguSubkategori, 'update');
    }

    public function update(Request $request, PaguSubkategoriRkbu $paguSubkategori)
    {
        $validated = $this->validated($request, $paguSubkategori);
        $newAmount = (float) $validated['jumlah_pagu'];
        $oldAmount = (float) $paguSubkategori->jumlah_pagu;
        DB::transaction(function () use ($request, $paguSubkategori, $validated, $oldAmount, $newAmount) {
            if ($newAmount < $oldAmount) {
                $this->assertPaguCoversExistingRkbu($paguSubkategori);
            }

            $paguSubkategori->update($validated);
            if ($newAmount !== $oldAmount) {
                $this->recordHistory($request, $paguSubkategori, 'diubah', $oldAmount, $newAmount);
            }
        });
        return redirect()->route('pagu_subkategori.index', ['tahun_anggaran_id' => $paguSubkategori->tahun_anggaran_id])->with('success', 'Pagu subkategori berhasil diperbarui.');
    }

    public function history(PaguSubkategoriRkbu $paguSubkategori)
    {
        $history = PaguSubkategoriRkbuHistory::query()
            ->with('user')
            ->where('pagu_subkategori_rkbu_id', $paguSubkategori->id)
            ->latest()->get();

        return view('master_backend.setting_input.pagu_subkategori.history', compact('paguSubkategori', 'history'));
    }

    public function printPdf(Request $request, PaguAnggaranService $service)
    {
        $source = (string) $request->query('source', '');
        abort_unless(in_array($source, ['BLUD', 'Non BLUD'], true), 404);

        $years = TahunAnggaran::with('fase')->orderByDesc('nama_tahun_anggaran')->get();
        $yearId = $request->input('tahun_anggaran_id') ?: session('tahun_anggaran_id');
        if (! $years->contains('id', $yearId)) {
            $yearId = $years->firstWhere('status', 'aktif')?->id ?? $years->first()?->id;
        }
        $year = $years->firstWhere('id', $yearId);

        $paguAnggaranTotal = $yearId
            ? (float) PaguAnggaran::query()
                ->where('tahun_anggaran_id', $yearId)
                ->where('jenis_sumber_dana', $source)
                ->sum('jumlah_pagu')
            : 0.0;

        $paguRows = $yearId
            ? PaguSubkategoriRkbu::query()
                ->where('tahun_anggaran_id', $yearId)
                ->where('jenis_sumber_dana', $source)
                ->get()
                ->keyBy('sub_kategori_rkbu_id')
            : collect();

        $matchingRkbus = $yearId
            ? Rkbu::query()
                ->where('tahun_anggaran_id', $yearId)
                ->whereNotNull('sub_kategori_rkbu_id')
                ->with([
                    'sumberDana',
                    'subKegiatan.sumber_danas',
                    'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas',
                    'subKategoriRkbu.kategori.jenis_kategori_rkbu.jenis_belanja',
                    'subKategoriRkbu.sub_kategori_rekening',
                    'jenisBelanja',
                ])
                ->get()
                ->filter(fn (Rkbu $rkbu) => $service->rkbuMatchesFundingSource($rkbu, $source))
                ->values()
            : collect();

        $approvedRkbus = $matchingRkbus->where('status', 'approved')->values();
        $approvedIds = $approvedRkbus->pluck('id')->all();
        $rkbuTotals = [];
        foreach ([
            'rkbu_detail_barjass',
            'rkbu_detail_modals',
            'rkbu_detail_modal_alkes',
            'rkbu_detail_persediaans',
            'rkbu_detail_pegawais',
        ] as $detailTable) {
            foreach (array_chunk($approvedIds, 500) as $idChunk) {
                if ($idChunk === []) {
                    continue;
                }
                DB::table($detailTable)
                    ->whereIn('rkbu_id', $idChunk)
                    ->select('rkbu_id')
                    ->selectRaw('SUM(total_anggaran) as total')
                    ->groupBy('rkbu_id')
                    ->get()
                    ->each(function ($detail) use (&$rkbuTotals) {
                        $rkbuTotals[$detail->rkbu_id] = ($rkbuTotals[$detail->rkbu_id] ?? 0.0) + (float) $detail->total;
                    });
            }
        }

        $approvedBySubCategory = [];
        foreach ($approvedRkbus as $rkbu) {
            $subId = $rkbu->sub_kategori_rkbu_id;
            $approvedBySubCategory[$subId] = ($approvedBySubCategory[$subId] ?? 0.0) + ($rkbuTotals[$rkbu->id] ?? 0.0);
        }

        $subIds = $paguRows->keys()
            ->merge(array_keys($approvedBySubCategory))
            ->filter()
            ->unique()
            ->values();

        $subcategories = SubKategoriRkbu::query()
            ->with(['kategori.jenis_kategori_rkbu.jenis_belanja', 'sub_kategori_rekening'])
            ->whereIn('id_sub_kategori_rkbu', $subIds)
            ->orderBy('kode_sub_kategori_rkbu')
            ->get()
            ->keyBy('id_sub_kategori_rkbu');

        $defaultSumberDanaId = DB::table('sumber_danas')
            ->get(['id_sumber_dana', 'nama_sumber_dana'])
            ->first(function ($sd) use ($source) {
                $name = mb_strtolower(trim((string) $sd->nama_sumber_dana));
                $rowIsBlud = str_contains($name, 'blud') && ! str_contains($name, 'non blud');
                return $source === 'BLUD' ? $rowIsBlud : ! $rowIsBlud;
            })?->id_sumber_dana;

        $samplesBySubcategory = [];
        $accountIdsBySubcategory = [];
        $neededAccountIds = collect();
        $neededSubKegiatanIds = collect();
        foreach ($subIds as $subId) {
            $subcategory = $subcategories->get($subId);
            if (! $subcategory) continue;

            $sample = $approvedRkbus->firstWhere('sub_kategori_rkbu_id', $subId)
                ?? $matchingRkbus->firstWhere('sub_kategori_rkbu_id', $subId);
            if (! $sample) {
                $sample = new Rkbu([
                    'tahun_anggaran_id' => $yearId,
                    'sub_kategori_rkbu_id' => $subId,
                    'sumber_dana_id' => $defaultSumberDanaId,
                    'jenis_belanja_id' => $subcategory->kategori?->jenis_kategori_rkbu?->id_jenis_belanja,
                ]);
                $sample->setRelation('subKategoriRkbu', $subcategory);
                $sample->setRelation('jenisBelanja', $subcategory->kategori?->jenis_kategori_rkbu?->jenis_belanja);
            }

            $samplesBySubcategory[$subId] = $sample;
            $accountId = $service->resolveAccountId($sample);
            $accountIdsBySubcategory[$subId] = $accountId;
            if ($accountId) $neededAccountIds->push($accountId);
            if ($sample->sub_kegiatan_id) $neededSubKegiatanIds->push($sample->sub_kegiatan_id);
        }
        $neededAccountIds = $neededAccountIds->unique()->values();
        $neededSubKegiatanIds = $neededSubKegiatanIds->unique()->values();

        $accountHierarchyMap = DB::table('rekening_belanjas as rb')
            ->join('aktivitas as a', 'a.id_aktivitas', '=', 'rb.id_aktivitas')
            ->join('programs as pr', 'pr.id_program', '=', 'a.id_program')
            ->join('sub_kegiatans as sk', 'sk.id_sub_kegiatan', '=', 'a.id_sub_kegiatan')
            ->join('kegiatans as k', 'k.id_kegiatan', '=', 'sk.id_kegiatan')
            ->whereIn('rb.id_kode_rekening_belanja', $neededAccountIds)
            ->get([
                'rb.id_kode_rekening_belanja',
                'pr.id_program', 'pr.kode_program', 'pr.nama_program',
                'k.id_kegiatan', 'k.kode_kegiatan', 'k.nama_kegiatan',
                'sk.id_sub_kegiatan', 'sk.kode_sub_kegiatan', 'sk.nama_sub_kegiatan',
                'a.id_aktivitas', 'a.kode_aktivitas', 'a.nama_aktivitas',
            ])
            ->keyBy('id_kode_rekening_belanja');

        $subKegiatanHierarchyMap = DB::table('sub_kegiatans as sk')
            ->join('kegiatans as k', 'k.id_kegiatan', '=', 'sk.id_kegiatan')
            ->join('programs as pr', 'pr.id_program', '=', 'k.id_program')
            ->leftJoin('aktivitas as a', 'a.id_sub_kegiatan', '=', 'sk.id_sub_kegiatan')
            ->whereIn('sk.id_sub_kegiatan', $neededSubKegiatanIds)
            ->orderBy('a.kode_aktivitas')
            ->get([
                'sk.id_sub_kegiatan', 'sk.kode_sub_kegiatan', 'sk.nama_sub_kegiatan',
                'k.id_kegiatan', 'k.kode_kegiatan', 'k.nama_kegiatan',
                'pr.id_program', 'pr.kode_program', 'pr.nama_program',
                'a.id_aktivitas', 'a.kode_aktivitas', 'a.nama_aktivitas',
            ])
            ->groupBy('id_sub_kegiatan')
            ->map(fn ($group) => $group->first());

        $nodes = [];
        foreach ($subIds as $subId) {
            $subcategory = $subcategories->get($subId);
            if (! $subcategory) {
                continue;
            }

            $sample = $samplesBySubcategory[$subId];
            $accountId = $accountIdsBySubcategory[$subId] ?? null;
            $hierarchy = $accountId ? $accountHierarchyMap->get($accountId) : null;

            if (! $hierarchy && $sample->sub_kegiatan_id) {
                $hierarchy = $subKegiatanHierarchyMap->get($sample->sub_kegiatan_id);
            }

            $paguSub = (float) ($paguRows->get($subId)?->jumlah_pagu ?? 0.0);
            $paguApp = (float) ($approvedBySubCategory[$subId] ?? 0.0);

            $progId = $hierarchy?->id_program ?? 'unmapped-program';
            $progCode = (string) ($hierarchy?->kode_program ?? '—');
            $progName = (string) ($hierarchy?->nama_program ?? 'Belum Terpetakan ke Program');

            $kegId = $hierarchy?->id_kegiatan ?? 'unmapped-kegiatan';
            $kegCode = (string) ($hierarchy?->kode_kegiatan ?? '—');
            $kegName = (string) ($hierarchy?->nama_kegiatan ?? 'Belum Terpetakan ke Kegiatan');

            $skId = $hierarchy?->id_sub_kegiatan ?? 'unmapped-subkegiatan';
            $skCode = (string) ($hierarchy?->kode_sub_kegiatan ?? '—');
            $skName = (string) ($hierarchy?->nama_sub_kegiatan ?? 'Belum Terpetakan ke Sub Kegiatan');

            $aktId = $hierarchy?->id_aktivitas ?? 'unmapped-aktivitas';
            $aktCode = (string) ($hierarchy?->kode_aktivitas ?? '—');
            $aktName = (string) ($hierarchy?->nama_aktivitas ?? 'Belum Terpetakan ke Aktivitas');

            $pKey = 'p:' . $progId;
            $kKey = $pKey . '|k:' . $kegId;
            $skKey = $kKey . '|sk:' . $skId;
            $aKey = $skKey . '|a:' . $aktId;
            $sKey = $aKey . '|sub:' . $subId;

            $pSort = ($hierarchy ? '0' : '9') . "\t" . $progCode . "\t" . $progId;
            $kSort = $pSort . "\t" . $kegCode . "\t" . $kegId;
            $skSort = $kSort . "\t" . $skCode . "\t" . $skId;
            $aSort = $skSort . "\t" . $aktCode . "\t" . $aktId;
            $sSort = $aSort . "\t" . (string) $subcategory->kode_sub_kategori_rkbu . "\t" . $subId;

            $path = [
                ['key' => $pKey, 'level' => 0, 'type' => 'Program', 'code' => $progCode, 'name' => $progName, 'sort' => $pSort],
                ['key' => $kKey, 'level' => 1, 'type' => 'Kegiatan', 'code' => $kegCode, 'name' => $kegName, 'sort' => $kSort],
                ['key' => $skKey, 'level' => 2, 'type' => 'Sub Kegiatan', 'code' => $skCode, 'name' => $skName, 'sort' => $skSort],
                ['key' => $aKey, 'level' => 3, 'type' => 'Aktivitas', 'code' => $aktCode, 'name' => $aktName, 'sort' => $aSort],
                ['key' => $sKey, 'level' => 4, 'type' => 'Sub Kategori RKBU', 'code' => (string) $subcategory->kode_sub_kategori_rkbu, 'name' => (string) $subcategory->nama_sub_kategori_rkbu, 'sort' => $sSort],
            ];

            foreach ($path as $node) {
                $nodes[$node['key']] ??= $node + ['pagu_subkategori' => 0.0, 'pagu_approval' => 0.0];
                $nodes[$node['key']]['pagu_subkategori'] += $paguSub;
                $nodes[$node['key']]['pagu_approval'] += $paguApp;
            }
        }

        $hierarchyRows = collect($nodes)->sortBy('sort', SORT_NATURAL)->values();
        $totalPaguSubkategori = (float) $paguRows->sum('jumlah_pagu');
        $totalPaguApproval = (float) array_sum($approvedBySubCategory);

        $slugSource = $source === 'BLUD' ? 'blud' : 'non-blud';
        $yearSlug = preg_replace('/[^0-9A-Za-z_-]+/', '-', (string) ($year?->nama_tahun_anggaran ?? 'aktif'));

        return Pdf::loadView('master_backend.setting_input.pagu_subkategori_pdf', [
            'source' => $source,
            'year' => $year,
            'hierarchyRows' => $hierarchyRows,
            'paguAnggaranTotal' => $paguAnggaranTotal,
            'totalPaguSubkategori' => $totalPaguSubkategori,
            'totalPaguApproval' => $totalPaguApproval,
            'printedAt' => now(),
            'printedBy' => $request->user()?->nama ?? $request->user()?->name ?? $request->user()?->username ?? 'Administrator',
        ])
            ->setPaper('a4', 'portrait')
            ->stream("ringkasan-pagu-subkategori-{$slugSource}-{$yearSlug}.pdf");
    }

    public function destroy(PaguSubkategoriRkbu $paguSubkategori)
    {
        $yearId = $paguSubkategori->tahun_anggaran_id;
        DB::transaction(function () use ($paguSubkategori) {
            $this->assertPaguCoversExistingRkbu($paguSubkategori);
            $this->recordHistory(request(), $paguSubkategori, 'dihapus', $paguSubkategori->jumlah_pagu, null);
            $paguSubkategori->delete();
        });
        return redirect()->route('pagu_subkategori.index', ['tahun_anggaran_id' => $yearId])->with('success', 'Pagu subkategori berhasil dihapus.');
    }

    private function form(PaguSubkategoriRkbu $pagu, string $mode)
    {
        return view('master_backend.setting_input.pagu_subkategori.form', [
            'pagu' => $pagu,
            'years' => TahunAnggaran::orderByDesc('nama_tahun_anggaran')->get(),
            'subkategoris' => SubKategoriRkbu::orderBy('kode_sub_kategori_rkbu')->get(),
            'mode' => $mode,
        ]);
    }

    private function validated(Request $request, ?PaguSubkategoriRkbu $pagu = null): array
    {
        $validated = $request->validate([
            'tahun_anggaran_id' => ['required', 'uuid', 'exists:tahun_anggarans,id'],
            'sub_kategori_rkbu_id' => ['required', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu', Rule::unique('pagu_subkategori_rkbus', 'sub_kategori_rkbu_id')->where('tahun_anggaran_id', $request->input('tahun_anggaran_id'))->where('jenis_sumber_dana', $request->input('jenis_sumber_dana'))->ignore($pagu?->id)],
            'jenis_sumber_dana' => ['required', 'in:BLUD,Non BLUD'],
            'jumlah_pagu' => ['required', 'numeric', 'min:0', 'max:9999999999999999.99'],
            'alasan' => [$pagu ? 'required' : 'nullable', 'string', 'max:2000'],
        ]);

        return collect($validated)->except('alasan')->all();
    }

    private function assertPaguCoversExistingRkbu(PaguSubkategoriRkbu $pagu): void
    {
        $service = app(PaguAnggaranService::class);
        $rkbUs = Rkbu::query()
            ->where('tahun_anggaran_id', $pagu->tahun_anggaran_id)
            ->where('sub_kategori_rkbu_id', $pagu->sub_kategori_rkbu_id)
            ->whereIn('status', ['proses', 'approved', 'revision'])
            ->with(['sumberDana', 'subKegiatan.sumber_danas', 'rekeningBelanja.aktivitas.sub_kegiatan.sumber_danas'])
            ->get()
            ->filter(fn (Rkbu $rkbu) => $service->rkbuMatchesFundingSource($rkbu, $pagu->jenis_sumber_dana));

        $accountIds = $rkbUs
            ->map(fn (Rkbu $rkbu) => $service->resolveAccountId($rkbu))
            ->filter()
            ->unique()
            ->values();

        foreach ($accountIds as $accountId) {
            $accountPagu = $service->paguAmountForAccount(
                $pagu->tahun_anggaran_id,
                (string) $accountId,
                $pagu->jenis_sumber_dana,
            );
            $used = $service->totalRkbuForAccount(
                $pagu->tahun_anggaran_id,
                (string) $accountId,
                null,
                $pagu->jenis_sumber_dana,
            );

            if ($accountPagu === null || $used > $accountPagu) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'jumlah_pagu' => 'Perubahan pagu subkategori hanya dapat dilakukan jika total RKBU aktif pada Rekening Belanja masih tercakup pagunya.',
                ]);
            }
        }
    }

    private function recordHistory(Request $request, PaguSubkategoriRkbu $pagu, string $action, $before, $after): void
    {
        $phase = TahunAnggaran::with('fase')->find($pagu->tahun_anggaran_id)?->fase?->nama_fase;
        PaguSubkategoriRkbuHistory::create([
            'pagu_subkategori_rkbu_id' => $pagu->id,
            'tahun_anggaran_id' => $pagu->tahun_anggaran_id,
            'sub_kategori_rkbu_id' => $pagu->sub_kategori_rkbu_id,
            'jenis_sumber_dana' => $pagu->jenis_sumber_dana,
            'aksi' => $action,
            'pagu_sebelum' => $before,
            'pagu_sesudah' => $after,
            'fase' => $phase,
            'alasan' => $request->input('alasan'),
            'diubah_oleh' => auth()->id(),
        ]);
    }
}
