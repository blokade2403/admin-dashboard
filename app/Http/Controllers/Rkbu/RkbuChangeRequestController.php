<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\MasterBackend\SettingInput\Ppn;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingInput\UraianDua;
use App\Models\MasterBackend\SettingInput\UraianSatu;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\Rkbu\RkbuChangeRequestLine;
use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\Rkbu\RkbuDetailModalAlkes;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Services\Workflow\PaguAnggaranService;
use App\Services\Workflow\RkbuTransferPackageService;
use App\Services\Workflow\UsulanBelanjaBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RkbuChangeRequestController extends Controller
{
    private const MODULES = [
        'barjas' => ['label' => 'Barang/Jasa', 'model' => RkbuDetailBarjas::class],
        'persediaan' => ['label' => 'Persediaan', 'model' => RkbuDetailPersediaan::class],
        'modal_kantor' => ['label' => 'Modal Kantor', 'model' => RkbuDetailModal::class],
        'modal_alkes' => ['label' => 'Modal Alkes', 'model' => RkbuDetailModalAlkes::class],
        'pegawai' => ['label' => 'Pegawai', 'model' => RkbuDetailPegawai::class],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        $canReview = $this->canReview($user);
        $canConfirmTransfer = app(RkbuTransferPackageService::class)->canConfirm($user);
        $canSubmitTransferPackage = $this->isTransferRequester($user);
        $canViewTransferTotals = $user->hasRole('Administrator') || $user->hasRole('Super Admin');
        $canViewAll = $canReview || $canConfirmTransfer || $canViewTransferTotals;
        abort_unless($canViewAll || $canSubmitTransferPackage, 403);

        $transferTotals = ['reduction' => 0.0, 'addition' => 0.0, 'net_reduction' => 0.0];
        if ($canViewTransferTotals) {
            $totals = RkbuChangeRequestLine::query()
                ->join('rkbu_change_requests as change_requests', 'change_requests.id', '=', 'rkbu_change_request_lines.rkbu_change_request_id')
                ->where('change_requests.tahun_anggaran_id', session('tahun_anggaran_id'))
                ->where('change_requests.jenis_permintaan', 'paket_pergeseran')
                ->selectRaw("COALESCE(SUM(CASE WHEN rkbu_change_request_lines.line_type = 'source' THEN rkbu_change_request_lines.amount ELSE 0 END), 0) as total_reduction")
                ->selectRaw("COALESCE(SUM(CASE WHEN rkbu_change_request_lines.line_type = 'destination' THEN rkbu_change_request_lines.amount ELSE 0 END), 0) as total_addition")
                ->first();
            $transferTotals['reduction'] = (float) ($totals?->total_reduction ?? 0);
            $transferTotals['addition'] = (float) ($totals?->total_addition ?? 0);
            $transferTotals['net_reduction'] = max(0, $transferTotals['reduction'] - $transferTotals['addition']);
        }

        $baseQuery = RkbuChangeRequest::query()
            ->with([
                'requester', 'confirmer', 'rkbu.unit', 'rkbu.rekeningBelanja', 'subKategori',
                'lines.rkbu.unit', 'lines.rkbu.rekeningBelanja', 'lines.rkbu.subKategoriRkbu',
                'lines.rkbu.detailBarjas', 'lines.rkbu.detailPegawai', 'lines.rkbu.detailPersediaan',
                'lines.rkbu.detailModal', 'lines.rkbu.detailModalAlkes', 'lines.subKategori',
                'lines.createdRkbu.unit', 'lines.createdRkbu.rekeningBelanja',
                'workflowInstance.approvals.validatorUser', 'workflowInstance.approvals.position',
                'workflowInstance.approvals.workflowStep',
            ])
            ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
            ->when(! $canViewAll, fn ($query) => $query->where('requested_by', $user->id));

        $counts = RkbuChangeRequest::query()
            ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
            ->when(! $canViewAll, fn ($query) => $query->where('requested_by', $user->id))
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $requests = (clone $baseQuery)
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . trim((string) $request->input('q')) . '%';
                $numberTerm = '%' . preg_replace('/^PR[-\s]*/i', '', trim((string) $request->input('q'))) . '%';
                $query->where(function ($search) use ($term, $numberTerm) {
                    $search->where('id', 'like', $term)
                        ->orWhere('id', 'like', $numberTerm)
                        ->orWhere('nama_barang', 'like', $term)
                        ->orWhereHas('subKategori', fn ($subcategory) => $subcategory
                            ->where('kode_sub_kategori_rkbu', 'like', $term)
                            ->orWhere('nama_sub_kategori_rkbu', 'like', $term));
                });
            })
            ->latest()->paginate(20)->withQueryString();

        $requests->getCollection()->each(function (RkbuChangeRequest $changeRequest) use ($user) {
            if ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
                $changeRequest->report_url = route('rkbu.change-requests.package.report', $changeRequest->id);
                if ($changeRequest->status === 'processed') {
                    $changeRequest->rkbu_url = route('rkbu.' . $changeRequest->module . '.index');
                }
                return;
            }
            if ($changeRequest->status === 'processed' && $changeRequest->rkbu_id) {
                $detail = self::MODULES[$changeRequest->module]['model']::query()->where('rkbu_id', $changeRequest->rkbu_id)->first();
                if ($detail) $changeRequest->rkbu_url = route('rkbu.' . $changeRequest->module . '.show', $detail->id);
            }
            if ($changeRequest->status !== 'confirmed' || (string) $changeRequest->requested_by !== (string) $user->id) return;
            if ($changeRequest->jenis_permintaan === 'penambahan') {
                $changeRequest->execution_url = route('rkbu.' . $changeRequest->module . '.create', ['change_request_id' => $changeRequest->id]);
                return;
            }
            $detail = self::MODULES[$changeRequest->module]['model']::query()->where('rkbu_id', $changeRequest->rkbu_id)->first();
            if ($detail) $changeRequest->execution_url = route('rkbu.' . $changeRequest->module . '.edit', [$detail->id, 'change_request_id' => $changeRequest->id]);
        });

        return view('rkbu.change-requests.index', ['requests' => $requests, 'canReview' => $canViewAll, 'canReviewRegular' => $canReview, 'canConfirmTransfer' => $canConfirmTransfer, 'canSubmitTransferPackage' => $canSubmitTransferPackage, 'canViewTransferTotals' => $canViewTransferTotals, 'transferTotals' => $transferTotals, 'modules' => self::MODULES, 'counts' => $counts, 'filters' => $request->only('q', 'status')]);
    }

    public function transferHistory(Request $request)
    {
        $user = $request->user();
        $canReview = $this->canReview($user);
        $canConfirmTransfer = app(RkbuTransferPackageService::class)->canConfirm($user);
        $canViewAll = $canReview || $canConfirmTransfer;
        $assignmentIds = $user->assignments()->where('is_active', true)->pluck('id');
        abort_unless($canViewAll || $user->hasRole('Operator') || $assignmentIds->isNotEmpty(), 403);

        $query = RkbuChangeRequest::query()
            ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
            ->where('jenis_permintaan', 'paket_pergeseran')
            ->with(['tahunAnggaran', 'requester', 'confirmer', 'lines.rkbu', 'lines.createdRkbu', 'lines.subKategori', 'workflowInstance.approvals.validatorUser', 'workflowInstance.approvals.position', 'workflowInstance.approvals.workflowStep']);
        if (! $canViewAll) {
            $query->where(function ($scope) use ($user) {
                $scope->where('requested_by', $user->id)
                    ->orWhereHas('workflowInstance.approvals', fn ($approvals) => $approvals
                        ->where(fn ($assigned) => $assigned->where('validator_user_id', $user->id)
                            ->orWhereIn('position_assignment_id', $assignmentIds)));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('q')) {
            $query->where(function ($search) use ($request) {
                $term = '%' . addcslashes(trim((string) $request->input('q')), '%_\\') . '%';
                $search->where('id', 'like', $term)->orWhere('nama_barang', 'like', $term)
                    ->orWhereHas('requester', fn ($requester) => $requester->where('nama', 'like', $term));
            });
        }
        $packages = $query->latest()->paginate(20)->withQueryString();

        return view('workflow.transfer-approval.history', [
            'packages' => $packages,
            'statusCounts' => RkbuChangeRequest::query()->where('tahun_anggaran_id', session('tahun_anggaran_id'))
                ->where('jenis_permintaan', 'paket_pergeseran')->when(! $canViewAll, fn ($scope) => $scope->where('requested_by', $user->id))
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorizeRequester($request);
        $yearId = session('tahun_anggaran_id');
        $module = $request->query('module', 'barjas');
        abort_unless(isset(self::MODULES[$module]), 404);
        abort_unless(app(PaguAnggaranService::class)->phaseOrder($yearId) >= 2, 403, 'Permintaan perubahan hanya tersedia pada fase Perubahan dan sesudahnya.');

        $records = collect();
        $isKspRequester = $this->isTransferRequester($request->user());
        $requesterUnitId = $isKspRequester ? $this->transferRequesterUnitId($request->user()) : null;
        $approvedRkbuIds = $isKspRequester ? $this->approvedRkbuIdsForRequester() : collect();
        foreach (self::MODULES as $moduleKey => $moduleConfig) {
            $records = $records->merge($moduleConfig['model']::query()
                ->with('rkbu.subKategoriRkbu')
                ->whereHas('rkbu', function ($query) use ($yearId, $request, $isKspRequester, $requesterUnitId, $approvedRkbuIds) {
                    $query->where('tahun_anggaran_id', $yearId);
                    if ($isKspRequester) {
                        $query->where(function ($scope) use ($requesterUnitId, $approvedRkbuIds) {
                            $scope->where('unit_id', $requesterUnitId)->orWhereIn('id', $approvedRkbuIds);
                        })->where(function ($approved) {
                            $approved->where('status', 'approved')
                                ->orWhereHas('workflowInstances', fn ($workflow) => $workflow->where('status', 'approved'));
                        });
                    } else {
                        $query->where('created_by', $request->user()->id);
                    }
                })
                ->orderByDesc('created_at')->get()->each(function ($record) use ($moduleKey) {
                    $record->request_module = $moduleKey;
                    $record->request_account_id = app(PaguAnggaranService::class)->resolveAccountId($record->rkbu);
                    $record->request_quantity = $moduleKey === 'pegawai'
                        ? (float) ($record->bulan ?? $record->jumlah_volume ?? 0)
                        : ($moduleKey === 'persediaan'
                            ? (float) ($record->rencana_pengadaan_tahun_x1 ?? $record->jumlah_volume ?? 0)
                            : (float) ($record->volume_1 ?? 1));
                    $record->request_volume_1 = (float) ($record->volume_1 ?? 1);
                    $record->request_volume_2 = (float) ($record->volume_2 ?: 1);
                    $record->request_unit_1 = (string) ($record->satuan_1 ?? '');
                    $record->request_unit_2 = (string) ($record->satuan_2 ?? '');
                    $record->request_price = (float) ($record->harga_satuan ?? 0);
                    $record->request_ppn = (float) ($record->ppn ?? 0);
                    $record->request_shift_reduction = (float) ($record->pergeseran_pengurangan ?? 0);
                    $record->request_salary = (float) ($record->gaji_pokok ?? 0);
                    $record->request_salary_coefficient = (float) ($record->koefisien_gaji ?? 0);
                    $record->request_remuneration = (float) ($record->remunerasi ?? 0);
                    $record->request_remuneration_coefficient = (float) ($record->koefisien_remunerasi ?? 0);
                    $record->request_bpjs_rate = (float) ($record->bpjs_kesehatan ?? 0)
                        + (float) ($record->bpjs_tk ?? 0)
                        + (float) ($record->bpjs_jht ?? 0);
                }));
        }
        app(UsulanBelanjaBalanceService::class)->applyToCollection($records);
        $destinationRecords = collect();
        foreach (self::MODULES as $moduleKey => $moduleConfig) {
            $destinationRecords = $destinationRecords->merge($moduleConfig['model']::query()
                ->with(['rkbu.subKategoriRkbu', 'rkbu.sumberDana', 'rkbu.unit'])
                ->whereHas('rkbu', fn ($query) => $query->where('tahun_anggaran_id', $yearId)
                    ->where(fn ($approved) => $approved->where('status', 'approved')
                        ->orWhereHas('workflowInstances', fn ($workflow) => $workflow->where('status', 'approved'))))
                ->orderByDesc('created_at')->get()->each(function ($record) use ($moduleKey) {
                    $record->request_module = $moduleKey;
                    $record->request_account_id = app(PaguAnggaranService::class)->resolveAccountId($record->rkbu);
                    $record->request_quantity = $moduleKey === 'pegawai'
                        ? (float) ($record->bulan ?? $record->jumlah_volume ?? 0)
                        : ($moduleKey === 'persediaan'
                            ? (float) ($record->rencana_pengadaan_tahun_x1 ?? $record->jumlah_volume ?? 0)
                            : (float) ($record->volume_1 ?? 1));
                    $record->request_volume_1 = (float) ($record->volume_1 ?? 1);
                    $record->request_volume_2 = (float) ($record->volume_2 ?: 1);
                    $record->request_unit_1 = (string) ($record->satuan_1 ?? '');
                    $record->request_unit_2 = (string) ($record->satuan_2 ?? '');
                    $record->request_price = (float) ($record->harga_satuan ?? 0);
                    $record->request_ppn = (float) ($record->ppn ?? 0);
                    $record->request_salary = (float) ($record->gaji_pokok ?? 0);
                    $record->request_salary_coefficient = (float) ($record->koefisien_gaji ?? 0);
                    $record->request_remuneration = (float) ($record->remunerasi ?? 0);
                    $record->request_remuneration_coefficient = (float) ($record->koefisien_remunerasi ?? 0);
                    $record->request_bpjs_rate = (float) ($record->bpjs_kesehatan ?? 0) + (float) ($record->bpjs_tk ?? 0) + (float) ($record->bpjs_jht ?? 0);
                }));
        }
        app(UsulanBelanjaBalanceService::class)->applyToCollection($destinationRecords);
        $subcategories = SubKategoriRkbu::query()->with('kategori.jenis_kategori_rkbu')->where('status', 'aktif')->orderBy('kode_sub_kategori_rkbu')->get();
        $subcategories->each(function ($subcategory) {
            $type = mb_strtolower((string) $subcategory->kategori?->jenis_kategori_rkbu?->nama_jenis_kategori_rkbu);
            $label = mb_strtolower((string) $subcategory->nama_sub_kategori_rkbu . ' ' . (string) $subcategory->kategori?->nama_kategori_rkbu);
            $subcategory->request_modules = collect([
                'persediaan' => str_contains($type, 'persediaan'),
                'barjas' => str_contains($type, 'barang jasa'),
                'pegawai' => str_contains($type, 'pegawai'),
                'modal_kantor' => str_contains($type, 'modal kantor') || str_contains($label, 'kantor'),
                'modal_alkes' => str_contains($type, 'alat kesehatan') || str_contains($label, 'alkes'),
            ])->filter()->keys()->implode(',');
        });
        $subcategoryPaguService = app(PaguAnggaranService::class);
        $subcategories->each(function ($subcategory) use ($subcategoryPaguService, $yearId) {
            $subcategory->request_account_blud = $subcategoryPaguService->accountIdForSubcategory($yearId, $subcategory->id_sub_kategori_rkbu, 'BLUD');
            $subcategory->request_account_non_blud = $subcategoryPaguService->accountIdForSubcategory($yearId, $subcategory->id_sub_kategori_rkbu, 'Non BLUD');
        });

        return view('rkbu.change-requests.create', [
            'modules' => self::MODULES,
            'detailFields' => collect(array_keys(self::MODULES))->mapWithKeys(fn ($key) => [$key => $this->requestDetailFields($key)]),
            'module' => $module,
            'requestType' => in_array($request->query('type'), ['penambahan', 'pergeseran'], true) ? $request->query('type') : 'penambahan',
            'records' => $records,
            'destinationRecords' => $destinationRecords,
            'netReductionPools' => $this->availableNetReductionPools((string) $yearId),
            'targetUnits' => \App\Models\MasterBackend\SettingUser\Unit::query()->orderBy('nama_unit')->get(),
            'defaultTargetUnitId' => $this->transferRequesterUnitId($request->user()) ?? session('unit_id'),
            'isKspRequester' => $isKspRequester,
            'canUseNetReduction' => $isKspRequester,
            'subcategories' => $subcategories,
            'phaseOrder' => app(PaguAnggaranService::class)->phaseOrder($yearId),
            'phaseName' => TahunAnggaran::with('fase')->find($yearId)?->fase?->nama_fase ?? session('fase_tahun_anggaran', 'Fase aktif'),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeRequester($request);
        $yearId = session('tahun_anggaran_id');
        $phaseOrder = app(PaguAnggaranService::class)->phaseOrder($yearId);
        abort_unless($yearId && $phaseOrder >= 2, 403, 'Permintaan perubahan hanya tersedia pada fase Perubahan dan sesudahnya.');

        if ($request->input('jenis_permintaan') === 'pergeseran' && $request->input('allocation_source') === 'net_reduction') {
            return $this->storeNetPoolShift($request, (string) $yearId);
        }

        $rules = [
            'module' => ['required', 'string', 'in:' . implode(',', array_keys(self::MODULES))],
            'jenis_permintaan' => ['required', 'in:penambahan,pergeseran'],
            'allocation_source' => ['nullable', 'in:pagu,net_reduction'],
            'allocation_account_id' => ['nullable', 'uuid'],
            'allocation_source_rkbu_id' => ['nullable', 'uuid', 'exists:rkbus,id'],
            'target_unit_id' => ['nullable', 'uuid', 'exists:units,id'],
            'rkbu_id' => ['exclude_unless:jenis_permintaan,pergeseran', 'required', 'uuid', 'exists:rkbus,id'],
            'sub_kategori_rkbu_id' => ['required', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'jenis_sumber_dana' => ['required', 'in:BLUD,Non BLUD'],
            'alasan' => ['required', 'string', 'max:5000'],
            'surat_usulan' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
        if ($request->input('jenis_permintaan') === 'pergeseran') {
            $rules += [
                'nama_barang' => ['required', 'string', 'max:255'],
                'spesifikasi' => ['nullable', 'string', 'max:5000'],
                'volume_setelah_pengurangan' => ['required', 'numeric', 'min:0', 'max:999999999'],
                'nilai_anggaran_diminta' => ['nullable', 'numeric', 'min:0', 'max:9999999999999999'],
            ];
        } else {
            foreach ($this->requestDetailFields((string) $request->input('module')) as $field) {
                $name = 'detail.' . $field['name'];
                if ($field['type'] === 'file') {
                    $rules[$name] = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:5120'];
                } elseif ($field['type'] === 'select') {
                    $rules[$name] = ['nullable', Rule::in(array_keys($field['options'] ?? []))];
                } elseif (($field['type'] ?? '') === 'checkbox') {
                    $rules[$name] = ['nullable', 'boolean'];
                } elseif ($field['type'] === 'number' && $field['name'] === 'ppn') {
                    $rules[$name] = ['nullable', 'numeric', 'min:0', 'max:100', Rule::in(array_merge(['0'], Ppn::query()->where('status', 'aktif')->pluck('ppn')->map(fn ($rate) => (string) $rate)->all()))];
                } elseif ($field['type'] === 'number' && str_starts_with($field['name'], 'bpjs_')) {
                    $rules[$name] = ['nullable', 'numeric', 'min:0', 'max:100'];
                } elseif (! empty($field['required'])) {
                    $rules[$name] = $field['type'] === 'number'
                        ? ['required', 'numeric', 'min:' . ($field['min'] ?? 0)]
                        : ['required', $field['type'] === 'date' ? 'date' : 'string', 'max:' . ($field['type'] === 'textarea' ? 5000 : 255)];
                } elseif ($field['type'] === 'number') {
                    $rules[$name] = ['nullable', 'numeric', 'min:' . ($field['min'] ?? 0)];
                } elseif ($field['type'] === 'url') {
                    $rules[$name] = ['nullable', 'url', 'max:255'];
                } elseif ($field['type'] !== 'file') {
                    $rules[$name] = ['nullable', $field['type'] === 'date' ? 'date' : 'string', 'max:' . ($field['type'] === 'textarea' ? 5000 : 255)];
                }
            }
        }
        $data = $request->validate($rules);

        $usesNetReduction = ($data['allocation_source'] ?? 'pagu') === 'net_reduction';
        abort_unless(! $usesNetReduction || $this->isTransferRequester($request->user()), 403, 'Alokasi Pengurangan Bersih hanya dapat diajukan oleh KSP / Ka.Ins.');

        if ($data['jenis_permintaan'] === 'pergeseran' && empty($data['rkbu_id'])) {
            throw ValidationException::withMessages(['rkbu_id' => 'Pilih RKBU asal untuk permintaan pergeseran.']);
        }
        if ($data['jenis_permintaan'] === 'penambahan' && ! empty($data['rkbu_id'])) {
            throw ValidationException::withMessages(['rkbu_id' => 'Permintaan penambahan tidak memakai RKBU asal.']);
        }
        $detailPayload = [];
        if ($data['jenis_permintaan'] === 'penambahan') {
            $detailPayload = $data['detail'] ?? [];
            $data['nilai_anggaran_diminta'] = $this->calculateRequestTotal($data['module'], $detailPayload);
            if ($data['nilai_anggaran_diminta'] < 1) {
                throw ValidationException::withMessages(['detail.harga_satuan' => 'Total permintaan penambahan harus lebih dari nol. Lengkapi volume, harga, dan PPN.']);
            }
            $data['nama_barang'] = $detailPayload['nama_barang'] ?? $detailPayload['nama_pegawai'] ?? 'Usulan RKBU';
            $data['spesifikasi'] = $detailPayload['spesifikasi'] ?? null;
            foreach ($this->requestDetailFields($data['module']) as $field) {
                if ($field['type'] === 'file') unset($detailPayload[$field['name']]);
            }
        }
        if (! $this->subcategoriesForModule($data['module'])->where('id_sub_kategori_rkbu', $data['sub_kategori_rkbu_id'])->exists()) {
            throw ValidationException::withMessages(['sub_kategori_rkbu_id' => 'Subkategori tujuan tidak sesuai dengan modul RKBU yang dipilih.']);
        }

        $allocationAccountId = null;
        $allocationSourceFunding = null;
        if ($usesNetReduction) {
            $paguService = app(PaguAnggaranService::class);
            $allocationAccountId = $paguService->accountIdForSubcategory(
                $yearId,
                $data['sub_kategori_rkbu_id'],
                $data['jenis_sumber_dana'],
                null,
            );
            $pool = $this->availableNetReductionPools((string) $yearId)->first(fn ($candidate) =>
                (string) $candidate['account_id'] === (string) ($data['allocation_account_id'] ?? '')
                && (string) $candidate['account_id'] === (string) $allocationAccountId
                && mb_strtolower($candidate['funding_source']) === mb_strtolower($data['jenis_sumber_dana'])
                && (string) $candidate['source_rkbu_id'] === (string) ($data['allocation_source_rkbu_id'] ?? '')
            );
            if (! $pool) {
                throw ValidationException::withMessages(['allocation_source_rkbu_id' => 'Sumber Pengurangan Bersih tidak tersedia untuk rekening belanja dan sumber dana tujuan.']);
            }
            if ((float) $data['nilai_anggaran_diminta'] > (float) $pool['available']) {
                throw ValidationException::withMessages(['allocation_source_rkbu_id' => 'Nilai RKBU melebihi saldo Pengurangan Bersih yang tersedia.']);
            }
            $allocationSourceFunding = $pool['funding_source'];
            $detailPayload['net_pool_allocation'] = true;
            $detailPayload['allocation_account_id'] = (string) $allocationAccountId;
            $detailPayload['allocation_funding_source'] = $allocationSourceFunding;
            $detailPayload['allocation_amount'] = round((float) $data['nilai_anggaran_diminta'], 2);
            $detailPayload['allocation_source_rkbu_id'] = (string) $pool['source_rkbu_id'];
            $detailPayload['target_unit_id'] = $data['target_unit_id'] ?? $this->transferRequesterUnitId($request->user());
        }

        $sourceTotal = null;
        $sourceAccountId = null;
        $sourceFundingSource = null;
        if (! empty($data['rkbu_id'])) {
            $rkbuQuery = Rkbu::query()->with(['subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja', 'sumberDana'])
                ->where('tahun_anggaran_id', $yearId);
            if ($this->isTransferRequester($request->user())) {
                $requesterUnitId = $this->transferRequesterUnitId($request->user());
                $approvedRkbuIds = $this->approvedRkbuIdsForRequester();
                $rkbuQuery->where(function ($scope) use ($requesterUnitId, $approvedRkbuIds) {
                    $scope->where('unit_id', $requesterUnitId)->orWhereIn('id', $approvedRkbuIds);
                });
            } else {
                $rkbuQuery->where('created_by', $request->user()->id);
            }
            $rkbu = $rkbuQuery->findOrFail($data['rkbu_id']);
            if ($this->isTransferRequester($request->user())) {
                abort_unless($this->isApprovedRkbu($rkbu), 422, 'RKBU asal harus sudah disetujui pada workflow.');
            }
            $detailExists = self::MODULES[$data['module']]['model']::query()->where('rkbu_id', $rkbu->id)->exists();
            abort_unless($detailExists, 422, 'RKBU asal tidak sesuai dengan modul yang dipilih.');
            $paguService = app(PaguAnggaranService::class);
            $sourceTotal = $paguService->detailTotal($rkbu);
            $sourceDetail = self::MODULES[$data['module']]['model']::query()->where('rkbu_id', $rkbu->id)->firstOrFail();
            $balanceService = app(UsulanBelanjaBalanceService::class);
            $balanceService->applyToDetail($sourceDetail);
            $quantityBefore = match ($data['module']) {
                'pegawai' => (float) ($sourceDetail->bulan ?? $sourceDetail->jumlah_volume ?? 0),
                'persediaan' => (float) ($sourceDetail->rencana_pengadaan_tahun_x1 ?? $sourceDetail->jumlah_volume ?? 0),
                default => (float) ($sourceDetail->volume_1 ?? 1),
            };
            $quantityAfter = (float) $data['volume_setelah_pengurangan'];
            if ($quantityAfter > $quantityBefore) {
                throw ValidationException::withMessages(['volume_setelah_pengurangan' => 'Volume setelah pengurangan tidak boleh melebihi volume sebelum.']);
            }
            if (in_array($data['module'], ['pegawai', 'persediaan'], true) && $quantityAfter !== floor($quantityAfter)) {
                throw ValidationException::withMessages(['volume_setelah_pengurangan' => 'Volume pegawai dan persediaan harus berupa bilangan bulat.']);
            }
            try {
                $amountReduced = app(RkbuTransferPackageService::class)->calculateReductionAmount(
                    $data['module'],
                    $sourceDetail,
                    $quantityBefore - $quantityAfter,
                );
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    'volume_setelah_pengurangan' => $exception->errors()['source_lines'][0] ?? 'Volume pengurangan tidak valid.',
                ]);
            }
            $data['nilai_anggaran_diminta'] = round($sourceTotal - $amountReduced, 2);
            $detailPayload = [
                'volume_sebelum' => $quantityBefore,
                'volume_setelah_pengurangan' => $quantityAfter,
                'jumlah_volume_dikurangi' => $quantityBefore - $quantityAfter,
                'formula_snapshot' => app(RkbuTransferPackageService::class)->formulaSnapshot($data['module'], $sourceDetail),
            ];
            $sourceAccountId = $paguService->resolveAccountId($rkbu);
            $sourceFundingSource = $rkbu->sumberDana?->nama_sumber_dana;
            $targetAccountId = $paguService->accountIdForSubcategory(
                $yearId,
                $data['sub_kategori_rkbu_id'],
                $data['jenis_sumber_dana'],
                $rkbu->sub_kegiatan_id,
            );
            if ($data['jenis_permintaan'] === 'pergeseran'
                && (float) $data['nilai_anggaran_diminta'] < $sourceTotal
                && (! $sourceAccountId
                    || ! $targetAccountId
                    || ! $paguService->accountsSharePagu(
                        $yearId,
                        (string) $sourceAccountId,
                        (string) $targetAccountId,
                        (string) $data['jenis_sumber_dana'],
                    )
                    || mb_strtolower((string) $data['jenis_sumber_dana']) !== mb_strtolower((string) $sourceFundingSource))) {
                throw ValidationException::withMessages([
                    'sub_kategori_rkbu_id' => 'Untuk mengurangi anggaran RKBU asal, subkategori tujuan harus terpetakan ke rekening belanja yang sama dan memakai sumber dana yang sama dengan RKBU asal. Periksa pemetaan rekening atau sumber dana sebelum mengajukan.',
                ]);
            }
            if ((float) $data['nilai_anggaran_diminta'] < 1 && (float) $data['nilai_anggaran_diminta'] >= $sourceTotal) {
                throw ValidationException::withMessages(['nilai_anggaran_diminta' => 'Nilai nol hanya dapat digunakan untuk mengurangi RKBU yang memiliki total anggaran saat ini.']);
            }
            if (RkbuChangeRequest::query()->where('rkbu_id', $rkbu->id)->whereIn('status', ['pending', 'confirmed'])->exists()) {
                throw ValidationException::withMessages(['rkbu_id' => 'RKBU ini sudah memiliki permintaan yang menunggu atau sudah dikonfirmasi.']);
            }
        }

        $file = $request->file('surat_usulan');
        $path = $file->store('rkbu-change-requests/' . $yearId, 'public');
        if (! $path) {
            throw ValidationException::withMessages(['surat_usulan' => 'Surat usulan gagal disimpan. Periksa izin penyimpanan berkas.']);
        }

        $detailFiles = [];
        if ($data['jenis_permintaan'] === 'penambahan') {
            foreach ($this->requestDetailFields($data['module']) as $field) {
                if ($field['type'] !== 'file' || ! $request->hasFile('detail.' . $field['name'])) continue;
                $storedPath = $request->file('detail.' . $field['name'])->store('kap', 'public');
                if (! $storedPath) {
                    Storage::disk('public')->delete($path);
                    foreach ($detailFiles as $stored) Storage::disk('public')->delete($stored);
                    throw ValidationException::withMessages(['detail.' . $field['name'] => 'Lampiran KAP gagal disimpan. Periksa izin penyimpanan berkas.']);
                }
                $detailFiles[] = $storedPath;
                $detailPayload[$field['name']] = $storedPath;
            }
        }

        try {
            $createRequest = fn () => RkbuChangeRequest::create([
                'tahun_anggaran_id' => $yearId,
                'rkbu_id' => $data['rkbu_id'] ?? null,
                'requested_by' => $request->user()->id,
                'sub_kategori_rkbu_id' => $data['sub_kategori_rkbu_id'],
                'module' => $data['module'],
                'jenis_permintaan' => $data['jenis_permintaan'],
                'jenis_sumber_dana' => $data['jenis_sumber_dana'],
                'nama_barang' => $data['nama_barang'],
                'spesifikasi' => $data['spesifikasi'] ?? null,
                'detail_payload' => $detailPayload ?: null,
                'nilai_anggaran_diminta' => $data['nilai_anggaran_diminta'],
                'nilai_anggaran_sebelum' => $sourceTotal,
                'rekening_belanja_asal_id' => $allocationAccountId ?? $sourceAccountId,
                'jenis_sumber_dana_sebelum' => $allocationSourceFunding ?? $sourceFundingSource,
                'alasan' => $data['alasan'],
                'surat_usulan_path' => $path,
                'surat_usulan_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'status' => 'pending',
            ]);
            if ($usesNetReduction) {
                DB::transaction(function () use ($yearId, $createRequest, $data) {
                    RkbuChangeRequest::query()->where('tahun_anggaran_id', $yearId)
                        ->where('jenis_permintaan', 'paket_pergeseran')->lockForUpdate()->get();
                    $poolStillAvailable = $this->availableNetReductionPools((string) $yearId)->first(fn ($candidate) =>
                        (string) $candidate['account_id'] === (string) $data['allocation_account_id']
                        && mb_strtolower($candidate['funding_source']) === mb_strtolower($data['jenis_sumber_dana'])
                        && (string) $candidate['source_rkbu_id'] === (string) $data['allocation_source_rkbu_id']
                    );
                    if (! $poolStillAvailable || (float) $data['nilai_anggaran_diminta'] > (float) $poolStillAvailable['available']) {
                        throw ValidationException::withMessages(['allocation_source_rkbu_id' => 'Saldo Pengurangan Bersih baru saja berubah. Muat ulang formulir sebelum mengirim kembali.']);
                    }
                    $createRequest();
                });
            } else {
                $createRequest();
            }
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            foreach ($detailFiles as $stored) Storage::disk('public')->delete($stored);
            throw $exception;
        }

        return redirect()->route('rkbu.change-requests.index')->with('success', 'Permintaan perubahan RKBU berhasil dikirim untuk konfirmasi.');
    }

    private function storeNetPoolShift(Request $request, string $yearId)
    {
        $this->authorizeRequester($request);
        abort_unless($this->isTransferRequester($request->user()), 403, 'Alokasi Pengurangan Bersih hanya dapat diajukan oleh KSP / Ka.Ins.');
        $data = $request->validate([
            'module' => ['required', 'string', 'in:' . implode(',', array_keys(self::MODULES))],
            'allocation_source_rkbu_id' => ['required', 'uuid', 'exists:rkbus,id'],
            'allocation_account_id' => ['required', 'uuid'],
            'jenis_sumber_dana' => ['required', 'in:BLUD,Non BLUD'],
            'destination_lines' => ['required', 'array', 'min:1', 'max:20'],
            'destination_lines.*.type' => ['required', 'in:existing,new'],
            'destination_lines.*.detail_id' => ['required_if:destination_lines.*.type,existing', 'nullable', 'uuid'],
            'destination_lines.*.additional_quantity' => ['required_if:destination_lines.*.type,existing', 'nullable', 'numeric', 'gt:0'],
            'destination_lines.*.sub_kategori_rkbu_id' => ['required_if:destination_lines.*.type,new', 'nullable', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'destination_lines.*.nama_barang' => ['required_if:destination_lines.*.type,new', 'nullable', 'string', 'max:255'],
            'destination_lines.*.spesifikasi' => ['nullable', 'string', 'max:5000'],
            'destination_lines.*.target_unit_id' => ['required_if:destination_lines.*.type,new', 'nullable', 'uuid', 'exists:units,id'],
            'destination_lines.*.amount' => ['required_if:destination_lines.*.type,new', 'nullable', 'numeric', 'gt:0', 'max:9999999999999999'],
            'alasan' => ['required', 'string', 'max:5000'],
            'surat_usulan' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $pool = $this->availableNetReductionPools($yearId)->first(fn ($candidate) =>
            (string) $candidate['source_rkbu_id'] === (string) $data['allocation_source_rkbu_id']
            && (string) $candidate['account_id'] === (string) $data['allocation_account_id']
            && mb_strtolower($candidate['funding_source']) === mb_strtolower($data['jenis_sumber_dana'])
        );
        if (! $pool) throw ValidationException::withMessages(['allocation_source_rkbu_id' => 'Saldo Pengurangan Bersih untuk sumber tersebut sudah tidak tersedia.']);

        $paguService = app(PaguAnggaranService::class);
        $balanceService = app(UsulanBelanjaBalanceService::class);
        $packageService = app(RkbuTransferPackageService::class);
        $targetModel = self::MODULES[$data['module']]['model'];
        $destinations = [];
        $totalAmount = 0.0;
        $seenTargets = [];
        foreach ($data['destination_lines'] as $index => $line) {
            if ($line['type'] === 'new') {
                $subcategory = SubKategoriRkbu::query()->whereKey($line['sub_kategori_rkbu_id'])->firstOrFail();
                $accountId = $paguService->accountIdForSubcategory($yearId, $subcategory->getKey(), $data['jenis_sumber_dana']);
                $moduleAllowed = $this->subcategoriesForModule($data['module'])->where('id_sub_kategori_rkbu', $subcategory->getKey())->exists();
                if (! $moduleAllowed || (string) $accountId !== (string) $pool['account_id']) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.sub_kategori_rkbu_id" => 'Subkategori draft harus menggunakan modul dan rekening yang sama dengan sumber saldo.']);
                }
                $unit = \App\Models\MasterBackend\SettingUser\Unit::query()->findOrFail($line['target_unit_id']);
                $destinations[] = ['type' => 'new', 'amount' => round((float) $line['amount'], 2), 'subcategory_id' => $subcategory->getKey(), 'unit_id' => $unit->getKey(), 'name' => trim($line['nama_barang']), 'specification' => $line['spesifikasi'] ?? null];
                $totalAmount += end($destinations)['amount'];
                continue;
            }
            $detail = $targetModel::query()->with(['rkbu.sumberDana', 'rkbu.subKategoriRkbu'])->whereKey($line['detail_id'])
                ->whereHas('rkbu', fn ($query) => $query->where('tahun_anggaran_id', $yearId)->where(fn ($approved) => $approved->where('status', 'approved')->orWhereHas('workflowInstances', fn ($workflow) => $workflow->where('status', 'approved'))))->firstOrFail();
            $target = $detail->rkbu;
            $balanceService->applyToDetail($detail);
            $quantity = (float) $line['additional_quantity'];
            if (! $target || (string) $paguService->resolveAccountId($target) !== (string) $pool['account_id'] || mb_strtolower((string) $target->sumberDana?->nama_sumber_dana) !== mb_strtolower($pool['funding_source']) || $quantity > (float) ($detail->sisa_vol_rkbu ?? $detail->jumlah_volume ?? 0)) {
                throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'RKBU tujuan harus berada pada rekening dan sumber dana yang sama, serta memiliki volume tersedia.']);
            }
            if (in_array($data['module'], ['pegawai', 'persediaan'], true) && $quantity !== floor($quantity)) throw ValidationException::withMessages(["destination_lines.{$index}.additional_quantity" => 'Volume pegawai dan persediaan harus berupa bilangan bulat.']);
            if (in_array($target->id, $seenTargets, true)) throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'RKBU yang sama hanya boleh dipilih satu kali.']);
            $seenTargets[] = $target->id;
            $amount = $packageService->calculateAdditionalAmount($data['module'], $detail, $quantity);
            if (RkbuChangeRequest::query()->where('tahun_anggaran_id', $yearId)->where('jenis_permintaan', 'paket_pergeseran')->whereIn('status', ['pending', 'confirmed'])->whereHas('lines', fn ($query) => $query->where('line_type', 'destination')->where('rkbu_id', $target->id))->exists()) throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'RKBU tujuan sudah memiliki permintaan pergeseran yang masih aktif.']);
            $destinations[] = ['type' => 'existing', 'amount' => $amount, 'quantity' => $quantity, 'target' => $target, 'detail' => $detail];
            $totalAmount += $amount;
        }
        if ($totalAmount <= 0 || $totalAmount > (float) $pool['available'] + 0.005) throw ValidationException::withMessages(['destination_lines' => 'Total penambahan harus lebih dari nol dan tidak boleh melebihi saldo Pengurangan Bersih.']);

        $source = Rkbu::query()->with(['sumberDana', 'subKategoriRkbu'])->findOrFail($pool['source_rkbu_id']);
        $sourceModel = self::MODULES[$pool['source_module']]['model'];
        $sourceDetail = $sourceModel::query()->where('rkbu_id', $source->id)->firstOrFail();
        $balanceService->applyToDetail($sourceDetail);
        $file = $request->file('surat_usulan');
        $path = $file->store('rkbu-change-requests/' . $yearId, 'public');
        if (! $path) throw ValidationException::withMessages(['surat_usulan' => 'Surat usulan gagal disimpan.']);

        try {
            DB::transaction(function () use ($yearId, $data, $request, $pool, $source, $sourceDetail, $totalAmount, $destinations, $file, $path, $packageService) {
                RkbuChangeRequest::query()->where('tahun_anggaran_id', $yearId)
                    ->where('jenis_permintaan', 'paket_pergeseran')->lockForUpdate()->get();
                foreach ($destinations as $destination) {
                    if ($destination['type'] !== 'existing') continue;
                    if (RkbuChangeRequest::query()->where('tahun_anggaran_id', $yearId)->where('jenis_permintaan', 'paket_pergeseran')->whereIn('status', ['pending', 'confirmed'])
                        ->whereHas('lines', fn ($query) => $query->where('line_type', 'destination')->where('rkbu_id', $destination['target']->id))->exists()) {
                        throw ValidationException::withMessages(['destination_lines' => 'Salah satu RKBU tujuan baru saja terikat pada permintaan lain. Muat ulang sebelum mengirim.']);
                    }
                }
                $latestPool = $this->availableNetReductionPools($yearId)->first(fn ($candidate) =>
                    (string) $candidate['account_id'] === (string) $pool['account_id']
                    && mb_strtolower($candidate['funding_source']) === mb_strtolower($pool['funding_source'])
                    && (string) $candidate['source_rkbu_id'] === (string) $pool['source_rkbu_id']);
                if (! $latestPool || $totalAmount > (float) $latestPool['available'] + 0.005) {
                    throw ValidationException::withMessages(['destination_lines' => 'Saldo Pengurangan Bersih baru saja berubah. Muat ulang formulir.']);
                }

                $changeRequest = RkbuChangeRequest::query()->create([
                    'tahun_anggaran_id' => $yearId,
                    'rkbu_id' => $source->id,
                    'requested_by' => $request->user()->id,
                    'sub_kategori_rkbu_id' => $destinations[0]['type'] === 'existing' ? $destinations[0]['target']->sub_kategori_rkbu_id : $destinations[0]['subcategory_id'],
                    'module' => $data['module'],
                    'jenis_permintaan' => 'paket_pergeseran',
                    'jenis_sumber_dana' => $pool['funding_source'],
                    'nama_barang' => 'Alokasi Pengurangan Bersih',
                    'spesifikasi' => null,
                    'detail_payload' => [
                        'net_pool_allocation' => true,
                        'allocation_account_id' => (string) $pool['account_id'],
                        'allocation_funding_source' => $pool['funding_source'],
                        'allocation_amount' => $totalAmount,
                    ],
                    'nilai_anggaran_diminta' => $totalAmount,
                    'rekening_belanja_asal_id' => $pool['account_id'],
                    'jenis_sumber_dana_sebelum' => $pool['funding_source'],
                    'alasan' => $data['alasan'],
                    'surat_usulan_path' => $path,
                    'surat_usulan_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'status' => 'pending',
                ]);

                $changeRequest->lines()->create([
                    'line_type' => 'source', 'rkbu_id' => $source->id,
                    'sub_kategori_rkbu_id' => $source->sub_kategori_rkbu_id,
                    'module' => $pool['source_module'], 'amount' => $totalAmount,
                    'amount_before' => (float) $sourceDetail->total_anggaran,
                    'detail_payload' => ['net_pool_source' => true, 'source_detail_id' => $sourceDetail->getKey()],
                ]);
                foreach ($destinations as $destination) {
                    if ($destination['type'] === 'new') {
                        $changeRequest->lines()->create(['line_type' => 'destination', 'destination_type' => 'new', 'sub_kategori_rkbu_id' => $destination['subcategory_id'], 'module' => $data['module'], 'amount' => $destination['amount'], 'detail_payload' => ['nama_barang' => $destination['name'], 'spesifikasi' => $destination['specification'], 'target_unit_id' => (string) $destination['unit_id']]]);
                        continue;
                    }
                    $target = $destination['target']; $detail = $destination['detail'];
                    $changeRequest->lines()->create(['line_type' => 'destination', 'destination_type' => 'existing', 'rkbu_id' => $target->id, 'sub_kategori_rkbu_id' => $target->sub_kategori_rkbu_id, 'module' => $data['module'], 'amount' => $destination['amount'], 'amount_before' => (float) $detail->total_anggaran, 'detail_payload' => ['target_detail_id' => $detail->getKey(), 'additional_quantity' => $destination['quantity'], 'formula_snapshot' => $packageService->formulaSnapshot($data['module'], $detail), 'target_unit_id' => (string) $target->unit_id]]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('rkbu.change-requests.index')->with('success', 'Permintaan alokasi Pengurangan Bersih berhasil dikirim untuk konfirmasi.');
    }

    public function decide(Request $request, string $id, PaguAnggaranService $paguService)
    {
        $requestRecord = RkbuChangeRequest::query()->where('tahun_anggaran_id', session('tahun_anggaran_id'))->findOrFail($id);
        $allowed = $requestRecord->jenis_permintaan === 'paket_pergeseran'
            ? app(RkbuTransferPackageService::class)->canConfirm($request->user())
            : $this->canReview($request->user());
        abort_unless($allowed, 403);
        $data = $request->validate([
            'decision' => ['required', 'in:confirmed,rejected'],
            'catatan_konfirmasi' => ['required_if:decision,rejected', 'nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $data, $id, $paguService) {
            $changeRequest = RkbuChangeRequest::query()
                ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
                ->where('status', 'pending')->lockForUpdate()->findOrFail($id);
            if ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
                abort_unless(app(RkbuTransferPackageService::class)->canConfirm($request->user()), 403, 'Akses konfirmasi tidak lagi sesuai dengan Workflow Step aktif.');
            }
            $year = $changeRequest->tahunAnggaran()->with('fase')->first();
            $phaseOrder = (int) ($year?->fase?->urutan ?? 1);
            abort_unless($phaseOrder >= 2, 403, 'Permintaan tidak dapat dikonfirmasi pada fase Perencanaan.');

            if ($data['decision'] === 'confirmed') {
                if ($changeRequest->jenis_permintaan === 'pergeseran') {
                    $paguService->assertChangeRequestSourceUnchanged($changeRequest);
                } elseif ($changeRequest->jenis_permintaan === 'paket_pergeseran') {
                    $packageService = app(\App\Services\Workflow\RkbuTransferPackageService::class);
                    foreach ($changeRequest->lines()->where('line_type', 'source')->get() as $line) {
                        $packageService->assertSourceMatchesRequest($changeRequest, $line);
                    }
                    foreach ($changeRequest->lines()->where('line_type', 'destination')->get() as $line) {
                        $packageService->assertDestinationUnchanged($changeRequest, $line);
                    }
                }
                $paguService->assertChangeRequestWithinPagu($changeRequest);
            }

            $changeRequest->update([
                'status' => $data['decision'],
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
                'catatan_konfirmasi' => $data['catatan_konfirmasi'] ?? null,
            ]);

            if ($data['decision'] === 'confirmed' && $changeRequest->jenis_permintaan === 'paket_pergeseran') {
                app(RkbuTransferPackageService::class)->startApprovalWorkflow($changeRequest->fresh());
            }
        });

        return back()->with('success', $data['decision'] === 'confirmed'
            ? 'Permintaan dikonfirmasi dan diteruskan ke tahap approval berikutnya.'
            : 'Permintaan ditolak.');
    }

    public function download(Request $request, string $id)
    {
        $changeRequest = RkbuChangeRequest::findOrFail($id);
        $canSeeAll = $this->canReview($request->user())
            || ($changeRequest->jenis_permintaan === 'paket_pergeseran' && app(RkbuTransferPackageService::class)->canConfirm($request->user()));
        abort_unless($canSeeAll || (string) $changeRequest->requested_by === (string) $request->user()->id, 403);
        abort_unless(Storage::disk('public')->exists($changeRequest->surat_usulan_path), 404);

        return Storage::disk('public')->download($changeRequest->surat_usulan_path, $changeRequest->surat_usulan_name);
    }

    private function requestDetailFields(string $module): array
    {
        if ($module === 'barjas') {
            $fields = [
                ['name' => 'nama_barang', 'label' => 'Nama Barang / Komponen', 'type' => 'text', 'required' => true],
                ['name' => 'spesifikasi', 'label' => 'Spesifikasi', 'type' => 'textarea'],
                ['name' => 'volume_1', 'label' => 'Volume', 'type' => 'number', 'required' => true, 'min' => 1],
                ['name' => 'satuan_1', 'label' => 'Satuan Volume', 'type' => 'text'],
                ['name' => 'volume_2', 'label' => 'Koefisien Pengali', 'type' => 'number', 'min' => 1],
                ['name' => 'satuan_2', 'label' => 'Satuan Pengali', 'type' => 'text'],
                ['name' => 'harga_satuan', 'label' => 'Harga Satuan (Rp)', 'type' => 'number', 'required' => true, 'min' => 0],
                ['name' => 'is_ppn', 'label' => 'Dikenakan PPN', 'type' => 'checkbox'],
                ['name' => 'ppn', 'label' => 'PPN (%)', 'type' => 'number', 'min' => 0],
                ['name' => 'rating', 'label' => 'Prioritas', 'type' => 'select', 'options' => ['Tinggi' => 'Prioritas 1 · Wajib', 'Sedang' => 'Prioritas 2 · Menengah', 'Rendah' => 'Prioritas 3 · Cadangan']],
                ['name' => 'link_ekatalog', 'label' => 'Link E-Katalog', 'type' => 'url'],
                ['name' => 'penempatan', 'label' => 'Penempatan / Unit Instalasi', 'type' => 'text'],
                ['name' => 'standar_kebutuhan', 'label' => 'Standar Kebutuhan', 'type' => 'number', 'min' => 0],
                ['name' => 'eksisting', 'label' => 'Jumlah Eksisting', 'type' => 'number', 'min' => 0],
                ['name' => 'kondisi_baik', 'label' => 'Kondisi Baik', 'type' => 'text'],
                ['name' => 'kondisi_rusak_berat', 'label' => 'Kondisi Rusak Berat', 'type' => 'text'],
                ['name' => 'upload_file_1', 'label' => 'Lampiran KAP 1', 'type' => 'file'],
                ['name' => 'upload_file_2', 'label' => 'Lampiran KAP 2', 'type' => 'file'],
                ['name' => 'upload_file_3', 'label' => 'Lampiran KAP 3', 'type' => 'file'],
                ['name' => 'upload_file_4', 'label' => 'Lampiran KAP 4', 'type' => 'file'],
                ['name' => 'upload_file_5', 'label' => 'Lampiran KAP 5', 'type' => 'file'],
            ];
        } else {
            $fields = RkbuModuleController::changeRequestFields($module);
            if (in_array($module, ['modal_kantor', 'modal_alkes'], true)) {
                $ppnIndex = collect($fields)->search(fn ($field) => $field['name'] === 'ppn');
                if ($ppnIndex !== false) {
                    array_splice($fields, $ppnIndex, 0, [['name' => 'is_ppn', 'label' => 'Dikenakan PPN', 'type' => 'checkbox']]);
                }
            }
        }

        $rates = ['0' => 'Tanpa PPN'];
        Ppn::query()->where('status', 'aktif')->pluck('ppn')->each(function ($rate) use (&$rates) {
            $rates[(string) $rate] = (string) $rate . '% PPN';
        });
        $satuanSatuOptions = UraianSatu::query()
            ->orderBy('nama_uraian_1')
            ->pluck('nama_uraian_1', 'nama_uraian_1')
            ->all();
        $satuanDuaOptions = UraianDua::query()
            ->orderBy('nama_uraian_2')
            ->pluck('nama_uraian_2', 'nama_uraian_2')
            ->all();
        foreach ($fields as &$field) {
            if ($field['name'] === 'ppn') {
                $field['type'] = 'select';
                $field['options'] = $rates;
            } elseif ($field['name'] === 'satuan_1') {
                $field['type'] = 'select';
                $field['options'] = $satuanSatuOptions;
                $field['searchable'] = true;
            } elseif ($field['name'] === 'satuan_2') {
                $field['type'] = 'select';
                $field['options'] = $satuanDuaOptions;
                $field['searchable'] = true;
            } elseif ($field['type'] === 'select') {
                $field['searchable'] = true;
            }
        }
        unset($field);

        return $fields;
    }

    private function calculateRequestTotal(string $module, array $detail): float
    {
        if ($module === 'pegawai') {
            $months = (float) ($detail['bulan'] ?? 0);
            $salaryTotal = (float) ($detail['gaji_pokok'] ?? 0) * $months * (float) ($detail['koefisien_gaji'] ?? 0);
            $salaryTotal *= 1 + ((float) ($detail['bpjs_kesehatan'] ?? 0) + (float) ($detail['bpjs_tk'] ?? 0) + (float) ($detail['bpjs_jht'] ?? 0)) / 100;
            $remunerationTotal = (float) ($detail['remunerasi'] ?? 0) * $months * (float) ($detail['koefisien_remunerasi'] ?? 0);

            return $salaryTotal + $remunerationTotal;
        }

        $quantity = $module === 'persediaan'
            ? (float) ($detail['rencana_pengadaan_tahun_x1'] ?? 0)
            : (float) ($detail['volume_1'] ?? 0) * (float) (($detail['volume_2'] ?? 1) ?: 1);
        $subtotal = $quantity * (float) ($detail['harga_satuan'] ?? 0);
        $taxRate = ! empty($detail['is_ppn']) ? (float) ($detail['ppn'] ?? 0) : 0;

        return $subtotal + ($subtotal * $taxRate / 100);
    }

    private function authorizeRequester(Request $request): void
    {
        $user = $request->user();
        $isActiveOperator = $user->hasRole('Operator') && $user->status_edit === 'aktif';
        abort_unless($isActiveOperator || $this->isTransferRequester($user), 403, 'Pengajuan perubahan RKBU hanya dapat dibuat oleh KSP / Ka.Ins atau Operator aktif yang berwenang.');
    }

    private function availableNetReductionPools(string $yearId): \Illuminate\Support\Collection
    {
        $paguService = app(PaguAnggaranService::class);
        $pools = [];
        $processed = RkbuChangeRequest::query()
            ->with(['lines.rkbu.sumberDana', 'lines.rkbu.unit', 'lines.rkbu.subKategoriRkbu'])
            ->where('tahun_anggaran_id', $yearId)
            ->where('jenis_permintaan', 'paket_pergeseran')
            ->where('status', 'processed')->get();

        foreach ($processed as $package) {
            if (! empty($package->detail_payload['net_pool_allocation'])) continue;
            $sourceLines = $package->lines->where('line_type', 'source');
            $destinationLines = $package->lines->where('line_type', 'destination');
            $sourceLine = $sourceLines->first(fn ($line) => $line->rkbu);
            $accountId = $sourceLine?->rkbu ? $paguService->resolveAccountId($sourceLine->rkbu) : null;
            if (! $accountId) continue;
            $funding = (string) $package->jenis_sumber_dana;
            $key = $accountId . '|' . mb_strtolower($funding);
            $pools[$key] ??= [
                'account_id' => (string) $accountId,
                'funding_source' => $funding,
                'source_rkbu_id' => (string) $sourceLine->rkbu_id,
                'source_module' => (string) $sourceLine->module,
                'source_name' => $sourceLine->rkbu?->nomor_rkbu ?? 'RKBU sumber',
                'source_unit' => $sourceLine->rkbu?->unit?->nama_unit ?? 'Unit sumber',
                'reduction' => 0.0,
                'addition' => 0.0,
                'reserved' => 0.0,
            ];
            $pools[$key]['reduction'] += (float) $sourceLines->sum('amount');
            $pools[$key]['addition'] += (float) $destinationLines->sum('amount');
        }

        $allocations = RkbuChangeRequest::query()
            ->where('tahun_anggaran_id', $yearId)
            ->whereIn('status', ['pending', 'confirmed', 'processed'])->get();
        foreach ($allocations as $allocation) {
            $payload = (array) ($allocation->detail_payload ?? []);
            if (empty($payload['net_pool_allocation'])) continue;
            $key = ($payload['allocation_account_id'] ?? '') . '|' . mb_strtolower((string) ($payload['allocation_funding_source'] ?? ''));
            if (isset($pools[$key])) $pools[$key]['reserved'] += (float) ($payload['allocation_amount'] ?? 0);
        }

        return collect($pools)->map(function (array $pool) {
            $pool['available'] = max(0, round($pool['reduction'] - $pool['addition'] - $pool['reserved'], 2));
            return $pool;
        })->filter(fn ($pool) => $pool['available'] > 0.005)->values();
    }

    private function canReview($user): bool
    {
        return $user && ($user->hasRole('Perencana') || $user->hasRole('Super Admin'));
    }

    private function isTransferRequester($user): bool
    {
        if (! $user) return false;
        $assignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($user);
        $level = trim((string) $assignment?->position?->level_jabatan);
        return $assignment && preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\.?\s*INS/i', $level) === 1;
    }

    private function transferRequesterUnitId($user): ?string
    {
        $assignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($user);
        $unitId = $assignment?->position?->unit_id ?? $user?->unit_id;
        return $unitId ? (string) $unitId : null;
    }

    private function approvedRkbuIdsForRequester()
    {
        $assignments = app(\App\Services\Workflow\PositionAssignmentService::class)->getCurrentAssignments();
        if ($assignments->isEmpty()) return collect();

        return app(\App\DataTables\Workflow\WorkflowApprovalDataTable::class)
            ->approvalsForCurrentPosition($assignments)
            ->where('approvals.status', 'approved')
            ->whereHas('workflowInstance', fn ($workflow) => $workflow->where('status', 'approved')->whereNull('rkbu_change_request_id'))
            ->with('workflowInstance')
            ->get()
            ->pluck('workflowInstance.dokumen_id')
            ->filter()->unique()->values();
    }

    private function isApprovedRkbu(Rkbu $rkbu): bool
    {
        return $rkbu->status === 'approved'
            || $rkbu->workflowInstances()->where('status', 'approved')->exists();
    }

    private function subcategoriesForModule(string $module)
    {
        $query = SubKategoriRkbu::query()
            ->where('status', 'aktif')
            ->whereHas('kategori.jenis_kategori_rkbu', function ($query) use ($module) {
                match ($module) {
                    'persediaan' => $query->where('nama_jenis_kategori_rkbu', 'like', '%persediaan%'),
                    'modal_kantor' => $query->where('nama_jenis_kategori_rkbu', 'like', '%modal kantor%'),
                    'modal_alkes' => $query->where('nama_jenis_kategori_rkbu', 'like', '%alat kesehatan%'),
                    'pegawai' => $query->where('nama_jenis_kategori_rkbu', 'like', '%pegawai%'),
                    default => $query->where('nama_jenis_kategori_rkbu', 'like', '%barang jasa%'),
                };
            });

        if (in_array($module, ['modal_kantor', 'modal_alkes'], true)) {
            $pattern = $module === 'modal_kantor' ? ['%kantor%', '%peralatan kantor%'] : ['%alkes%', '%alat kesehatan%'];
            $query->where(function ($categories) use ($pattern) {
                foreach ($pattern as $index => $like) {
                    $method = $index === 0 ? 'where' : 'orWhere';
                    $categories->{$method}(fn ($subcategory) => $subcategory->where('nama_sub_kategori_rkbu', 'like', $like)
                        ->orWhereHas('kategori', fn ($category) => $category->where('nama_kategori_rkbu', 'like', $like)));
                }
            });
        }

        return $query;
    }
}
