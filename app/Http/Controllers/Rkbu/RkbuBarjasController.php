<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\Komponen;
use App\Models\MasterBackend\SettingInput\Ppn;
use App\Models\MasterBackend\SettingInput\JudulHeader;
use App\Models\MasterBackend\SettingInput\UraianDua;
use App\Models\MasterBackend\SettingInput\UraianSatu;
use App\Models\MasterBackend\SettingRkbu\JenisBelanja;
use App\Models\MasterBackend\SettingRkbu\KategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\Program;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SubKegiatan;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\UserValidatorRole;
use App\Models\WorkFlow\Approval;
use App\Models\WorkFlow\ApprovalLog;
use App\Models\WorkFlow\Workflow;
use App\Models\WorkFlow\WorkflowInstance;
use App\Models\WorkFlow\WorkflowStep;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Services\Workflow\WorkflowApprovalService;
use App\Support\Rkbu\RkbuListFilters;
use Barryvdh\DomPDF\Facade\Pdf;

class RkbuBarjasController extends Controller
{
    protected $workflowApprovalService;

    public function __construct(
        WorkflowApprovalService $workflowApprovalService
    ) {
        $this->workflowApprovalService = $workflowApprovalService;
    }

    public function index(Request $request)
    {
        $filters = RkbuListFilters::validate($request);
        $searchInput = $request->validate(['q' => 'nullable|string|max:100']);
        $search = trim((string) ($searchInput['q'] ?? ''));
        $baseQuery = RkbuDetailBarjas::query()
            ->with([
                'rkbu.unit', 'rkbu.sumberDana', 'rkbu.subKategoriRkbu.positionSubKategoriRkbus', 'rkbu.creator.assignments',
                'rkbu.workflowInstance.approvals.position',
                'rkbu.workflowInstance.approvals.workflowStep.position',
                'rkbu.workflowInstance.approvals.workflowStep.validatorRole',
                'rkbu.workflowInstances.approvals.position',
                'rkbu.workflowInstances.approvals.workflowStep.position',
                'rkbu.workflowInstances.approvals.workflowStep.validatorRole',
            ])
            ->whereHas('rkbu', function ($query) {
                $query->where('tahun_anggaran_id', session('tahun_anggaran_id'));
                if (! auth()->user()->hasRole('Administrator') && ! auth()->user()->hasRole('Super Admin')) {
                    $user = auth()->user();
                    $positionIds = $user->assignments()
                        ->where('is_active', true)
                        ->whereDate('tanggal_mulai', '<=', today())
                        ->where(fn ($assignment) => $assignment->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
                        ->pluck('position_id');
                    $query->where(function ($owner) use ($user, $positionIds) {
                        $owner->where('created_by', $user->id);
                        if ($positionIds->isNotEmpty()) {
                            $owner->orWhereHas('creator.assignments', fn ($assignment) => $assignment->whereIn('position_id', $positionIds))
                                ->orWhereHas('subKategoriRkbu.positionSubKategoriRkbus', fn ($mapping) => $mapping->whereIn('position_id', $positionIds));
                        }
                    });
                }
            });
        $totalItems = (clone $baseQuery)->count();
        $totalValue = (clone $baseQuery)->sum('total_anggaran');
        $statusCounts = (clone $baseQuery)->join('rkbus', 'rkbus.id', '=', 'rkbu_detail_barjass.rkbu_id')
            ->selectRaw('rkbus.status as status, count(*) as aggregate')->groupBy('rkbus.status')->pluck('aggregate', 'status');
        $listQuery = RkbuListFilters::apply(clone $baseQuery, $filters);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $listQuery->where(function ($query) use ($like) {
                $query->where('nama_barang', 'like', $like)
                    ->orWhere('spesifikasi', 'like', $like)
                    ->orWhereHas('rkbu', fn ($rkbu) => $rkbu
                        ->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('subKategoriRkbu', fn ($sub) => $sub
                            ->where('kode_sub_kategori_rkbu', 'like', $like)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $like))
                        ->orWhereHas('creator', fn ($user) => $user->where('nama', 'like', $like)));
            });
        }
        $totalShownValue = (clone $listQuery)->sum('total_anggaran');
        $perPageInput = $request->validate(['per_page' => 'nullable|integer|in:10,25,50']);
        $perPage = (int) ($perPageInput['per_page'] ?? 10);
        $rkbubarjas = $listQuery->latest('rkbu_detail_barjass.created_at')->paginate($perPage)->withQueryString();
        $rkbubarjas->getCollection()->each(function ($item) {
            $user = auth()->user();
            $item->can_manage_current_position = $user->hasRole('Super Admin')
                || ($user->hasRole('Administrator') && $user->status_edit === 'aktif')
                || $this->hasMatchingActivePosition($item->rkbu);
        });
        app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)
            ->applyToCollection($rkbubarjas->getCollection());
        if (auth()->user()->hasRole('Operator') && $rkbubarjas->getCollection()->isNotEmpty()) {
            $confirmedShiftRequests = RkbuChangeRequest::query()
                ->where('requested_by', auth()->id())
                ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
                ->where('module', 'barjas')
                ->where('jenis_permintaan', 'pergeseran')
                ->where('status', 'confirmed')
                ->whereIn('rkbu_id', $rkbubarjas->getCollection()->pluck('rkbu_id')->filter()->unique())
                ->get()->keyBy('rkbu_id');
            $rkbubarjas->getCollection()->each(function ($item) use ($confirmedShiftRequests) {
                $item->confirmed_change_request_id = $confirmedShiftRequests->get($item->rkbu_id)?->id;
            });
        }
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sumber_dana            = SumberDana::all();
        $ppn                    = Ppn::all();


        return view('rkbu.rkbu_barjas.index', [
            'title'                 => 'Halaman RKBU Barjas',
            'title2'                => 'RKBU Barjas',
            'routePrefix'           => 'rkbu.barjas',
            'rkbubarjas'            => $rkbubarjas,
            'uraian_satu'           => $uraian_satu,
            'uraian_dua'            => $uraian_dua,
            'sumber_dana'           => $sumber_dana,
            'sub_kategori_rkbu'     => RkbuListFilters::availableSubcategories($this->subKategoriOptions(), 'detailBarjas'),
            'ppn'                   => $ppn,
            'approval_statuses'     => RkbuListFilters::APPROVAL_STATUSES,
            'pengusul_options'      => auth()->user()->hasRole('Super Admin') ? RkbuListFilters::availablePengusuls('detailBarjas') : collect(),
            'filters' => $filters,
            'search' => $search,
            'totalItems' => $totalItems,
            'totalValue' => $totalValue,
            'totalShownValue' => $totalShownValue,
            'statusCounts' => $statusCounts,
        ]);
    }

    public function print(Request $request)
    {
        $filters = RkbuListFilters::validate($request);
        $searchInput = $request->validate(['q' => 'nullable|string|max:100']);
        $search = trim((string) ($searchInput['q'] ?? ''));
        $query = RkbuDetailBarjas::query()
            ->with([
                'rkbu.unit', 'rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu',
                'rkbu.subKegiatan.kegiatan.program', 'rkbu.rekeningBelanja.aktivitas',
            ])
            ->whereHas('rkbu', function ($rkbu) {
                $rkbu->where('tahun_anggaran_id', session('tahun_anggaran_id'));
                if (! auth()->user()->hasRole('Administrator') && ! auth()->user()->hasRole('Super Admin')) {
                    $rkbu->where('created_by', auth()->id());
                }
            });
        RkbuListFilters::apply($query, $filters);
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($items) use ($like) {
                $items->where('nama_barang', 'like', $like)
                    ->orWhere('spesifikasi', 'like', $like)
                    ->orWhereHas('rkbu', fn ($rkbu) => $rkbu
                        ->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('subKategoriRkbu', fn ($sub) => $sub
                            ->where('kode_sub_kategori_rkbu', 'like', $like)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $like))
                        ->orWhereHas('creator', fn ($user) => $user->where('nama', 'like', $like)));
            });
        }
        $records = $query->get()->sortBy(fn ($record) =>
            ($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . $record->nama_barang
        )->values();

        return Pdf::loadView('rkbu.rkbu_barjas.pdf', [
            'records' => $records,
            'judulHeader' => JudulHeader::first(),
            'tahunAnggaran' => session('tahun_anggaran'),
            'totalAnggaran' => $records->sum('total_anggaran'),
        ])->setPaper('a4', 'portrait')
            ->stream('rkbu-barjas-' . now()->format('Ymd-His') . '.pdf');
    }

    public function create(Request $request)
    {
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sub_kategori_rkbu      = $this->subKategoriOptions()->get();
        $komponens               = Komponen::all();
        $ppns                   = $this->activePpns();
        $ppn                    = $ppns->first();
        $programs = Program::orderBy('nama_program')
            ->get();
        $changeRequest = $this->authorizedChangeRequest($request, 'penambahan');

        return view('rkbu.rkbu_barjas.create', compact('uraian_satu', 'uraian_dua', 'sub_kategori_rkbu', 'ppn', 'ppns', 'komponens', 'programs', 'changeRequest'), [
            'title' => 'Halaman Tambah RKBU',
            'routePrefix'           => 'rkbu.barjas',
        ]);
    }

    public function store(Request $request)
    {
        $changeRequest = $this->authorizedChangeRequest($request, 'penambahan');
        if ($request->filled('change_request_id') && ! $changeRequest) abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
        $linkEcatalog = trim((string) $request->input('link_ekatalog', ''));
        $request->merge(['link_ekatalog' => $linkEcatalog === '' ? null : $linkEcatalog]);

        $request->validate([
            'sub_kategori_rkbu_id' => [
                'required',
                'uuid',
                Rule::in($this->subKategoriOptions()->pluck('id_sub_kategori_rkbu')->all()),
            ],
            'nama_barang'          => 'required|string|max:255',
            'spesifikasi'          => 'nullable|string|max:5000',
            'volume_1'             => 'required|integer|min:1|max:2147483647',
            'volume_2'             => 'nullable|integer|min:1|max:2147483647',
            'satuan_1'             => 'nullable|string|max:100',
            'satuan_2'             => 'nullable|string|max:100',
            'harga_satuan'         => 'required|numeric|min:0|max:9999999999999999',
            'is_ppn'               => 'nullable|boolean',
            'ppn'                  => ['nullable', 'numeric', 'min:0', 'max:100', Rule::in(array_merge(['0'], $this->activePpns()->pluck('ppn')->map(fn ($rate) => (string) $rate)->all()))],
            'rating'               => 'nullable|string|max:50',
            'link_ekatalog'        => 'nullable|url|max:255',
            'penempatan'           => 'nullable|string|max:255',
            'standar_kebutuhan'    => 'nullable|integer|min:0|max:2147483647',
            'eksisting'            => 'nullable|integer|min:0|max:2147483647',
            'kondisi_baik'         => 'nullable|string|max:255',
            'kondisi_rusak_berat'  => 'nullable|string|max:255',

            'upload_file_1' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_2' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_3' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_4' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
            'upload_file_5' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
        ]);
        if ($changeRequest && $changeRequest->sub_kategori_rkbu_id !== $request->sub_kategori_rkbu_id) {
            abort(403, 'Subkategori harus sesuai dengan permintaan yang telah dikonfirmasi.');
        }

        DB::beginTransaction();

        try {
            $subKategori = $this->subKategoriOptions()->with('kategori')
                ->findOrFail($request->sub_kategori_rkbu_id);
            $kategori = KategoriRkbu::findOrFail(
                $subKategori->id_kategori_rkbu
            );
            $tahunAnggaranId = Session::get('tahun_anggaran_id');
            $unitId = Session::get('unit_id');
            $sumberDana = SumberDana::where('nama_sumber_dana', $changeRequest?->jenis_sumber_dana ?? 'BLUD')->firstOrFail();
            $jenisBelanja = JenisBelanja::where(
                'nama_jenis_belanja',
                'LIKE',
                '%Barang%'
            )->firstOrFail();


            $rkbu = Rkbu::create([
                'id' => Str::uuid()->toString(),
                'nomor_rkbu' => $this->generateNomorRkbu(),
                'tahun_anggaran_id' => $tahunAnggaranId,
                'unit_id' => $unitId,
                'sumber_dana_id' => $sumberDana->id_sumber_dana,
                'jenis_belanja_id' => $jenisBelanja->id_jenis_belanja,
                'jenis_kategori_rkbu_id'
                => $kategori->id_jenis_kategori_rkbu,
                'sub_kategori_rkbu_id'
                => $subKategori->id_sub_kategori_rkbu,
                'created_by' => auth()->id(),
                'workflow_instance_id' => null,
                'status' => 'draft',
            ]);
            $volume1 = (float) $request->volume_1;
            $volume2 = (float) ($request->volume_2 ?? 1);
            $jumlahVolume = $volume1 * $volume2;
            // HTML number inputs submit a dot as the decimal separator (for
            // example 1000000.00). Do not strip it as a thousands separator.
            $hargaSatuan = (float) $request->input('harga_satuan');
            $ppn = $request->boolean('is_ppn') ? (float) ($request->ppn ?? 0) : 0;
            $subtotal = $jumlahVolume * $hargaSatuan;
            $nilaiPpn = ($subtotal * $ppn) / 100;
            $totalAnggaran = $subtotal + $nilaiPpn;

            $uploadFile1 = $changeRequest?->detail_payload['upload_file_1'] ?? null;
            $uploadFile2 = $changeRequest?->detail_payload['upload_file_2'] ?? null;
            $uploadFile3 = $changeRequest?->detail_payload['upload_file_3'] ?? null;
            $uploadFile4 = $changeRequest?->detail_payload['upload_file_4'] ?? null;
            $uploadFile5 = $changeRequest?->detail_payload['upload_file_5'] ?? null;

            if ($request->hasFile('upload_file_1')) {
                $uploadFile1 = $request->file('upload_file_1')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_2')) {
                $uploadFile2 = $request->file('upload_file_2')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_3')) {
                $uploadFile3 = $request->file('upload_file_3')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_4')) {
                $uploadFile4 = $request->file('upload_file_4')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_5')) {
                $uploadFile5 = $request->file('upload_file_5')
                    ->store('kap', 'public');
            }

            RkbuDetailBarjas::create([
                'id' => Str::uuid()->toString(),
                'rkbu_id' => $rkbu->id,
                'nama_barang' => $request->nama_barang,
                'spesifikasi' => $request->spesifikasi,
                'volume_1' => $volume1,
                'satuan_1' => $request->satuan_1,
                'volume_2' => $volume2,
                'satuan_2' => $request->satuan_2,
                'jumlah_volume' => $jumlahVolume,
                'harga_satuan' => $hargaSatuan,
                'rating' => $request->rating,
                'link_ekatalog'     => $request->link_ekatalog,
                'ppn' => $ppn,
                'pergeseran_pengurangan' => 0,
                'total_anggaran' => $totalAnggaran,
                'penempatan' => $request->penempatan,
                'standar_kebutuhan' => $request->standar_kebutuhan,
                'eksisting' => $request->eksisting,
                'kondisi_baik' => $request->kondisi_baik,
                'kondisi_rusak_berat' => $request->kondisi_rusak_berat,
                'status_komponen' => 'draft',
                'sisa_vol_rkbu' => $jumlahVolume,
                'sisa_anggaran_rkbu' => $totalAnggaran,

                'upload_file_1' => $uploadFile1,
                'upload_file_2' => $uploadFile2,
                'upload_file_3' => $uploadFile3,
                'upload_file_4' => $uploadFile4,
                'upload_file_5' => $uploadFile5,
            ]);

            if ($changeRequest) {
                app(\App\Services\Workflow\PaguAnggaranService::class)->assertRkbuWithinChangeRequestPagu($rkbu->fresh(), $changeRequest);
                $changeRequest->update(['rkbu_id' => $rkbu->id, 'status' => 'processed', 'processed_by' => auth()->id(), 'processed_at' => now()]);
            }

            DB::commit();

            return redirect()
                ->route('rkbu.barjas.index')
                ->with(
                    'success',
                    'Data RKBU berhasil disimpan.'
                );
        } catch (\Exception $e) {

            DB::rollBack();
            if ($e instanceof ValidationException) throw $e;
            report($e);

            return back()->withInput()->with('error', 'Data RKBU belum dapat disimpan. Periksa isian lalu coba kembali.');
        }
    }

    public function edit(Request $request, $id)
    {
        $uraian_satu            = UraianSatu::all();
        $uraian_dua             = UraianDua::all();
        $sub_kategori_rkbu      = $this->subKategoriOptions()->get();
        $komponens               = Komponen::all();
        $ppns                   = $this->activePpns();
        $ppn                    = $ppns->first();

        $barjas = RkbuDetailBarjas::with([
            'rkbu',
            'rkbu.workflowInstance',
            'rkbu.subKegiatan',
            'rkbu.sumberDana'
        ])->whereHas('rkbu', function ($query) {
            if (! auth()->user()->hasRole('Administrator') && ! auth()->user()->hasRole('Super Admin')) {
                $this->limitToCurrentPositionRecords($query, false);
            }
        })->findOrFail($id);
        $changeRequest = $this->authorizedChangeRequest($request, 'pergeseran', $barjas->rkbu?->id);
        if ($request->filled('change_request_id') && ! $changeRequest) abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
        abort_unless(in_array($barjas->rkbu?->status, ['draft', 'revision', 'rejected'], true)
            || $changeRequest
            || ($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin')), 403);
        $pengusulService = app(\App\Services\Workflow\RkbuPengusulChangeService::class);
        $originalSubmitterId = $pengusulService->originalSubmitterId($barjas->rkbu);
        $pengusulLocked = $pengusulService->isSubmitted($barjas->rkbu);
        $workflowApproval = null;
        if ($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin')) {
            $pendingApproval = Approval::query()
                ->where('workflow_instance_id', $barjas->rkbu?->workflowInstance?->id)
                ->where('status', 'pending')->where('is_current', true)->latest('sequence')->first();
            if ($pendingApproval) {
                $workflowApproval = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)
                    ->show($pendingApproval->id)->getData(true);
            }
        }
        $pengusulUsers = auth()->user()->hasRole('Super Admin')
            ? User::query()->where(fn($query) => $query->where('status_user', 'aktif')->orWhere('id', $originalSubmitterId))->orderBy('nama')->get(['id', 'nama', 'username'])
            : collect();
        $subKegiatans = (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Administrator'))
            ? SubKegiatan::query()->with('sumber_danas')->orderBy('kode_sub_kegiatan')->get()
            : collect();

        $programs = collect();

        if (auth()->user()->roles->contains('nama_role', 'Administrator')) {

            $programs = Program::orderBy('nama_program')
                ->get();
        }
        $sumberDanaOptions = SumberDana::query()->orderBy('nama_sumber_dana')->get();

        return view(
            'rkbu.rkbu_barjas.create',
            compact(
                'barjas',
                'workflowApproval',
                'programs',
                'komponens',
                'uraian_satu',
                'uraian_dua',
                'sub_kategori_rkbu',
                'ppn',
                'ppns',
                'pengusulUsers',
                'subKegiatans',
                'sumberDanaOptions',
                'changeRequest', 'pengusulLocked', 'originalSubmitterId'
            ),
            ['routePrefix'           => 'rkbu.barjas',]
        );
    }

    public function submit($id)
    {
        abort_unless(auth()->user()?->status_edit === 'aktif', 403, 'Status edit pengguna tidak aktif.');

        $detail = RkbuDetailBarjas::with('rkbu')->findOrFail($id);
        $user = auth()->user();
        abort_unless(($user->hasRole('Super Admin') || ($user->hasRole('Administrator') && $user->status_edit === 'aktif') || $this->hasMatchingActivePosition($detail->rkbu))
            && in_array($detail->rkbu?->status, ['draft', 'revision', 'rejected'], true), 403);

        return $this->workflowApprovalService->submit($id);
    }

    public function destroy(string $id)
    {
        $detail = RkbuDetailBarjas::with('rkbu')->findOrFail($id);
        $rkbu = $detail->rkbu;
        abort_unless($rkbu, 404);
        abort_unless(in_array($rkbu->status, ['draft', 'revision', 'rejected'], true), 403, 'RKBU pada tahap ini tidak dapat dihapus.');

        $user = auth()->user();
        $canDelete = $this->hasMatchingActivePosition($rkbu)
            || $user->hasRole('Super Admin')
            || ($user->hasRole('Administrator') && $user->status_edit === 'aktif');
        abort_unless($canDelete && $user->status_edit === 'aktif', 403);

        $attachments = collect([
            $detail->upload_file_1, $detail->upload_file_2, $detail->upload_file_3,
            $detail->upload_file_4, $detail->upload_file_5,
        ])->filter()->values();

        DB::transaction(fn() => $rkbu->delete());
        $attachments->each(fn($path) => Storage::disk('public')->delete($path));

        return redirect()->route('rkbu.barjas.index')->with('success', 'Data RKBU berhasil dihapus.');
    }

    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'uuid', 'distinct'],
        ]);
        $user = auth()->user();
        abort_unless($user && $user->status_edit === 'aktif', 403, 'Akses perubahan data tidak aktif.');

        $canManageAll = $user->hasRole('Super Admin') || $user->hasRole('Administrator');
        $details = RkbuDetailBarjas::query()
            ->with('rkbu')
            ->whereIn('id', $validated['ids'])
            ->whereHas('rkbu', function ($query) use ($canManageAll) {
                $query->where('tahun_anggaran_id', session('tahun_anggaran_id'))
                    ->whereIn('status', ['draft', 'revision', 'rejected']);
                if (! $canManageAll) $this->limitToCurrentPositionRecords($query, false);
            })
            ->get();

        abort_unless($details->count() === count($validated['ids']), 403, 'Sebagian data tidak ditemukan, tidak berhak dihapus, atau statusnya tidak dapat dihapus.');
        $attachments = $details->flatMap(fn ($detail) => [
            $detail->upload_file_1, $detail->upload_file_2, $detail->upload_file_3,
            $detail->upload_file_4, $detail->upload_file_5,
        ])->filter()->unique()->values();

        DB::transaction(function () use ($details) {
            foreach ($details as $detail) $detail->rkbu->delete();
        });
        $attachments->each(fn ($path) => Storage::disk('public')->delete($path));

        $message = count($validated['ids']) . ' data RKBU berhasil dihapus.';
        if ($request->expectsJson()) return response()->json(['success' => true, 'message' => $message]);

        return redirect()->route('rkbu.barjas.index')->with('success', $message);
    }

    public function bulkSubmit(Request $request)
    {
        abort_unless(auth()->user()?->status_edit === 'aktif', 403, 'Status edit pengguna tidak aktif.');

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'required|string|distinct',
        ]);

        $details = RkbuDetailBarjas::whereIn('id', $validated['ids'])
            ->whereHas('rkbu', function ($query) {
                $query->whereIn('status', ['draft', 'revision', 'rejected']);
                $this->limitToCurrentPositionRecords($query, false);
            })
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($validated['ids'] as $id) {
            if (!$details->has($id)) {
                $results[] = [
                    'id' => $id,
                    'success' => false,
                    'message' => 'Data tidak ditemukan, bukan milik Anda, atau statusnya tidak dapat diajukan.',
                ];
                continue;
            }

            $response = $this->workflowApprovalService->submit($id);
            $payload = $response->getData(true);
            $results[] = [
                'id' => $id,
                'success' => $response->getStatusCode() < 400 && ($payload['success'] ?? false),
                'message' => $payload['message'] ?? 'Pengajuan gagal diproses.',
            ];
        }

        $successCount = collect($results)->where('success', true)->count();

        return response()->json([
            'success' => $successCount === count($results),
            'message' => "{$successCount} dari " . count($results) . ' RKBU berhasil diajukan.',
            'results' => $results,
        ], 200);
    }



    public function update(Request $request, $id)
    {
        if ($request->input('workflow_action') === 'approve') {
            abort_unless($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin'), 403);
        }
        DB::beginTransaction();

        try {

            $detail = RkbuDetailBarjas::with('rkbu')
                ->whereHas('rkbu', function ($query) {
                    if (! auth()->user()->hasRole('Administrator') && ! auth()->user()->hasRole('Super Admin')) {
                        $this->limitToCurrentPositionRecords($query, false);
                    }
                })->findOrFail($id);
            $approvalForAction = null;
            if ($request->input('workflow_action') === 'approve') {
                $approvalForAction = Approval::query()->where('workflow_instance_id', $detail->rkbu?->workflowInstance?->id)
                    ->where('status', 'pending')->where('is_current', true)->latest('sequence')->firstOrFail();
                $approvalData = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)->show($approvalForAction->id)->getData(true);
                if ($approvalData['requiresNextOfficial'] ?? false) {
                    $request->validate(['next_assignment_id' => ['required', Rule::in(collect($approvalData['nextOfficials'])->pluck('id')->all())]]);
                }
            }
            $changeRequest = $this->authorizedChangeRequest($request, 'pergeseran', $detail->rkbu?->id);
            if ($request->filled('change_request_id') && ! $changeRequest) abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
            abort_unless(in_array($detail->rkbu?->status, ['draft', 'revision', 'rejected'], true)
                || $changeRequest
                || ($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin')), 403);

            $linkEcatalog = trim((string) $request->input('link_ekatalog', ''));
            $request->merge(['link_ekatalog' => $linkEcatalog === '' ? null : $linkEcatalog]);

            $request->validate([
                'sub_kategori_rkbu_id' => [
                    'required',
                    'uuid',
                    Rule::in($this->subKategoriOptions()->pluck('id_sub_kategori_rkbu')->all()),
                ],
                'nama_barang'   => 'required|string|max:255',
                'spesifikasi'   => 'nullable|string|max:5000',
                'volume_1'      => 'required|integer|min:1|max:2147483647',
                'volume_2'      => 'nullable|integer|min:1|max:2147483647',
                'satuan_1'      => 'nullable|string|max:100',
                'satuan_2'      => 'nullable|string|max:100',
                'harga_satuan'  => 'required|numeric|min:0|max:9999999999999999',
                'is_ppn'        => 'nullable|boolean',
                'ppn'           => ['nullable', 'numeric', 'min:0', 'max:100', Rule::in(array_merge(['0'], $this->activePpns()->pluck('ppn')->map(fn ($rate) => (string) $rate)->all()))],
                'rating'        => 'nullable|string|max:50',
                'link_ekatalog' => 'nullable|url|max:255',
                'penempatan'    => 'nullable|string|max:255',
                'standar_kebutuhan' => 'nullable|integer|min:0|max:2147483647',
                'eksisting' => 'nullable|integer|min:0|max:2147483647',
                'kondisi_baik' => 'nullable|string|max:255',
                'kondisi_rusak_berat' => 'nullable|string|max:255',

                'upload_file_1' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_2' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_3' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_4' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'upload_file_5' => 'nullable|mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx|max:5120',
                'sub_kegiatan_id' => ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
            ]);
            $sourceFundingId = null;
            if ($request->exists('sumber_dana_id')) {
                abort_unless(
                    (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Administrator')) && ! $changeRequest,
                    403,
                    'Anda tidak berwenang mengubah sumber dana.'
                );
                $sourceFundingId = $request->validate([
                    'sumber_dana_id' => ['required', 'uuid', Rule::exists('sumber_danas', 'id_sumber_dana')],
                ])['sumber_dana_id'];
            }
            if ($changeRequest && $changeRequest->sub_kategori_rkbu_id !== $request->sub_kategori_rkbu_id) {
                abort(403, 'Subkategori harus sesuai dengan permintaan yang telah dikonfirmasi.');
            }

            $newCreatorId = auth()->user()->hasRole('Super Admin')
                ? $request->validate(['created_by' => ['required', Rule::exists('users', 'id')]])['created_by']
                : null;
            if ($newCreatorId) {
                app(\App\Services\Workflow\RkbuPengusulChangeService::class)->assertAllowed($detail->rkbu, $newCreatorId);
            }

            $subKategori = $this->subKategoriOptions()->with('kategori')
                ->findOrFail($request->sub_kategori_rkbu_id);

            $volume1 = (float) $request->volume_1;
            $volume2 = (float) ($request->volume_2 ?? 1);

            $jumlahVolume = $volume1 * $volume2;

            // Keep decimal values from the HTML number input intact.
            $hargaSatuan = (float) $request->input('harga_satuan');

            $ppn = $request->boolean('is_ppn') ? (float) ($request->ppn ?? 0) : 0;

            $subtotal = $jumlahVolume * $hargaSatuan;

            $nilaiPpn = ($subtotal * $ppn) / 100;

            $grossTotal = $subtotal + $nilaiPpn;
            $pergeseranPengurangan = (float) ($detail->pergeseran_pengurangan ?? 0);
            $totalAnggaran = max(0, $grossTotal - $pergeseranPengurangan);

            $uploadFile1 = $detail->upload_file_1;
            $uploadFile2 = $detail->upload_file_2;
            $uploadFile3 = $detail->upload_file_3;
            $uploadFile4 = $detail->upload_file_4;
            $uploadFile5 = $detail->upload_file_5;

            if ($request->hasFile('upload_file_1')) {
                $uploadFile1 = $request->file('upload_file_1')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_2')) {
                $uploadFile2 = $request->file('upload_file_2')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_3')) {
                $uploadFile3 = $request->file('upload_file_3')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_4')) {
                $uploadFile4 = $request->file('upload_file_4')
                    ->store('kap', 'public');
            }

            if ($request->hasFile('upload_file_5')) {
                $uploadFile5 = $request->file('upload_file_5')
                    ->store('kap', 'public');
            }

            $detail->update([
                'nama_barang'       => $request->nama_barang,
                'spesifikasi'       => $request->spesifikasi,
                'volume_1'          => $volume1,
                'satuan_1'          => $request->satuan_1,
                'volume_2'          => $volume2,
                'satuan_2'          => $request->satuan_2,
                'jumlah_volume'     => $jumlahVolume,
                'sisa_vol_rkbu'     => $jumlahVolume,
                'harga_satuan'      => $hargaSatuan,
                'ppn'               => $ppn,
                'pergeseran_pengurangan' => $pergeseranPengurangan,
                'total_anggaran'    => $totalAnggaran,
                'sisa_anggaran_rkbu' => $totalAnggaran,
                'rating'            => $request->rating,
                'link_ekatalog'     => $request->link_ekatalog,
                'penempatan'        => $request->penempatan,
                'standar_kebutuhan' => $request->standar_kebutuhan,
                'eksisting'         => $request->eksisting,
                'kondisi_baik'      => $request->kondisi_baik,
                'kondisi_rusak_berat' => $request->kondisi_rusak_berat,
                'upload_file_1'     => $uploadFile1,
                'upload_file_2'     => $uploadFile2,
                'upload_file_3'     => $uploadFile3,
                'upload_file_4'     => $uploadFile4,
                'upload_file_5'     => $uploadFile5,
                'keterangan_status' => $request->keterangan_status,

            ]);

            $rkbuValues = [
                'jenis_kategori_rkbu_id' => $subKategori->kategori->id_jenis_kategori_rkbu,
                'sub_kategori_rkbu_id' => $subKategori->id_sub_kategori_rkbu,
            ];
            if ($changeRequest) {
                $rkbuValues['sumber_dana_id'] = SumberDana::where('nama_sumber_dana', $changeRequest->jenis_sumber_dana)->firstOrFail()->id_sumber_dana;
            }
            if ($newCreatorId) $rkbuValues['created_by'] = $newCreatorId;
            $detail->rkbu->update($rkbuValues);

            if ($changeRequest) {
                $detail->rkbu->refresh();
                app(\App\Services\Workflow\PaguAnggaranService::class)->assertRkbuWithinChangeRequestPagu($detail->rkbu, $changeRequest);
                $changeRequest->update(['status' => 'processed', 'processed_by' => auth()->id(), 'processed_at' => now()]);
            }

            $subKegiatanChanged = $request->filled('sub_kegiatan_id')
                && $request->sub_kegiatan_id !== $detail->rkbu?->sub_kegiatan_id;
            if (
                (auth()->user()->hasRole('Administrator') || auth()->user()->hasRole('Super Admin'))
                && ! $changeRequest
            ) {
                if ($request->filled('sub_kegiatan_id')) {
                    $subKegiatan = SubKegiatan::findOrFail(
                        $request->sub_kegiatan_id
                    );

                    $detail->rkbu->update([
                        'sub_kegiatan_id' => $subKegiatan->id_sub_kegiatan,
                        'sumber_dana_id' => $subKegiatan->id_sumber_dana,
                    ]);
                } elseif (auth()->user()->hasRole('Super Admin') && $request->exists('sub_kegiatan_id')) {
                    $detail->rkbu->update([
                        'sub_kegiatan_id' => null,
                    ]);
                }
            }
            if ($sourceFundingId !== null && ! $subKegiatanChanged) {
                $detail->rkbu->update(['sumber_dana_id' => $sourceFundingId]);
            }

            DB::commit();

            if ($request->input('workflow_action') === 'approve') {
                abort_unless($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin'), 403);
                $result = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)->approve($request, $approvalForAction->id)->getData(true);
                if (empty($result['success'])) {
                    return back()->withInput()->with('error', $result['message'] ?? 'Persetujuan gagal diproses.');
                }

                return redirect()->route('workflowapproval.index')->with('success', $result['message'] ?? 'RKBU berhasil disetujui dan diteruskan.');
            }

            return redirect()
                ->route('rkbu.barjas.index')
                ->with(
                    'success',
                    'Data berhasil diperbarui'
                );
        } catch (\Exception $e) {

            DB::rollBack();
            if ($e instanceof ValidationException) throw $e;
            report($e);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Perubahan belum dapat disimpan. Periksa isian lalu coba kembali.'
                );
        }
    }

    public function show($id)
    {
        $barjas = RkbuDetailBarjas::with(
            'rkbu.subKategori',
            'rkbu.unit',
            'rkbu.user',
            'rkbu.workflowInstances.approvals.validatorUser',
            'rkbu.workflowInstances.approvals.position',
            'rkbu.workflowInstances.approvals.workflowStep.position',
            'rkbu.workflowInstances.approvals.workflowStep.validatorRole',
            'rkbu.workflowInstances.approvals.logs.user',
            'rkbu.workflowInstances.approvals.logs.position'
        )
            ->whereHas('rkbu', function ($query) {
                if (! auth()->user()->hasRole('Administrator') && ! auth()->user()->hasRole('Super Admin')) {
                    $this->limitToCurrentPositionRecords($query);
                }
            })->findOrFail($id);

        app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)->applyToDetail($barjas);

        $user = auth()->user();
        $canManageRecord = $user->hasRole('Super Admin')
            || ($user->hasRole('Administrator') && $user->status_edit === 'aktif')
            || $this->hasMatchingActivePosition($barjas->rkbu);

        return view('rkbu.rkbu_barjas.show', compact('barjas', 'canManageRecord'));
    }

    private function limitToCurrentPositionRecords($query, bool $includeOwner = true): void
    {
        $user = auth()->user();
        $positionIds = $user->assignments()
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($assignment) => $assignment->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->pluck('position_id');

        if (! $includeOwner && $user->status_edit !== 'aktif') {
            $query->whereRaw('1 = 0');
            return;
        }

        if ($positionIds->isEmpty()) {
            if ($includeOwner) $query->where('created_by', $user->id);
            else $query->whereRaw('1 = 0');
            return;
        }

        $query->where(function ($owner) use ($user, $positionIds, $includeOwner) {
            if ($includeOwner) {
                $owner->where('created_by', $user->id)
                    ->orWhereHas('creator.assignments', fn ($assignment) => $assignment->whereIn('position_id', $positionIds));
            } else {
                $owner->whereHas('creator.assignments', fn ($assignment) => $assignment->whereIn('position_id', $positionIds));
            }
            $owner->orWhereHas('subKategoriRkbu.positionSubKategoriRkbus', fn ($mapping) => $mapping->whereIn('position_id', $positionIds));
        });
    }

    private function hasMatchingActivePosition($rkbu): bool
    {
        if (! $rkbu || auth()->user()->status_edit !== 'aktif') return false;
        $positionIds = auth()->user()->assignments()
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($assignment) => $assignment->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->pluck('position_id');

        return $positionIds->isNotEmpty()
            && ((bool) $rkbu->creator?->assignments?->contains(fn ($assignment) => $positionIds->contains($assignment->position_id))
                || (bool) $rkbu->subKategoriRkbu?->positionSubKategoriRkbus?->contains(fn ($mapping) => $positionIds->contains($mapping->position_id)));
    }

    private function authorizedChangeRequest(Request $request, string $type, ?string $rkbuId = null): ?RkbuChangeRequest
    {
        $user = $request->user();
        $id = $request->input('change_request_id') ?? $request->query('change_request_id');
        if (! $user?->hasRole('Operator') || $user->status_edit !== 'aktif' || ! $id) return null;

        return RkbuChangeRequest::query()
            ->whereKey($id)
            ->where('requested_by', $user->id)
            ->where('tahun_anggaran_id', Session::get('tahun_anggaran_id'))
            ->where('module', 'barjas')
            ->where('jenis_permintaan', $type)
            ->where('status', 'confirmed')
            ->when($rkbuId, fn ($query) => $query->where('rkbu_id', $rkbuId))
            ->first();
    }

    private function generateNomorRkbu()
    {
        $tahun = now()->year;
        $last = Rkbu::query()
            ->where('nomor_rkbu', 'like', "RKBU-{$tahun}-%")
            ->pluck('nomor_rkbu')
            ->map(function ($number) use ($tahun) {
                return preg_match('/^RKBU-' . preg_quote((string) $tahun, '/') . '-(\d+)$/', (string) $number, $matches)
                    ? (int) $matches[1]
                    : 0;
            })->max() ?? 0;

        do {
            $number = sprintf('RKBU-%s-%04d', $tahun, ++$last);
        } while (Rkbu::where('nomor_rkbu', $number)->exists());

        return $number;
    }

    // public function submit($id)
    // {
    //     DB::beginTransaction();

    //     try {

    //         /**
    //          * Ambil Detail RKBU beserta Header RKBU
    //          */
    //         $detail = RkbuDetailBarjas::with('rkbu')
    //             ->findOrFail($id);

    //         $rkbu = $detail->rkbu;

    //         if (!$rkbu) {
    //             throw new \Exception('Data RKBU tidak ditemukan.');
    //         }

    //         /**
    //          * Status hanya boleh Draft / Revision
    //          */
    //         if (!in_array($rkbu->status, ['draft', 'revision'])) {
    //             throw new \Exception('RKBU sudah diajukan.');
    //         }

    //         /**
    //          * Workflow RKBU
    //          */
    //         $workflow = Workflow::where('modul', 'RKBU')->first();

    //         if (!$workflow) {
    //             throw new \Exception('Workflow RKBU belum dibuat.');
    //         }

    //         /**
    //          * Step Pertama Workflow
    //          */
    //         $step = WorkflowStep::where('workflow_id', $workflow->id)
    //             ->where('step_order', 1)
    //             ->first();

    //         if (!$step) {
    //             throw new \Exception('Workflow Step pertama belum dibuat.');
    //         }

    //         /**
    //          * User Pengaju
    //          */
    //         $pengaju = User::with('position')
    //             ->findOrFail(auth()->id());

    //         if (!$pengaju->position) {
    //             throw new \Exception('User belum memiliki jabatan.');
    //         }

    //         /**
    //          * Posisi Pengaju
    //          */
    //         $currentPosition = $pengaju->position;

    //         /**
    //          * Cari Atasan Langsung
    //          */
    //         if (!$currentPosition->parent_id) {
    //             throw new \Exception(
    //                 'Posisi "' .
    //                     $currentPosition->nama_jabatan .
    //                     '" belum memiliki atasan.'
    //             );
    //         }

    //         $parentPosition = Position::find(
    //             $currentPosition->parent_id
    //         );

    //         if (!$parentPosition) {
    //             throw new \Exception(
    //                 'Data atasan tidak ditemukan.'
    //             );
    //         }

    //         /**
    //          * Cari User Pada Posisi Atasan
    //          */
    //         $validatorUser = User::where(
    //             'position_id',
    //             $parentPosition->id
    //         )->first();

    //         if (!$validatorUser) {

    //             throw new \Exception(
    //                 'Belum ada user pada jabatan : '
    //                     . $parentPosition->nama_jabatan
    //             );
    //         }

    //         /**
    //          * Buat Workflow Instance
    //          */
    //         $instance = WorkflowInstance::create([

    //             'workflow_id' => $workflow->id,

    //             'dokumen_id' => $rkbu->id,

    //             'dokumen_type' => 'rkbu',

    //             'status' => 'proses'

    //         ]);

    //         /**
    //          * Update RKBU
    //          */
    //         $rkbu->update([

    //             'workflow_instance_id' => $instance->id,

    //             'status' => 'proses'

    //         ]);

    //         /**
    //          * Approval Pertama
    //          * Validator = Atasan Langsung
    //          */
    //         Approval::create([

    //             'workflow_instance_id' => $instance->id,

    //             'workflow_step_id' => $step->id,

    //             'validator_role_id' => $step->validator_role_id, // boleh dihapus jika sudah tidak dipakai

    //             'validator_user_id' => $validatorUser->id,

    //             'status' => 'pending'

    //         ]);

    //         DB::commit();

    //         return response()->json([

    //             'success' => true,

    //             'message' => 'RKBU berhasil diajukan.'

    //         ]);
    //     } catch (\Exception $e) {

    //         DB::rollBack();

    //         return response()->json([

    //             'success' => false,

    //             'message' => $e->getMessage()

    //         ], 500);
    //     }
    // }

    // public function submit($id)
    // {

    //     DB::beginTransaction();

    //     try {

    //         $detail = RkbuDetailBarjas::with('rkbu')
    //             ->findOrFail($id);

    //         $rkbu = $detail->rkbu;

    //         if (!$rkbu) {
    //             throw new \Exception('Data RKBU tidak ditemukan');
    //         }

    //         if (!in_array($rkbu->status, ['draft', 'revision'])) {
    //             throw new \Exception('RKBU sudah diproses');
    //         }

    //         $workflow = Workflow::where('modul', 'RKBU')->first();

    //         if (!$workflow) {
    //             throw new \Exception('Workflow RKBU belum dibuat');
    //         }


    //         $step = WorkflowStep::with('validatorRole')
    //             ->where('workflow_id', $workflow->id)
    //             ->orderBy('step_order')
    //             ->first();



    //         if (!$step) {
    //             throw new \Exception('Workflow step belum dibuat');
    //         }

    //         $pengaju = User::with('position')
    //             ->findOrFail(auth()->id());

    //         $currentPosition = $pengaju->position;

    //         if (!$currentPosition) {
    //             throw new \Exception('Posisi user tidak ditemukan');
    //         }

    //         $parentPosition = Position::find(
    //             $currentPosition->parent_id
    //         );

    //         if (!$parentPosition) {
    //             throw new \Exception(
    //                 'Parent posisi tidak ditemukan'
    //             );
    //         }

    //         $validatorUser = User::where(
    //             'position_id',
    //             $parentPosition->id
    //         )->first();

    //         if (!$validatorUser) {
    //             throw new \Exception(
    //                 'Validator tidak ditemukan pada posisi '
    //                     . $parentPosition->nama_jabatan
    //             );
    //         }

    //         // $validator = UserValidatorRole::where(
    //         //     'validator_role_id',
    //         //     $step->validator_role_id
    //         // )
    //         //     ->where('is_active', 1)
    //         //     ->first();


    //         // if (!$validator) {
    //         //     throw new \Exception(
    //         //         'Belum ada user validator aktif untuk role: ' .
    //         //             optional($step->validatorRole)->nama_validator
    //         //     );
    //         // }


    //         /**
    //          * Buat workflow instance
    //          */
    //         $instance = WorkflowInstance::create([
    //             'workflow_id'   => $workflow->id,
    //             'dokumen_id'    => $rkbu->id,
    //             'dokumen_type'  => 'rkbu',
    //             'status'        => 'proses'
    //         ]);

    //         /**
    //          * Update RKBU
    //          */
    //         $rkbu->update([
    //             'workflow_instance_id' => $instance->id,
    //             'status'               => 'proses'
    //         ]);

    //         Approval::create([
    //             'workflow_instance_id' => $instance->id,
    //             'workflow_step_id'     => $step->id,
    //             'validator_role_id'    => $step->validator_role_id,
    //             'validator_user_id'    => $validatorUser->id,
    //             'status'               => 'pending'
    //         ]);

    //         // Approval::create([
    //         //     'workflow_instance_id' => $instance->id,
    //         //     'workflow_step_id'     => $step->id,
    //         //     'validator_role_id'    => $step->validator_role_id,
    //         //     'validator_user_id'    => $validator->user_id,
    //         //     'status'               => 'pending'
    //         // ]);

    //         DB::commit();

    //         return response()->json([
    //             'success' => true,
    //             'message' => 'RKBU berhasil diajukan'
    //         ]);
    //     } catch (\Exception $e) {

    //         DB::rollBack();

    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage()
    //         ], 500);
    //     }
    // }

    private function activePpns()
    {
        return Ppn::query()
            ->whereRaw('LOWER(TRIM(status)) = ?', ['aktif'])
            ->get()
            ->sortBy(fn ($item) => (float) $item->ppn)
            ->values();
    }

    private function subKategoriOptions()
    {
        return SubKategoriRkbu::query()->forJenisKategori('Barang Jasa');
    }
}
