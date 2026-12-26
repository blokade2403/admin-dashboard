<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\Komponen;
use App\Models\MasterBackend\SettingInput\Ppn;
use App\Models\MasterBackend\SettingInput\UraianSatu;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingRkbu\SubKegiatan;
use App\Models\MasterBackend\SettingRkbu\SumberDana;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\Rkbu\RkbuDetailModalAlkes;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\WorkFlow\Approval;
use App\Models\MasterBackend\UserProfil\User;
use App\Support\Rkbu\RkbuListFilters;
use App\Services\Workflow\WorkflowApprovalService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RkbuModuleController extends Controller
{
    private const FILE_FIELDS = [
        'upload_file_1',
        'upload_file_2',
        'upload_file_3',
        'upload_file_4',
        'upload_file_5',
    ];

    private const MODULES = [
        'pegawai' => [
            'route' => 'pegawai',
            'title' => 'RKBU Pegawai',
            'model' => RkbuDetailPegawai::class,
            'jenis_kategori' => 'Pegawai',
            'quantity' => 'koefisien_remunerasi',
            'fields' => [
                ['name' => 'nama_pegawai', 'label' => 'Nama Pegawai', 'type' => 'text'],
                ['name' => 'nip', 'label' => 'NIP', 'type' => 'text'],
                ['name' => 'bulan', 'label' => 'Bulan', 'type' => 'number', 'required' => true, 'min' => 1],
                ['name' => 'tempat_lahir', 'label' => 'Tempat Lahir', 'type' => 'text'],
                ['name' => 'tanggal_lahir', 'label' => 'Tanggal Lahir', 'type' => 'date'],
                ['name' => 'pendidikan', 'label' => 'Pendidikan', 'type' => 'text'],
                ['name' => 'jabatan', 'label' => 'Jabatan', 'type' => 'text'],
                ['name' => 'status_kawin', 'label' => 'Status Kawin', 'type' => 'text'],
                ['name' => 'nomor_kontrak', 'label' => 'Nomor Kontrak', 'type' => 'text'],
                ['name' => 'tmt_pegawai', 'label' => 'TMT Pegawai', 'type' => 'date'],
                ['name' => 'bulan_tmt', 'label' => 'Bulan TMT', 'type' => 'number'],
                ['name' => 'tahun_tmt', 'label' => 'Tahun TMT', 'type' => 'number'],
                ['name' => 'gaji_pokok', 'label' => 'Gaji Pokok', 'type' => 'number'],
                ['name' => 'remunerasi', 'label' => 'Remunerasi', 'type' => 'number'],
                ['name' => 'koefisien_remunerasi', 'label' => 'Koefisien Remunerasi', 'type' => 'number', 'required' => true, 'min' => 0.01],
                ['name' => 'koefisien_gaji', 'label' => 'Koefisien Gaji', 'type' => 'number', 'required' => true, 'min' => 0.01],
                ['name' => 'bpjs_kesehatan', 'label' => 'BPJS Kesehatan (%)', 'type' => 'number'],
                ['name' => 'bpjs_tk', 'label' => 'BPJS Ketenagakerjaan (%)', 'type' => 'number'],
                ['name' => 'bpjs_jht', 'label' => 'BPJS JHT (%)', 'type' => 'number'],
            ],
            'columns' => [
                'nama_pegawai' => 'Nama Pegawai',
                'jabatan' => 'Jabatan',
                'jumlah_volume' => 'Jumlah Bulan',
                'total_anggaran' => 'Total Anggaran',
            ],
        ],
        'persediaan' => [
            'route' => 'persediaan',
            'title' => 'RKBU Persediaan',
            'model' => RkbuDetailPersediaan::class,
            'quantity' => 'rencana_pengadaan_tahun_x1',
            'fields' => [
                ['name' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text', 'required' => true],
                ['name' => 'spesifikasi', 'label' => 'Spesifikasi', 'type' => 'textarea'],
                ['name' => 'satuan_1', 'label' => 'Satuan', 'type' => 'text'],
                ['name' => 'harga_satuan', 'label' => 'Harga Satuan', 'type' => 'number', 'required' => true],
                ['name' => 'ppn', 'label' => 'PPN (%)', 'type' => 'number'],
                ['name' => 'rating', 'label' => 'Rating', 'type' => 'text'],
                ['name' => 'link_ekatalog', 'label' => 'Link E-Katalog', 'type' => 'url'],
                ['name' => 'penempatan', 'label' => 'Penempatan', 'type' => 'text'],
                ['name' => 'stok', 'label' => 'Stok', 'type' => 'number', 'required' => true],
                ['name' => 'rata_rata_pemakaian', 'label' => 'Rata-rata Pemakaian', 'type' => 'number'],
                ['name' => 'kebutuhan_per_bulan', 'label' => 'Kebutuhan per Bulan', 'type' => 'number'],
                ['name' => 'buffer', 'label' => 'Buffer', 'type' => 'number'],
                ['name' => 'pengadaan_sebelumnya', 'label' => 'Pengadaan Sebelumnya', 'type' => 'number'],
                ['name' => 'proyeksi_sisa_stok', 'label' => 'Proyeksi Sisa Stok', 'type' => 'number'],
                ['name' => 'kebutuhan_plus_buffer', 'label' => 'Kebutuhan + Buffer', 'type' => 'number'],
                ['name' => 'kebutuhan_tahun_x1', 'label' => 'Kebutuhan Tahun X1', 'type' => 'number'],
                ['name' => 'rencana_pengadaan_tahun_x1', 'label' => 'Rencana Pengadaan Tahun X1', 'type' => 'number', 'required' => true, 'min' => 1],
                ['name' => 'is_ppn', 'label' => 'Dikenakan PPN', 'type' => 'checkbox'],
                ['name' => 'keterangan_status', 'label' => 'Keterangan Status', 'type' => 'text'],
                ['name' => 'upload_file_1', 'label' => 'Lampiran KAP 1', 'type' => 'file'],
                ['name' => 'upload_file_2', 'label' => 'Lampiran KAP 2', 'type' => 'file'],
                ['name' => 'upload_file_3', 'label' => 'Lampiran KAP 3', 'type' => 'file'],
                ['name' => 'upload_file_4', 'label' => 'Lampiran KAP 4', 'type' => 'file'],
                ['name' => 'upload_file_5', 'label' => 'Lampiran KAP 5', 'type' => 'file'],
            ],
            'columns' => [
                'nama_barang' => 'Nama Barang',
                'jumlah_volume' => 'Jumlah Volume',
                'harga_satuan' => 'Harga Satuan',
                'total_anggaran' => 'Total Anggaran',
            ],
        ],
        'modal_kantor' => [
            'route' => 'modal_kantor',
            'title' => 'RKBU Modal Kantor',
            'model' => RkbuDetailModal::class,
            'jenis_kategori' => 'Modal Kantor',
            'category' => ['kantor', 'peralatan kantor'],
            'quantity' => 'volume',
            'fields' => self::MODAL_FIELDS,
            'columns' => [
                'nama_barang' => 'Nama Barang',
                'jumlah_volume' => 'Jumlah Volume',
                'harga_satuan' => 'Harga Satuan',
                'total_anggaran' => 'Total Anggaran',
            ],
        ],
        'modal_alkes' => [
            'route' => 'modal_alkes',
            'title' => 'RKBU Modal Alkes',
            'model' => RkbuDetailModalAlkes::class,
            'category' => ['alkes', 'alat kesehatan'],
            'quantity' => 'volume',
            'fields' => self::MODAL_FIELDS,
            'columns' => [
                'nama_barang' => 'Nama Barang',
                'jumlah_volume' => 'Jumlah Volume',
                'harga_satuan' => 'Harga Satuan',
                'total_anggaran' => 'Total Anggaran',
            ],
        ],
    ];

    public static function changeRequestFields(string $module): array
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        return self::MODULES[$module]['fields'];
    }

    private const MODAL_FIELDS = [
        ['name' => 'nama_barang', 'label' => 'Nama Barang', 'type' => 'text', 'required' => true],
        ['name' => 'spesifikasi', 'label' => 'Spesifikasi', 'type' => 'textarea'],
        ['name' => 'volume_1', 'label' => 'Volume 1', 'type' => 'number', 'required' => true, 'min' => 1],
        ['name' => 'satuan_1', 'label' => 'Satuan 1', 'type' => 'text'],
        ['name' => 'volume_2', 'label' => 'Volume 2', 'type' => 'number', 'min' => 1],
        ['name' => 'satuan_2', 'label' => 'Satuan 2', 'type' => 'text'],
        ['name' => 'harga_satuan', 'label' => 'Harga Satuan', 'type' => 'number', 'required' => true],
        ['name' => 'ppn', 'label' => 'PPN (%)', 'type' => 'number'],
        ['name' => 'rating', 'label' => 'Rating', 'type' => 'text'],
        ['name' => 'link_ekatalog', 'label' => 'Link E-Katalog', 'type' => 'url'],
        ['name' => 'penempatan', 'label' => 'Penempatan', 'type' => 'text'],
        ['name' => 'standar_kebutuhan', 'label' => 'Standar Kebutuhan', 'type' => 'number', 'required' => true],
        ['name' => 'eksisting', 'label' => 'Eksisting', 'type' => 'number', 'required' => true],
        ['name' => 'kondisi_baik', 'label' => 'Kondisi Baik', 'type' => 'number', 'required' => true],
        ['name' => 'kondisi_rusak_berat', 'label' => 'Kondisi Rusak Berat', 'type' => 'number', 'required' => true],
        ['name' => 'keterangan_status', 'label' => 'Keterangan Status', 'type' => 'text'],
        ['name' => 'latar_belakang', 'label' => 'Latar Belakang', 'type' => 'textarea', 'required' => true],
        ['name' => 'pembahasan_analisis', 'label' => 'Pembahasan Analisis', 'type' => 'textarea', 'required' => true],
        ['name' => 'maksud_tujuan', 'label' => 'Maksud & Tujuan', 'type' => 'textarea', 'required' => true],
        ['name' => 'target_sasaran', 'label' => 'Target & Sasaran', 'type' => 'textarea', 'required' => true],
        ['name' => 'user_pengguna', 'label' => 'Pengguna Barang', 'type' => 'text', 'required' => true],
        ['name' => 'upload_file_1', 'label' => 'Lampiran KAP 1', 'type' => 'file'],
        ['name' => 'upload_file_2', 'label' => 'Lampiran KAP 2', 'type' => 'file'],
        ['name' => 'upload_file_3', 'label' => 'Lampiran KAP 3', 'type' => 'file'],
        ['name' => 'upload_file_4', 'label' => 'Lampiran KAP 4', 'type' => 'file'],
        ['name' => 'upload_file_5', 'label' => 'Lampiran KAP 5', 'type' => 'file'],
    ];

    public function index(Request $request)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $detailRelation = match ($config['model']) {
            RkbuDetailPegawai::class => 'detailPegawai',
            RkbuDetailPersediaan::class => 'detailPersediaan',
            RkbuDetailModal::class => 'detailModal',
            RkbuDetailModalAlkes::class => 'detailModalAlkes',
            default => 'detailBarjas',
        };
        $filters = $request->validate([
            'sub_kategori_rkbu_id' => ['nullable', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'sumber_dana_id' => ['nullable', 'uuid', 'exists:sumber_danas,id_sumber_dana'],
            'approval_status' => ['nullable', Rule::in(array_keys(RkbuListFilters::APPROVAL_STATUSES))],
            'pengusul_id' => ['nullable', 'uuid', 'exists:users,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $subcategories = RkbuListFilters::availableSubcategories(
            $this->subcategories($module),
            $detailRelation
        );
        $selectedSubcategory = $filters['sub_kategori_rkbu_id'] ?? null;

        abort_if(
            $selectedSubcategory && ! $subcategories->contains('id_sub_kategori_rkbu', $selectedSubcategory),
            404
        );

        $model = $config['model'];

        $recordsQuery = $this->visibleRecords($module)
            ->when($selectedSubcategory, fn(Builder $query) => $query->whereHas(
                'rkbu',
                fn(Builder $rkbuQuery) => $rkbuQuery->where('sub_kategori_rkbu_id', $selectedSubcategory)
            ))
            ->when($filters['sumber_dana_id'] ?? null, fn(Builder $query, $sourceId) => $query->whereHas('rkbu', fn(Builder $rkbuQuery) => $rkbuQuery->where('sumber_dana_id', $sourceId)))
            ->when(auth()->user()->hasRole('Super Admin') && !empty($filters['pengusul_id']), fn(Builder $query) => $query->whereHas('rkbu', fn(Builder $rkbuQuery) => $rkbuQuery->where('created_by', $filters['pengusul_id'])))
            ->when($request->filled('q'), function (Builder $query) use ($request, $config) {
                $term = trim((string) $request->input('q'));
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $query->where(function (Builder $search) use ($like, $config) {
                    foreach (array_keys($config['columns']) as $column) {
                        if ($column === 'jumlah_volume' || $column === 'total_anggaran') continue;
                        $search->orWhere($column, 'like', $like);
                    }
                    if ($config['model'] !== RkbuDetailPegawai::class) {
                        $search->orWhere('spesifikasi', 'like', $like);
                    }
                    $search->orWhereHas('rkbu', fn(Builder $rkbu) => $rkbu
                        ->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('subKategoriRkbu', fn(Builder $sub) => $sub
                            ->where('kode_sub_kategori_rkbu', 'like', $like)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $like))
                        ->orWhereHas('creator', fn(Builder $user) => $user->where('nama', 'like', $like)));
                });
            })
            ->with(['rkbu.subKategoriRkbu.positionSubKategoriRkbus', 'rkbu.unit', 'rkbu.sumberDana', 'rkbu.creator.assignments'])
            ->when($filters['approval_status'] ?? null, fn(Builder $query, $status) => $query->whereHas('rkbu', fn(Builder $rkbu) => $rkbu->where('status', $status)))
            ->latest();
        $totalValue = (clone $recordsQuery)->sum('total_anggaran');
        $records = $recordsQuery
            ->paginate((int) $request->input('per_page', 15) === 25 ? 25 : ((int) $request->input('per_page', 15) === 50 ? 50 : 15))
            ->withQueryString();

        if (auth()->user()->hasRole('Operator') && $records->getCollection()->isNotEmpty()) {
            $confirmedShiftRequests = RkbuChangeRequest::query()
                ->where('requested_by', auth()->id())
                ->where('tahun_anggaran_id', Session::get('tahun_anggaran_id'))
                ->where('module', $module)
                ->where('jenis_permintaan', 'pergeseran')
                ->where('status', 'confirmed')
                ->whereIn('rkbu_id', $records->getCollection()->map(fn ($record) => $record->rkbu?->id)->filter()->unique())
                ->get()->keyBy('rkbu_id');
            $records->getCollection()->each(function ($record) use ($confirmedShiftRequests) {
                $record->confirmed_change_request_id = $confirmedShiftRequests->get($record->rkbu?->id)?->id;
            });
        }

        $records->getCollection()->each(function ($record) {
            $record->can_manage_current_position = $this->canManageAllRecords() || $this->hasMatchingActivePosition($record->rkbu);
        });

        return view('rkbu.modules.index', compact('config', 'records', 'subcategories', 'selectedSubcategory', 'filters', 'totalValue'), [
            'title' => $config['title'],
            'routePrefix' => 'rkbu.' . $config['route'],
            'sumberDanaOptions' => SumberDana::query()->orderBy('nama_sumber_dana')->get(),
            'pengusulOptions' => auth()->user()->hasRole('Super Admin') ? RkbuListFilters::availablePengusuls($detailRelation) : collect(),
            'canManageRecords' => $this->canManageAllRecords(),
        ]);
    }

    public function create(Request $request)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $subcategories = $this->subcategories($module)->get();
        $changeRequest = $this->authorizedChangeRequest($request, $module, 'penambahan');

        return view('rkbu.modules.form', [
            'config' => $config,
            'record' => null,
            'changeRequest' => $changeRequest,
            'subcategories' => $subcategories,
            'action' => route('rkbu.' . $config['route'] . '.store'),
            'method' => 'POST',
            ...$this->formOptions($config),
        ]);
    }

    public function store(Request $request)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $validated = $request->validate($this->rules($config) + [
            'sub_kategori_rkbu_id' => ['required', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
        ]);
        $changeRequest = $this->authorizedChangeRequest($request, $module, 'penambahan');
        if ($request->filled('change_request_id') && (! $changeRequest || $changeRequest->sub_kategori_rkbu_id !== $validated['sub_kategori_rkbu_id'])) {
            abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
        }

        $subcategory = $this->subcategories($module)
            ->findOrFail($validated['sub_kategori_rkbu_id']);
        $category = $subcategory->kategori;
        $categoryType = $category?->jenis_kategori_rkbu;

        abort_if(! $category || ! $categoryType, 422, 'Kategori RKBU tidak lengkap.');

        $record = DB::transaction(function () use ($request, $config, $subcategory, $category, $categoryType, $changeRequest) {
            // $sumberDana = SumberDana::query()->firstOrFail();
            $sumberDana = SumberDana::where('nama_sumber_dana', $changeRequest?->jenis_sumber_dana ?? 'BLUD')->firstOrFail();
            $tahunAnggaranId = Session::get('tahun_anggaran_id');
            $unitId = data_get($changeRequest?->detail_payload, 'target_unit_id') ?? Session::get('unit_id');

            abort_if(! $tahunAnggaranId || ! $unitId, 422, 'Tahun anggaran atau unit kerja belum dipilih.');

            $rkbu = Rkbu::create([
                'id' => (string) Str::uuid(),
                'nomor_rkbu' => $this->generateNomorRkbu(),
                'tahun_anggaran_id' => $tahunAnggaranId,
                'unit_id' => $unitId,
                'sumber_dana_id' => $sumberDana->id_sumber_dana,
                'jenis_belanja_id' => $categoryType->id_jenis_belanja,
                'jenis_kategori_rkbu_id' => $category->id_jenis_kategori_rkbu,
                'sub_kategori_rkbu_id' => $subcategory->id_sub_kategori_rkbu,
                'created_by' => auth()->id(),
                'status' => 'draft',
            ]);

            $values = $this->detailValues($request, $config);
            if ($changeRequest) {
                foreach (self::FILE_FIELDS as $fileField) {
                    if (! $request->hasFile($fileField) && ! empty($changeRequest->detail_payload[$fileField])) {
                        $values[$fileField] = $changeRequest->detail_payload[$fileField];
                    }
                }
            }
            $values['id'] = (string) Str::uuid();
            $values['rkbu_id'] = $rkbu->id;

            $record = $config['model']::create($values);
            if ($changeRequest) {
                app(\App\Services\Workflow\PaguAnggaranService::class)->assertRkbuWithinChangeRequestPagu($rkbu->fresh(), $changeRequest);
                $changeRequest->update(['rkbu_id' => $rkbu->id, 'status' => 'processed', 'processed_by' => auth()->id(), 'processed_at' => now()]);
            }

            return $record;
        });

        return redirect()
            ->route('rkbu.' . $config['route'] . '.index')
            ->with('success', 'Data berhasil disimpan.');
    }

    public function show(Request $request, string $id)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $record = $this->visibleRecords($module)->with([
            'rkbu',
            'rkbu.workflowInstances.approvals.validatorUser',
            'rkbu.workflowInstances.approvals.position',
            'rkbu.workflowInstances.approvals.workflowStep.position',
            'rkbu.workflowInstances.approvals.workflowStep.validatorRole',
            'rkbu.workflowInstances.approvals.logs.user',
            'rkbu.workflowInstances.approvals.logs.position',
        ])->findOrFail($id);

        app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)->applyToDetail($record);

        $canManageRecord = $this->canManageAllRecords() || $this->hasMatchingActivePosition($record->rkbu);

        return view('rkbu.modules.show', compact('config', 'record', 'canManageRecord'));
    }

    public function edit(Request $request, string $id)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $record = $this->editableRecord($module, $id);
        $changeRequest = $this->authorizedChangeRequest($request, $module, 'pergeseran', $record->rkbu?->id);
        if ($request->filled('change_request_id') && ! $changeRequest) {
            abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
        }
        $action = route('rkbu.' . $config['route'] . '.update', $record->id);
        if ($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin')) {
            $action .= '?workflow_approval=1';
        }
        $pengusulService = app(\App\Services\Workflow\RkbuPengusulChangeService::class);
        $originalSubmitterId = $pengusulService->originalSubmitterId($record->rkbu);
        $workflowApproval = null;
        if ($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin')) {
            $pendingApproval = Approval::query()
                ->where('workflow_instance_id', $record->rkbu?->workflowInstance?->id)
                ->where('status', 'pending')->where('is_current', true)->latest('sequence')->first();
            if ($pendingApproval) {
                $workflowApproval = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)
                    ->show($pendingApproval->id)->getData(true);
            }
        }

        return view('rkbu.modules.form', [
            'config' => $config,
            'record' => $record,
            'workflowApproval' => $workflowApproval,
            'changeRequest' => $changeRequest,
            'subcategories' => $changeRequest ? $this->subcategories($module)->get() : collect(),
            'action' => $action,
            'method' => 'PUT',
            'pengusulLocked' => $pengusulService->isSubmitted($record->rkbu),
            'originalSubmitterId' => $originalSubmitterId,
            'sumberDanaOptions' => (auth()->user()->hasRole('Super Admin') || auth()->user()->hasRole('Administrator'))
                ? SumberDana::query()->orderBy('nama_sumber_dana')->get()
                : collect(),
            'pengusulUsers' => auth()->user()->hasRole('Super Admin') && in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true)
                ? User::query()->where(fn (Builder $query) => $query->where('status_user', 'aktif')->orWhere('id', $originalSubmitterId))->orderBy('nama')->get(['id', 'nama'])
                : collect(),
            'subKegiatans' => auth()->user()->hasRole('Super Admin')
                ? SubKegiatan::query()->with('sumber_danas')->orderBy('kode_sub_kegiatan')->get()
                : collect(),
            ...$this->formOptions($config),
        ]);
    }

    public function update(Request $request, string $id)
    {
        $approvalForAction = null;
        if ($request->input('workflow_action') === 'approve') {
            abort_unless($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin'), 403);
        }
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $record = $this->editableRecord($module, $id);
        if ($request->input('workflow_action') === 'approve') {
            $approvalForAction = Approval::query()->where('workflow_instance_id', $record->rkbu?->workflowInstance?->id)
                ->where('status', 'pending')->where('is_current', true)->latest('sequence')->firstOrFail();
            $approvalData = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)->show($approvalForAction->id)->getData(true);
            if ($approvalData['requiresNextOfficial'] ?? false) {
                $request->validate(['next_assignment_id' => ['required', Rule::in(collect($approvalData['nextOfficials'])->pluck('id')->all())]]);
            }
        }
        $changeRequest = $this->authorizedChangeRequest($request, $module, 'pergeseran', $record->rkbu?->id);
        if ($request->filled('change_request_id') && ! $changeRequest) {
            abort(403, 'Permintaan perubahan tidak sesuai atau sudah tidak berlaku.');
        }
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
        $request->validate($this->rules($config));
        $validated = [];
        if ($changeRequest) {
            $validated = $request->validate([
                'sub_kategori_rkbu_id' => ['required', 'uuid', Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu')],
            ]);
            abort_unless($validated['sub_kategori_rkbu_id'] === $changeRequest->sub_kategori_rkbu_id, 403, 'Subkategori harus sesuai dengan permintaan yang telah dikonfirmasi.');
        }
        $originalSubmitterId = app(\App\Services\Workflow\RkbuPengusulChangeService::class)->originalSubmitterId($record->rkbu);
        $newCreatorId = auth()->user()->hasRole('Super Admin') && in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true)
            ? $request->validate(['created_by' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('status_user', 'aktif')->orWhere('id', $originalSubmitterId))]])['created_by']
            : null;
        if ($newCreatorId) {
            app(\App\Services\Workflow\RkbuPengusulChangeService::class)->assertAllowed($record->rkbu, $newCreatorId);
        }
        $subKegiatanUpdate = null;
        $shouldUpdateSubKegiatan = false;
        if (auth()->user()->hasRole('Super Admin') && ! $changeRequest && $request->exists('sub_kegiatan_id')) {
            $tagValidated = $request->validate([
                'sub_kegiatan_id' => ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
            ]);
            $shouldUpdateSubKegiatan = true;
            $subKegiatanUpdate = ! empty($tagValidated['sub_kegiatan_id'])
                ? SubKegiatan::findOrFail($tagValidated['sub_kegiatan_id'])
                : null;
        }

        $previousFiles = [];
        foreach (self::FILE_FIELDS as $fileField) {
            $previousFiles[$fileField] = $record->{$fileField};
        }
        $originalSubKegiatanId = $record->rkbu?->sub_kegiatan_id;

        DB::transaction(function () use ($request, $record, $config, $newCreatorId, $changeRequest, $validated, $shouldUpdateSubKegiatan, $subKegiatanUpdate, $sourceFundingId, $originalSubKegiatanId) {
            $record->update($this->detailValues($request, $config, $record));
            if ($changeRequest) {
                $subcategory = $this->subcategories($config['route'])->findOrFail($validated['sub_kategori_rkbu_id']);
                $sumberDana = SumberDana::where('nama_sumber_dana', $changeRequest->jenis_sumber_dana)->firstOrFail();
                $record->rkbu->update([
                    'sub_kategori_rkbu_id' => $subcategory->id_sub_kategori_rkbu,
                    'jenis_kategori_rkbu_id' => $subcategory->kategori?->id_jenis_kategori_rkbu,
                    'sumber_dana_id' => $sumberDana->id_sumber_dana,
                ]);
                $record->rkbu->refresh();
                app(\App\Services\Workflow\PaguAnggaranService::class)->assertRkbuWithinChangeRequestPagu($record->rkbu, $changeRequest);
                $changeRequest->update(['status' => 'processed', 'processed_by' => auth()->id(), 'processed_at' => now()]);
            }
            if ($newCreatorId) {
                $record->rkbu->update(['created_by' => $newCreatorId]);
            }
            if ($shouldUpdateSubKegiatan) {
                $record->rkbu->update($subKegiatanUpdate
                    ? [
                        'sub_kegiatan_id' => $subKegiatanUpdate->id_sub_kegiatan,
                        'sumber_dana_id' => $subKegiatanUpdate->id_sumber_dana,
                    ]
                    : ['sub_kegiatan_id' => null]);
            }
            $subKegiatanChanged = $shouldUpdateSubKegiatan
                && $subKegiatanUpdate !== null
                && $subKegiatanUpdate->id_sub_kegiatan !== $originalSubKegiatanId;
            if ($sourceFundingId !== null && ! $subKegiatanChanged) {
                $record->rkbu->update(['sumber_dana_id' => $sourceFundingId]);
            }
        });

        foreach ($previousFiles as $fileField => $path) {
            if ($path && $record->{$fileField} !== $path) {
                Storage::disk('public')->delete($path);
            }
        }

        if ($request->input('workflow_action') === 'approve') {
            abort_unless($request->boolean('workflow_approval') && auth()->user()->hasRole('Super Admin'), 403);
            $result = app(\App\Http\Controllers\WorkFlow\WorkflowApprovalController::class)->approve($request, $approvalForAction->id)->getData(true);
            if (empty($result['success'])) {
                return back()->withInput()->with('error', $result['message'] ?? 'Persetujuan gagal diproses.');
            }

            return redirect()->route('workflowapproval.index')->with('success', $result['message'] ?? 'RKBU berhasil disetujui dan diteruskan.');
        }

        return redirect()
            ->route('rkbu.' . $config['route'] . '.index')
            ->with('success', 'Data berhasil diperbarui.');
    }

    public function destroy(Request $request, string $id)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $record = $this->editableRecord($module, $id);

        $files = collect(self::FILE_FIELDS)
            ->map(fn($field) => $record->{$field})
            ->filter()
            ->all();

        $record->rkbu->delete();

        foreach ($files as $file) {
            Storage::disk('public')->delete($file);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data RKBU berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('rkbu.' . $config['route'] . '.index')
            ->with('success', 'Data berhasil dihapus.');
    }

    public function submit(Request $request, string $id, WorkflowApprovalService $workflowApprovalService)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $this->ownedRecords($module)->findOrFail($id);

        $response = $workflowApprovalService->submit($id, $config['model']);

        if ($request->expectsJson()) {
            return $response;
        }

        $payload = $response->getData(true);
        $flashType = ($payload['success'] ?? false) ? 'success' : 'error';

        return redirect()
            ->route('rkbu.' . $config['route'] . '.index')
            ->with($flashType, $payload['message'] ?? 'Pengajuan gagal diproses.');
    }

    public function bulkSubmit(Request $request, WorkflowApprovalService $workflowApprovalService)
    {
        $module = $this->module($request);
        $config = self::MODULES[$module];
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'string', 'distinct'],
        ]);

        $records = $this->ownedRecords($module)
            ->whereHas('rkbu', fn(Builder $query) => $query->whereIn('status', ['draft', 'revision', 'rejected']))
            ->whereIn('id', $validated['ids'])
            ->get()
            ->keyBy('id');

        $results = [];
        foreach ($validated['ids'] as $id) {
            if (! $records->has($id)) {
                $results[] = [
                    'id' => $id,
                    'success' => false,
                    'message' => 'Data tidak ditemukan, bukan milik Anda, atau statusnya tidak dapat diajukan.',
                ];

                continue;
            }

            $response = $workflowApprovalService->submit($id, $config['model']);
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
        ]);
    }

    private function module(Request $request): string
    {
        $module = $request->route('rkbuModule');

        abort_unless(is_string($module) && isset(self::MODULES[$module]), 404);

        return $module;
    }

    private function authorizedChangeRequest(Request $request, string $module, string $type, ?string $rkbuId = null): ?RkbuChangeRequest
    {
        $user = auth()->user();
        $id = $request->input('change_request_id') ?? $request->query('change_request_id');
        if (! $user?->hasRole('Operator') || $user->status_edit !== 'aktif' || ! $id) {
            return null;
        }

        return RkbuChangeRequest::query()
            ->whereKey($id)
            ->where('requested_by', $user->id)
            ->where('tahun_anggaran_id', Session::get('tahun_anggaran_id'))
            ->where('module', $module)
            ->where('jenis_permintaan', $type)
            ->where('status', 'confirmed')
            ->when($rkbuId, fn (Builder $query) => $query->where('rkbu_id', $rkbuId))
            ->first();
    }

    private function ownedRecords(string $module): Builder
    {
        return $this->manageableRecords($module);
    }

    private function visibleRecords(string $module): Builder
    {
        $query = $this->recordsForModule($module);

        if (! $this->canManageAllRecords()) {
            $user = auth()->user();
            $activePositionIds = $user->assignments()
                ->where('is_active', true)
                ->whereDate('tanggal_mulai', '<=', today())
                ->where(fn (Builder $assignment) => $assignment->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
                ->pluck('position_id');

            $query->whereHas('rkbu', function (Builder $rkbuQuery) use ($user, $activePositionIds) {
                $rkbuQuery->where('created_by', $user->id);

                if ($activePositionIds->isNotEmpty()) {
                    $rkbuQuery->orWhereHas('creator.assignments', fn (Builder $assignment) => $assignment->whereIn('position_id', $activePositionIds))
                        ->orWhereHas('subKategoriRkbu.positionSubKategoriRkbus', fn (Builder $mapping) => $mapping->whereIn('position_id', $activePositionIds));
                }
            });
        }

        return $query;
    }

    private function manageableRecords(string $module): Builder
    {
        $query = $this->recordsForModule($module);
        if ($this->canManageAllRecords()) return $query;

        $positionIds = $this->activePositionIds();
        if (auth()->user()->status_edit !== 'aktif' || $positionIds->isEmpty()) return $query->whereRaw('1 = 0');

        return $query->where(function (Builder $access) use ($positionIds) {
            $access->whereHas('rkbu.creator.assignments', fn (Builder $assignment) => $assignment->whereIn('position_id', $positionIds))
                ->orWhereHas('rkbu.subKategoriRkbu.positionSubKategoriRkbus', fn (Builder $mapping) => $mapping->whereIn('position_id', $positionIds));
        });
    }

    private function activePositionIds()
    {
        return auth()->user()->assignments()
            ->where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn (Builder $assignment) => $assignment->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->pluck('position_id');
    }

    private function hasMatchingActivePosition($rkbu): bool
    {
        $positionIds = $this->activePositionIds();
        if ($positionIds->isEmpty() || auth()->user()->status_edit !== 'aktif') return false;

        return (bool) $rkbu?->creator?->assignments?->contains(fn ($assignment) => $positionIds->contains($assignment->position_id))
            || $positionIds->contains(fn ($positionId) => $rkbu?->subKategoriRkbu?->positionSubKategoriRkbus?->contains('position_id', $positionId));
    }

    private function recordsForModule(string $module): Builder
    {
        $config = self::MODULES[$module];
        $query = $config['model']::query()
            ->whereHas('rkbu', fn(Builder $rkbuQuery) => $rkbuQuery
                ->where('tahun_anggaran_id', Session::get('tahun_anggaran_id')));

        if (isset($config['category'])) {
            $this->applyCategoryFilter($query, $config['category']);
        }

        return $query;
    }

    private function editableRecord(string $module, string $id): Model
    {
        $record = $this->manageableRecords($module)->with('rkbu')->findOrFail($id);

        $changeRequest = $this->authorizedChangeRequest(request(), $module, 'pergeseran', $record->rkbu?->id);
        $workflowApprovalEdit = request()->boolean('workflow_approval')
            && auth()->user()->hasRole('Super Admin');
        abort_unless(in_array($record->rkbu->status, ['draft', 'revision', 'rejected'], true) || $changeRequest || $workflowApprovalEdit, 403);

        return $record;
    }

    private function canManageAllRecords(): bool
    {
        $user = auth()->user();

        return $user && ($user->hasRole('Super Admin')
            || ($user->hasRole('Administrator') && $user->status_edit === 'aktif'));
    }

    private function subcategories(string $module): Builder
    {
        $query = SubKategoriRkbu::query()
            ->where('status', 'aktif')
            ->with('kategori.jenis_kategori_rkbu')
            ->whereHas('kategori.jenis_kategori_rkbu');

        if (isset(self::MODULES[$module]['jenis_kategori'])) {
            $jenisKategori = self::MODULES[$module]['jenis_kategori'];
            $query->whereHas('kategori.jenis_kategori_rkbu', function (Builder $typeQuery) use ($jenisKategori) {
                $typeQuery->where('nama_jenis_kategori_rkbu', $jenisKategori);
            });
        } elseif ($module === 'persediaan') {
            $query->whereHas('kategori.jenis_kategori_rkbu', function (Builder $typeQuery) {
                $typeQuery->where('nama_jenis_kategori_rkbu', 'like', '%persediaan%');
            });
        } elseif (isset(self::MODULES[$module]['category'])) {
            $this->applyLabelFilter($query, self::MODULES[$module]['category']);
        }

        return $query->orderBy('nama_sub_kategori_rkbu');
    }

    private function applyCategoryFilter(Builder $query, array|string $category): void
    {
        $query->whereHas('rkbu.subKategoriRkbu', function (Builder $subcategoryQuery) use ($category) {
            $this->applyLabelFilter($subcategoryQuery, $category);
        });
    }

    private function applyLabelFilter(Builder $query, array|string $categories): void
    {
        $categories = is_array($categories) ? $categories : [$categories];

        $query->where(function (Builder $labelQuery) use ($categories) {
            foreach ($categories as $index => $category) {
                $pattern = '%' . $category . '%';
                $condition = function (Builder $termQuery) use ($pattern) {
                    $termQuery->where('nama_sub_kategori_rkbu', 'like', $pattern)
                        ->orWhereHas('kategori', function (Builder $categoryQuery) use ($pattern) {
                            $categoryQuery->where('nama_kategori_rkbu', 'like', $pattern)
                                ->orWhereHas('jenis_kategori_rkbu', function (Builder $typeQuery) use ($pattern) {
                                    $typeQuery->where('nama_jenis_kategori_rkbu', 'like', $pattern);
                                });
                        });
                };

                if ($index === 0) {
                    $labelQuery->where($condition);
                } else {
                    $labelQuery->orWhere($condition);
                }
            }
        });
    }

    private function rules(array $config): array
    {
        $rules = [];

        foreach ($config['fields'] as $field) {
            $name = $field['name'];
            $required = ! empty($field['required']);

            if ($field['type'] === 'file') {
                $rules[$name] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:5120'];
            } elseif ($required) {
                $rules[$name] = $field['type'] === 'number'
                    ? array_values(array_filter([
                        'required',
                        'numeric',
                        'min:' . ($field['min'] ?? 0),
                        isset($field['max']) ? 'max:' . $field['max'] : null,
                        $name === 'ppn' || str_starts_with($name, 'bpjs_') ? 'max:100' : null,
                    ]))
                    : ['required', 'string', 'max:' . ($field['type'] === 'textarea' ? 2000 : 255)];
            } elseif ($field['type'] === 'number') {
                $rules[$name] = array_values(array_filter([
                    'nullable',
                    'numeric',
                    'min:' . ($field['min'] ?? 0),
                    isset($field['max']) ? 'max:' . $field['max'] : null,
                    $name === 'ppn' || str_starts_with($name, 'bpjs_') ? 'max:100' : null,
                ]));
            } elseif ($field['type'] === 'url') {
                $rules[$name] = ['nullable', 'url', 'max:255'];
            } elseif ($field['type'] === 'date') {
                $rules[$name] = ['nullable', 'date'];
            } else {
                $rules[$name] = ['nullable', 'string', 'max:' . ($field['type'] === 'textarea' ? 2000 : 255)];
            }
        }

        return $rules;
    }

    private function formOptions(array $config): array
    {
        $fieldNames = array_column($config['fields'], 'name');
        $options = [];

        if (in_array('nama_barang', $fieldNames, true)) {
            $jenisKategoriIds = $this->subcategories($config['route'])
                ->get()
                ->pluck('kategori.id_jenis_kategori_rkbu')
                ->filter()
                ->unique()
                ->values();

            $options['komponens'] = Komponen::query()
                ->whereIn('id_jenis_kategori_rkbu', $jenisKategoriIds)
                ->orderBy('nama_barang')
                ->get();
        }

        if (in_array('satuan_1', $fieldNames, true)) {
            $options['uraian_satu'] = UraianSatu::all();
        }

        if (in_array('ppn', $fieldNames, true)) {
            $options['ppns'] = Ppn::query()
                ->whereRaw('LOWER(TRIM(status)) = ?', ['aktif'])
                ->orderBy('ppn')
                ->get();
            $options['ppn'] = $options['ppns']->firstOrFail();
        }

        return $options;
    }

    private function detailValues(Request $request, array $config, ?Model $existingRecord = null): array
    {
        $fieldNames = array_column($config['fields'], 'name');
        $values = $request->only($fieldNames);

        foreach (self::FILE_FIELDS as $fileField) {
            unset($values[$fileField]);
            if ($request->hasFile($fileField)) {
                $values[$fileField] = $request->file($fileField)->store('kap', 'public');
            }
        }

        if ($config['quantity'] === 'volume') {
            $volume1 = (int) $request->input('volume_1', 0);
            $volume2 = (int) ($request->input('volume_2') ?: 1);
            $quantity = $volume1 * $volume2;
            $values['volume_1'] = $volume1;
            $values['volume_2'] = $volume2;
        } elseif ($config['model'] === RkbuDetailPegawai::class) {
            $quantity = (int) ($request->input('bulan') ?: 1);
        } else {
            $quantity = (int) ($request->input($config['quantity']) ?: 1);
        }

        $values['jumlah_volume'] = $quantity;

        if ($config['model'] === RkbuDetailPegawai::class) {
            $gajiPokok = (float) $request->input('gaji_pokok', 0);
            $remunerasi = (float) $request->input('remunerasi', 0);
            $koefisienGaji = (float) $request->input('koefisien_gaji', 0);
            $koefisienRemunerasi = (float) $request->input('koefisien_remunerasi', 0);
            $bulan = (int) ($request->input('bulan') ?: 1);
            $baseSalary = $gajiPokok * $koefisienGaji;
            $totalRemunerasi = $remunerasi * $koefisienRemunerasi;
            $bpjsTotal = $baseSalary * (
                (float) $request->input('bpjs_kesehatan', 0)
                + (float) $request->input('bpjs_tk', 0)
                + (float) $request->input('bpjs_jht', 0)
            ) / 100;
            $totalGajiPokok = ($baseSalary * $bulan) + $bpjsTotal;
            $totalRemunerasi *= $bulan;

            if ($request->filled('tmt_pegawai')) {
                $tmt = \Illuminate\Support\Carbon::parse($request->input('tmt_pegawai'))->startOfMonth();
                $currentMonth = now()->startOfMonth();
                $monthsSinceTmt = $tmt->greaterThan($currentMonth)
                    ? 0
                    : (($currentMonth->year - $tmt->year) * 12) + $currentMonth->month - $tmt->month;
                $values['tahun_tmt'] = intdiv($monthsSinceTmt, 12);
                $values['bulan_tmt'] = $monthsSinceTmt % 12;
            }

            $values['jumlah_volume'] = $bulan;
            $values['total_gaji_pokok'] = $totalGajiPokok;
            $values['total_remunerasi'] = $totalRemunerasi;
            $grossTotal = $totalGajiPokok + $totalRemunerasi;
        } else {
            $values['ppn'] = in_array('ppn', $fieldNames, true)
                ? ($request->boolean('is_ppn')
                    ? (float) ($request->input('ppn') ?? Ppn::query()->where('status', 'aktif')->firstOrFail()->ppn)
                    : 0)
                : 0;
            $values['harga_satuan'] = (float) ($request->input('harga_satuan') ?? 0);
            $subtotal = $quantity * $values['harga_satuan'];
            $total = $subtotal + ($subtotal * $values['ppn'] / 100);
            $grossTotal = $total;
        }

        $values['pergeseran_pengurangan'] = (float) ($existingRecord?->pergeseran_pengurangan ?? 0);
        $values['total_anggaran'] = max(0, $grossTotal - $values['pergeseran_pengurangan']);
        $values['status_komponen'] = 'draft';
        $values['sisa_vol_rkbu'] = $quantity;
        $values['sisa_anggaran_rkbu'] = $values['total_anggaran'];

        return $values;
    }

    private function generateNomorRkbu(): string
    {
        $year = now()->year;
        $sequence = Rkbu::whereYear('created_at', $year)->count() + 1;

        do {
            $number = sprintf('RKBU-%s-%04d', $year, $sequence++);
        } while (Rkbu::where('nomor_rkbu', $number)->exists());

        return $number;
    }
}
