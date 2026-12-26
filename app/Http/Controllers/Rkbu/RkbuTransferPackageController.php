<?php

namespace App\Http\Controllers\Rkbu;

use App\Http\Controllers\Controller;
use App\Models\MasterBackend\SettingInput\SumberDana;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\Rkbu\RkbuChangeRequestLine;
use App\Services\Workflow\PaguAnggaranService;
use App\Services\Workflow\RkbuTransferPackageService;
use App\Services\Workflow\UsulanBelanjaBalanceService;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer as BaconQrCodeWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RkbuTransferPackageController extends Controller
{
    private const MODULES = [
        'barjas' => ['label' => 'Barang/Jasa', 'model' => \App\Models\Rkbu\RkbuDetailBarjas::class],
        'persediaan' => ['label' => 'Persediaan', 'model' => \App\Models\Rkbu\RkbuDetailPersediaan::class],
        'modal_kantor' => ['label' => 'Modal Kantor', 'model' => \App\Models\Rkbu\RkbuDetailModal::class],
        'modal_alkes' => ['label' => 'Modal Alkes', 'model' => \App\Models\Rkbu\RkbuDetailModalAlkes::class],
        'pegawai' => ['label' => 'Pegawai', 'model' => \App\Models\Rkbu\RkbuDetailPegawai::class],
    ];

    public function create(Request $request)
    {
        $this->authorizeTransferRequester($request);
        $yearId = session('tahun_anggaran_id');
        abort_unless($yearId && app(PaguAnggaranService::class)->phaseOrder($yearId) >= 2, 403);
        $unitId = $this->requesterUnitId($request);
        abort_unless($unitId, 403, 'Unit pada assignment KSP / Ka.Ins belum tersedia.');

        $records = collect();
        foreach (self::MODULES as $module => $config) {
            $config['model']::query()
                ->with(['rkbu.subKategoriRkbu', 'rkbu.sumberDana', 'rkbu.unit'])
                ->whereHas('rkbu', fn ($query) => $query
                    ->where('tahun_anggaran_id', $yearId)
                    ->where(function ($approved) {
                        $approved->where('status', 'approved')
                            ->orWhereHas('workflowInstances', fn ($workflow) => $workflow->where('status', 'approved'));
                    }))
                ->orderBy('created_at')
                ->get()
                ->each(function ($detail) use (&$records, $module) {
                    $detail->request_module = $module;
                    $detail->request_quantity = $module === 'pegawai'
                        ? (float) ($detail->bulan ?? $detail->jumlah_volume ?? 0)
                        : ($module === 'persediaan'
                            ? (float) ($detail->rencana_pengadaan_tahun_x1 ?? $detail->jumlah_volume ?? 0)
                            : (float) ($detail->volume_1 ?? 1));
                    $detail->request_volume_2 = (float) ($detail->volume_2 ?: 1);
                    $detail->request_volume_1 = (float) ($detail->volume_1 ?? 1);
                    $detail->request_unit_1 = (string) ($detail->satuan_1 ?? '');
                    $detail->request_unit_2 = (string) ($detail->satuan_2 ?? '');
                    $detail->request_price = (float) ($detail->harga_satuan ?? 0);
                    $detail->request_ppn = (float) ($detail->ppn ?? 0);
                    $detail->request_shift_reduction = (float) ($detail->pergeseran_pengurangan ?? 0);
                    $detail->request_salary = (float) ($detail->gaji_pokok ?? 0);
                    $detail->request_salary_coefficient = (float) ($detail->koefisien_gaji ?? 0);
                    $detail->request_remuneration = (float) ($detail->remunerasi ?? 0);
                    $detail->request_remuneration_coefficient = (float) ($detail->koefisien_remunerasi ?? 0);
                    $detail->request_bpjs_rate = (float) ($detail->bpjs_kesehatan ?? 0)
                        + (float) ($detail->bpjs_tk ?? 0)
                        + (float) ($detail->bpjs_jht ?? 0);
                    $records->push($detail);
                });
        }
        app(UsulanBelanjaBalanceService::class)->applyToCollection($records);
        $sourceUnitIds = $this->requesterScopeUnitIds($request);
        $packageMode = $request->query('mode') === 'lintas-unit' ? 'lintas_unit' : 'dalam_cakupan';
        $sourceRecords = $records
            ->filter(fn ($record) => $record->rkbu
                && in_array((string) $record->rkbu->unit_id, $sourceUnitIds, true))
            ->values();
        $defaultModule = old('module');
        if (! $defaultModule || ! $records->contains(fn ($record) => $record->request_module === $defaultModule)) {
            $defaultModule = $records->first()?->request_module ?? 'barjas';
        }

        $subcategories = SubKategoriRkbu::query()
            ->with('kategori.jenis_kategori_rkbu')
            ->where('status', 'aktif')
            ->orderBy('kode_sub_kategori_rkbu')
            ->get()
            ->each(function ($subcategory) {
                $type = mb_strtolower((string) $subcategory->kategori?->jenis_kategori_rkbu?->nama_jenis_kategori_rkbu);
                $label = mb_strtolower((string) $subcategory->nama_sub_kategori_rkbu . ' ' . (string) $subcategory->kategori?->nama_kategori_rkbu);
                $subcategory->request_modules = collect([
                    'persediaan' => str_contains($type, 'persediaan'),
                    'barjas' => str_contains($type, 'barang jasa') || str_contains($type, 'barang dan jasa'),
                    'pegawai' => str_contains($type, 'pegawai'),
                    'modal_kantor' => str_contains($type, 'modal kantor') || str_contains($label, 'kantor'),
                    'modal_alkes' => str_contains($type, 'alat kesehatan') || str_contains($label, 'alkes'),
                ])->filter()->keys()->implode(',');
            });

        return view('rkbu.change-requests.package-create', [
            'modules' => self::MODULES,
            'records' => $records,
            'sourceRecords' => $sourceRecords,
            'destinationRecords' => $packageMode === 'lintas_unit' ? $records : $sourceRecords,
            'packageMode' => $packageMode,
            'defaultModule' => $defaultModule,
            'assignedUnitId' => $unitId,
            'subcategories' => $subcategories,
            'phaseName' => TahunAnggaran::with('fase')->find($yearId)?->fase?->nama_fase
                ?? session('fase_tahun_anggaran', 'Fase aktif'),
        ]);
    }

    public function store(Request $request, PaguAnggaranService $paguService, RkbuTransferPackageService $packageService)
    {
        $this->authorizeTransferRequester($request);
        $yearId = session('tahun_anggaran_id');
        abort_unless($yearId && $paguService->phaseOrder($yearId) >= 2, 403);
        $requesterUnitId = $this->requesterUnitId($request);
        abort_unless($requesterUnitId, 403, 'Unit pada assignment KSP / Ka.Ins belum tersedia.');
        $requesterScopeUnitIds = $this->requesterScopeUnitIds($request);

        $sourceLines = collect($request->input('source_lines', []))
            ->filter(fn ($line) => is_array($line) && (
                filled($line['detail_id'] ?? null)
                || filled($line['rkbu_id'] ?? null)
                || filled($line['quantity_reduction'] ?? null)
            ))
            ->values()
            ->all();
        $destinationLines = collect($request->input('destination_lines', []))
            ->filter(fn ($line) => is_array($line) && (
                filled($line['type'] ?? null)
                || filled($line['rkbu_id'] ?? null)
                || filled($line['detail_id'] ?? null)
                || filled($line['sub_kategori_rkbu_id'] ?? null)
                || filled($line['additional_quantity'] ?? null)
                || filled($line['nama_barang'] ?? null)
                || filled($line['amount'] ?? null)
            ))
            ->values()
            ->all();
        $request->merge(['source_lines' => $sourceLines, 'destination_lines' => $destinationLines]);

        $data = $request->validate([
            'package_mode' => ['required', Rule::in(['dalam_cakupan', 'lintas_unit'])],
            'module' => ['required', Rule::in(array_keys(self::MODULES))],
            'jenis_sumber_dana' => ['required', Rule::in(['BLUD', 'Non BLUD'])],
            'alasan' => ['required', 'string', 'max:5000'],
            'surat_usulan' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'source_lines' => ['required', 'array', 'min:1', 'max:20'],
            'source_lines.*.detail_id' => ['nullable', 'uuid'],
            'source_lines.*.rkbu_id' => ['nullable', 'uuid', 'exists:rkbus,id'],
            'source_lines.*.quantity_reduction' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'destination_lines' => ['required', 'array', 'min:1', 'max:20'],
            'destination_lines.*.type' => ['required', Rule::in(['existing', 'new'])],
            'destination_lines.*.detail_id' => ['nullable', 'uuid'],
            'destination_lines.*.additional_quantity' => ['nullable', 'numeric', 'gt:0'],
            'destination_lines.*.sub_kategori_rkbu_id' => ['nullable', 'uuid', 'exists:sub_kategori_rkbus,id_sub_kategori_rkbu'],
            'destination_lines.*.nama_barang' => ['nullable', 'string', 'max:255'],
            'destination_lines.*.spesifikasi' => ['nullable', 'string', 'max:5000'],
            'destination_lines.*.amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999999'],
        ]);

        $selectedSourceIds = [];
        foreach ($data['source_lines'] as $index => $line) {
            if (empty($line['detail_id']) && empty($line['rkbu_id'])) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.detail_id" => 'Pilih detail RKBU sumber.',
                ]);
            }
            $selectedId = ! empty($line['detail_id'])
                ? 'detail:' . $line['detail_id']
                : 'rkbu:' . $line['rkbu_id'];
            if (isset($selectedSourceIds[$selectedId])) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.detail_id" => 'Detail sumber yang sama hanya boleh dipilih satu kali.',
                ]);
            }
            $selectedSourceIds[$selectedId] = true;
            if (in_array($data['module'], ['pegawai', 'persediaan'], true)
                && (float) $line['quantity_reduction'] !== floor((float) $line['quantity_reduction'])) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.quantity_reduction" => 'Pengurangan bulan pegawai dan jumlah persediaan harus berupa bilangan bulat.',
                ]);
            }
        }

        foreach ($data['destination_lines'] as $index => $line) {
            if ($line['type'] === 'existing' && (empty($line['detail_id']) || empty($line['additional_quantity']))) {
                throw ValidationException::withMessages([
                    "destination_lines.{$index}.detail_id" => 'Pilih detail RKBU tujuan dan isi volume tambahan.',
                ]);
            }
            if ($line['type'] === 'existing'
                && in_array($data['module'], ['pegawai', 'persediaan'], true)
                && (float) $line['additional_quantity'] !== floor((float) $line['additional_quantity'])) {
                throw ValidationException::withMessages([
                    "destination_lines.{$index}.additional_quantity" => 'Tambahan bulan pegawai dan jumlah persediaan harus berupa bilangan bulat.',
                ]);
            }
            if ($line['type'] === 'new' && (empty($line['sub_kategori_rkbu_id']) || empty($line['nama_barang']) || empty($line['amount']))) {
                throw ValidationException::withMessages([
                    "destination_lines.{$index}.nama_barang" => 'Untuk draft baru, subkategori, nama item, dan nilai tambah wajib diisi.',
                ]);
            }
        }

        $sourceModel = $packageService->detailModel($data['module']);
        $sourceSnapshots = [];
        $sourceAccountId = null;
        $sourceTotal = 0.0;
        $totalReduction = 0.0;
        $fundingName = null;
        $balanceService = app(UsulanBelanjaBalanceService::class);

        foreach ($data['source_lines'] as $index => $line) {
            $detail = ! empty($line['detail_id'])
                ? $sourceModel::query()->find($line['detail_id'])
                : null;
            $sourceId = $detail?->rkbu_id ?? ($line['rkbu_id'] ?? null);
            $source = $sourceId ? Rkbu::query()
                ->with(['sumberDana', 'subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja'])
                ->where('tahun_anggaran_id', $yearId)
                ->find($sourceId) : null;
            $detail ??= $source
                ? $sourceModel::query()->where('rkbu_id', $source->id)->first()
                : null;
            if (! $source || ! $detail) {
                throw ValidationException::withMessages(["source_lines.{$index}.detail_id" => 'Detail RKBU sumber tidak ditemukan pada modul atau Tahun Anggaran aktif.']);
            }
            if (! in_array((string) $source->unit_id, $requesterScopeUnitIds, true)) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.detail_id" => 'RKBU sumber harus berasal dari unit dalam cakupan assignment KSP/Ka.Ins aktif Anda. Minta unit pemilik sumber mengajukan paket jika RKBU berada di luar cakupan tersebut.',
                ]);
            }
            if (! $this->isWorkflowApproved($source)) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.detail_id" => 'RKBU sumber paket harus sudah berstatus approved.',
                ]);
            }

            $accountId = $paguService->resolveAccountId($source);
            $currentTotal = (float) $detail->total_anggaran;
            $balanceService->applyToDetail($detail);
            $availableTotal = (float) $detail->sisa_anggaran_rkbu;
            $availableVolume = (float) $detail->sisa_vol_rkbu;
            $quantityReduction = (float) $line['quantity_reduction'];
            try {
                $reduction = $packageService->calculateReductionAmount($data['module'], $detail, $quantityReduction);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.quantity_reduction" => $exception->errors()['source_lines'][0] ?? 'Volume pengurangan tidak valid.',
                ]);
            }
            if ($reduction <= 0 || $reduction > $availableTotal) {
                throw ValidationException::withMessages(["source_lines.{$index}.quantity_reduction" => 'Volume pengurangan melebihi sisa anggaran yang belum terpakai atau dipesan.']);
            }
            if (RkbuChangeRequestLine::query()
                ->where('line_type', 'source')
                ->where('rkbu_id', $source->id)
                ->whereHas('changeRequest', fn ($query) => $query->whereIn('status', ['pending', 'confirmed']))
                ->exists()
                || RkbuChangeRequest::query()->where('rkbu_id', $source->id)->whereIn('status', ['pending', 'confirmed'])->exists()) {
                throw ValidationException::withMessages(["source_lines.{$index}.detail_id" => 'Detail sumber sudah terikat pada permintaan perubahan yang masih aktif.']);
            }
            if ($index === 0) {
                $sourceAccountId = $accountId;
                $fundingName = (string) $source->sumberDana?->nama_sumber_dana;
            }
            if (! $accountId
                || (string) $accountId !== (string) $sourceAccountId
                || mb_strtolower((string) $source->sumberDana?->nama_sumber_dana) !== mb_strtolower((string) $fundingName)
                || mb_strtolower((string) $source->sumberDana?->nama_sumber_dana) !== mb_strtolower($data['jenis_sumber_dana'])) {
                throw ValidationException::withMessages([
                    "source_lines.{$index}.detail_id" => 'Semua detail sumber harus memakai rekening belanja, tahun anggaran, dan sumber dana yang sama.',
                ]);
            }

            $sourceTotal += $currentTotal;
            $totalReduction += $reduction;
            $sourceSnapshots[] = [
                'rkbu' => $source,
                'detail' => $detail,
                'amount_before' => $currentTotal,
                'available_before' => $availableTotal,
                'available_volume_before' => $availableVolume,
                'amount' => $reduction,
                'quantity_reduction' => $quantityReduction,
                'module' => $data['module'],
                'detail_payload' => [
                    'source_detail_id' => $detail->id,
                    'formula_snapshot' => $packageService->formulaSnapshot($data['module'], $detail),
                    'quantity_reduction' => $quantityReduction,
                ],
            ];
        }

        $destinationSnapshots = [];
        $destinationRecordIds = [];
        $totalAddition = 0.0;
        $subcategoryQuery = $this->subcategoriesForModule($data['module']);
        foreach ($data['destination_lines'] as $index => $line) {
            $target = null;
            $targetDetail = null;
            $targetAmountBefore = 0.0;
            if ($line['type'] === 'existing') {
                if (! empty($line['sub_kategori_rkbu_id'])) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'Pilih satu detail RKBU tujuan yang sudah ada.']);
                }
                $targetDetail = $sourceModel::query()->find($line['detail_id']);
                $target = $targetDetail ? Rkbu::query()
                    ->with(['sumberDana', 'subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja'])
                    ->where('tahun_anggaran_id', $yearId)
                    ->find($targetDetail->rkbu_id) : null;
                if (! $target || ! $targetDetail) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'Detail RKBU tujuan tidak ditemukan pada modul atau Tahun Anggaran aktif.']);
                }
                if ($data['package_mode'] === 'dalam_cakupan'
                    && ! in_array((string) $target->unit_id, $requesterScopeUnitIds, true)) {
                    throw ValidationException::withMessages([
                        "destination_lines.{$index}.detail_id" => 'Tujuan paket dalam cakupan harus berasal dari unit di bawah KSP/Ka.Ins assignment aktif. Gunakan Ajukan Paket Lintas Unit jika tujuan berada di luar cakupan.',
                    ]);
                }
                if (! $this->isWorkflowApproved($target)) {
                    throw ValidationException::withMessages([
                        "destination_lines.{$index}.detail_id" => 'RKBU tujuan existing paket harus sudah berstatus approved.',
                    ]);
                }
                if (isset($destinationRecordIds[$targetDetail->id])) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'Detail tujuan yang sama hanya boleh dipilih satu kali.']);
                }
                $destinationRecordIds[$targetDetail->id] = true;
                if (collect($sourceSnapshots)->contains(fn ($sourceLine) => (string) $sourceLine['rkbu']->id === (string) $target->id)) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'Detail pada RKBU sumber tidak dapat sekaligus menjadi tujuan paket.']);
                }
                if (RkbuChangeRequestLine::query()
                    ->where('rkbu_id', $target->id)
                    ->whereHas('changeRequest', fn ($query) => $query->whereIn('status', ['pending', 'confirmed']))
                    ->exists()
                    || RkbuChangeRequest::query()->where('rkbu_id', $target->id)->whereIn('status', ['pending', 'confirmed'])->exists()) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'RKBU tujuan sudah terikat pada permintaan perubahan yang masih aktif.']);
                }
                $targetAmountBefore = (float) $targetDetail->total_anggaran;
                $targetSubcategoryId = $target->sub_kategori_rkbu_id;
            } else {
                if (empty($line['sub_kategori_rkbu_id']) || ! empty($line['detail_id'])) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.sub_kategori_rkbu_id" => 'Pilih subkategori tujuan untuk draft RKBU baru.']);
                }
                $subcategory = (clone $subcategoryQuery)->find($line['sub_kategori_rkbu_id']);
                if (! $subcategory) {
                    throw ValidationException::withMessages(["destination_lines.{$index}.sub_kategori_rkbu_id" => 'Subkategori tujuan tidak sesuai dengan modul.']);
                }
                $targetSubcategoryId = $subcategory->id_sub_kategori_rkbu;
            }

            $targetAccountId = $target
                ? $paguService->resolveAccountId($target)
                : $paguService->accountIdForSubcategory(
                    $yearId,
                    $targetSubcategoryId,
                    $data['jenis_sumber_dana'],
                    $sourceSnapshots[0]['rkbu']->sub_kegiatan_id,
                );
            if (! $targetAccountId || (string) $targetAccountId !== (string) $sourceAccountId) {
                throw ValidationException::withMessages([
                    "destination_lines.{$index}" => 'Rekening belanja setiap tujuan harus sama dengan rekening sumber pada tahap awal ini.',
                ]);
            }
            if ($target && mb_strtolower((string) $target->sumberDana?->nama_sumber_dana) !== mb_strtolower($fundingName)) {
                throw ValidationException::withMessages(["destination_lines.{$index}.detail_id" => 'Sumber dana RKBU tujuan harus sama dengan sumber dana paket.']);
            }

            $amount = $targetDetail
                ? $packageService->calculateAdditionalAmount($data['module'], $targetDetail, (float) $line['additional_quantity'])
                : round((float) $line['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    "destination_lines.{$index}.additional_quantity" => 'Volume tambahan tidak menghasilkan kenaikan anggaran. Periksa detail, harga, dan PPN tujuan.',
                ]);
            }
            $totalAddition += $amount;
            $detailPayload = [
                'nama_barang' => $targetDetail?->nama_barang ?? $targetDetail?->nama_pegawai ?? $line['nama_barang'],
                'spesifikasi' => $targetDetail?->spesifikasi ?? $line['spesifikasi'] ?? null,
                'target_unit_id' => (string) ($target?->unit_id ?? $requesterUnitId),
            ];
            if ($targetDetail) {
                $detailPayload['target_detail_id'] = $targetDetail->id;
                $detailPayload['additional_quantity'] = (float) $line['additional_quantity'];
                $detailPayload['formula_snapshot'] = $packageService->formulaSnapshot($data['module'], $targetDetail);
            }
            $destinationSnapshots[] = [
                'type' => $line['type'],
                'rkbu' => $target,
                'detail' => $targetDetail,
                'subcategory_id' => $targetSubcategoryId,
                'amount' => $amount,
                'amount_before' => $targetAmountBefore,
                'module' => $data['module'],
                'detail_payload' => $detailPayload,
            ];
        }

        $netReduction = $packageService->netReduction($totalReduction, $totalAddition);

        $file = $request->file('surat_usulan');
        $path = $file->store('rkbu-change-requests/' . $yearId, 'public');
        if (! $path) {
            throw ValidationException::withMessages(['surat_usulan' => 'Surat usulan gagal disimpan.']);
        }

        try {
            DB::transaction(function () use ($data, $sourceModel, $sourceSnapshots, $destinationSnapshots, $sourceTotal, $totalAddition, $netReduction, $balanceService, $packageService, $yearId, $request, $file, $path) {
                foreach ($sourceSnapshots as $index => $line) {
                    $lockedSource = Rkbu::query()->lockForUpdate()->findOrFail($line['rkbu']->id);
                    $lockedDetail = $sourceModel::query()
                        ->whereKey($line['detail']->id)
                        ->where('rkbu_id', $lockedSource->id)
                        ->lockForUpdate()
                        ->firstOrFail();
                    $balanceService->applyToDetail($lockedDetail);
                    if (abs((float) $lockedDetail->total_anggaran - (float) $line['amount_before']) > 0.005
                        || abs((float) $lockedDetail->sisa_anggaran_rkbu - (float) $line['available_before']) > 0.005
                        || abs((float) $lockedDetail->sisa_vol_rkbu - (float) $line['available_volume_before']) > 0.005
                        || ! $packageService->matchesFormulaSnapshot(
                            $line['module'],
                            $lockedDetail,
                            $line['detail_payload']['formula_snapshot'],
                        )
                        || abs($packageService->calculateReductionAmount(
                            $line['module'],
                            $lockedDetail,
                            $line['quantity_reduction'],
                        ) - (float) $line['amount']) > 0.005
                        || (float) $line['amount'] > (float) $lockedDetail->sisa_anggaran_rkbu
                        || RkbuChangeRequestLine::query()
                            ->where('line_type', 'source')
                            ->where('rkbu_id', $lockedSource->id)
                            ->whereHas('changeRequest', fn ($query) => $query->whereIn('status', ['pending', 'confirmed']))
                            ->exists()
                        || RkbuChangeRequest::query()->where('rkbu_id', $lockedSource->id)->whereIn('status', ['pending', 'confirmed'])->exists()) {
                        throw ValidationException::withMessages([
                            "source_lines.{$index}.detail_id" => 'Detail sumber sudah berubah atau terikat pada permintaan aktif. Muat ulang data sebelum mengirim paket.',
                        ]);
                    }
                }
                foreach ($destinationSnapshots as $index => $line) {
                    if (! $line['rkbu']) {
                        continue;
                    }
                    $lockedTarget = Rkbu::query()->lockForUpdate()->findOrFail($line['rkbu']->id);
                    $lockedDetail = $sourceModel::query()
                        ->whereKey($line['detail']->id)
                        ->where('rkbu_id', $lockedTarget->id)
                        ->lockForUpdate()
                        ->first();
                    if (abs((float) $lockedDetail->total_anggaran - (float) $line['amount_before']) > 0.005
                        || ! $packageService->matchesFormulaSnapshot(
                            $line['module'],
                            $lockedDetail,
                            (array) ($line['detail_payload']['formula_snapshot'] ?? []),
                        )
                        || abs($packageService->calculateAdditionalAmount(
                            $line['module'],
                            $lockedDetail,
                            (float) ($line['detail_payload']['additional_quantity'] ?? 0),
                        ) - (float) $line['amount']) > 0.005
                        || RkbuChangeRequestLine::query()
                            ->where('rkbu_id', $lockedTarget->id)
                            ->whereHas('changeRequest', fn ($query) => $query->whereIn('status', ['pending', 'confirmed']))
                            ->exists()
                        || RkbuChangeRequest::query()
                            ->where('rkbu_id', $lockedTarget->id)
                            ->whereIn('status', ['pending', 'confirmed'])
                            ->exists()) {
                        throw ValidationException::withMessages([
                            "destination_lines.{$index}.detail_id" => 'Detail tujuan berubah atau terikat pada permintaan aktif. Muat ulang data sebelum mengirim paket.',
                        ]);
                    }
                }

                $changeRequest = RkbuChangeRequest::query()->create([
                    'tahun_anggaran_id' => $yearId,
                    'rkbu_id' => $sourceSnapshots[0]['rkbu']->id,
                    'requested_by' => $request->user()->id,
                    'sub_kategori_rkbu_id' => $destinationSnapshots[0]['subcategory_id'],
                    'module' => $data['module'],
                    'jenis_permintaan' => 'paket_pergeseran',
                    'jenis_sumber_dana' => $data['jenis_sumber_dana'],
                    'nama_barang' => 'Paket pergeseran RKBU',
                    'spesifikasi' => null,
                    'detail_payload' => [
                        'total_pengurangan' => array_sum(array_column($sourceSnapshots, 'amount')),
                        'total_penambahan' => $totalAddition,
                        'selisih_bersih' => $netReduction,
                    ],
                    'nilai_anggaran_diminta' => $totalAddition,
                    'nilai_anggaran_sebelum' => $sourceTotal,
                    'rekening_belanja_asal_id' => $sourceSnapshots[0]['rkbu'] ? app(PaguAnggaranService::class)->resolveAccountId($sourceSnapshots[0]['rkbu']) : null,
                    'jenis_sumber_dana_sebelum' => $data['jenis_sumber_dana'],
                    'alasan' => $data['alasan'],
                    'surat_usulan_path' => $path,
                    'surat_usulan_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                    'status' => 'pending',
                ]);

                foreach ($sourceSnapshots as $line) {
                    $changeRequest->lines()->create([
                        'line_type' => 'source',
                        'rkbu_id' => $line['rkbu']->id,
                        'module' => $line['module'],
                        'amount' => $line['amount'],
                        'amount_before' => $line['amount_before'],
                        'detail_payload' => $line['detail_payload'] + [
                            'available_before' => $line['available_before'],
                            'available_volume_before' => $line['available_volume_before'],
                        ],
                    ]);
                }
                foreach ($destinationSnapshots as $line) {
                    $changeRequest->lines()->create([
                        'line_type' => 'destination',
                        'destination_type' => $line['type'],
                        'rkbu_id' => $line['rkbu']?->id,
                        'sub_kategori_rkbu_id' => $line['subcategory_id'],
                        'module' => $line['module'],
                        'amount' => $line['amount'],
                        'amount_before' => $line['amount_before'],
                        'detail_payload' => $line['detail_payload'],
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('rkbu.change-requests.index')
            ->with('success', 'Paket pergeseran RKBU berhasil dikirim untuk konfirmasi.');
    }

    public function report(Request $request, string $id, RkbuTransferPackageService $packageService)
    {
        $changeRequest = RkbuChangeRequest::query()
            ->with([
                'requester',
                'confirmer',
                'lines.rkbu.subKategoriRkbu',
                'lines.subKategori',
                'lines.createdRkbu.subKategoriRkbu',
                'workflowInstance.approvals.validatorUser',
                'workflowInstance.approvals.assignment.user',
                'workflowInstance.approvals.position',
                'workflowInstance.approvals.workflowStep.position',
                'workflowInstance.approvals.workflowStep.systemRole',
                'workflowInstance.approvals.workflowStep.validatorRole',
                'workflowInstance.approvals.logs',
            ])
            ->findOrFail($id);
        abort_unless($this->canView($request, $changeRequest), 403);
        abort_unless($changeRequest->jenis_permintaan === 'paket_pergeseran', 404);
        $changeRequest->lines->where('line_type', 'source')->each(function ($line) use ($packageService) {
            $model = $packageService->detailModel($line->module);
            $detailQuery = $model::query()->where('rkbu_id', $line->rkbu_id);
            if (! empty($line->detail_payload['source_detail_id'])) {
                $detailQuery->whereKey($line->detail_payload['source_detail_id']);
            }
            $detail = $detailQuery->first();
            $line->item_name = $detail?->nama_barang ?? $detail?->nama_pegawai ?? 'Rincian sumber';
        });

        $requestNumber = 'PR-' . strtoupper(substr($changeRequest->id, 0, 8));
        $qrCodeData = static function (string $payload): string {
            $writer = new BaconQrCodeWriter(new GDLibRenderer(180, 4));

            return 'data:image/png;base64,' . base64_encode($writer->writeString($payload));
        };
        $signatureQr = function (string $name, ?string $nip, string $position, $approvedAt) use ($requestNumber, $qrCodeData): ?string {
            if (! $approvedAt || $name === 'Belum ditentukan') {
                return null;
            }

            return $qrCodeData(implode("\n", [
                'Pengesahan paket pergeseran RKBU',
                'Nomor permintaan: ' . $requestNumber,
                'Disetujui oleh: ' . $name,
                'NIP: ' . ($nip ?: '-'),
                'Jabatan: ' . $position,
                'Waktu: ' . $approvedAt->format('d/m/Y H:i'),
            ]));
        };
        $formatDate = static fn ($date): ?string => $date?->format('d/m/Y H:i');

        $signatures = collect();
        $requester = $changeRequest->requester;
        $submissionQr = $requester && $changeRequest->created_at
            ? $qrCodeData(implode("\n", [
                'Pengajuan paket pergeseran RKBU',
                'Nomor permintaan: ' . $requestNumber,
                'Diajukan oleh: ' . $requester->nama,
                'NIP: ' . ($requester->nip ?: '-'),
                'Waktu: ' . $changeRequest->created_at->format('d/m/Y H:i'),
            ]))
            : null;
        $signatures->push([
            'jabatan' => 'Operator Pengusul',
            'nama' => $requester?->nama ?? 'Belum ditentukan',
            'nip' => $requester?->nip,
            'status_label' => 'Diajukan ' . ($formatDate($changeRequest->created_at) ?? ''),
            'qr_code' => $submissionQr,
        ]);

        $reviewerApproved = $changeRequest->workflowInstance !== null
            || in_array($changeRequest->status, ['confirmed', 'processed'], true);
        $reviewerRejected = ! $reviewerApproved && $changeRequest->status === 'rejected';
        $reviewerStatus = $reviewerApproved ? 'approved' : ($reviewerRejected ? 'rejected' : 'pending');
        $reviewerAt = $changeRequest->confirmed_at;
        $reviewerName = $changeRequest->confirmer?->nama ?? 'Belum ditentukan';
        $reviewerPosition = 'Perencana / Reviewer';
        $signatures->push([
            'jabatan' => $reviewerPosition,
            'nama' => $reviewerName,
            'nip' => $changeRequest->confirmer?->nip,
            'status_label' => match ($reviewerStatus) {
                'approved' => 'Disetujui ' . ($formatDate($reviewerAt) ?? ''),
                'rejected' => 'Ditolak ' . ($formatDate($reviewerAt) ?? ''),
                default => 'Menunggu konfirmasi',
            },
            'qr_code' => $reviewerStatus === 'approved'
                ? $signatureQr($reviewerName, $changeRequest->confirmer?->nip, $reviewerPosition, $reviewerAt)
                : null,
        ]);

        foreach (($changeRequest->workflowInstance?->approvals ?? collect())
            ->sortBy(fn ($approval) => str_pad((string) $approval->sequence, 5, '0', STR_PAD_LEFT)
                . '-' . ($approval->created_at?->format('YmdHis') ?? ''))
            as $approval) {
            $approver = $approval->validatorUser ?? $approval->assignment?->user;
            $position = $approval->position?->nama_jabatan
                ?? $approval->workflowStep?->position?->nama_jabatan
                ?? $approval->workflowStep?->systemRole?->nama_role
                ?? $approval->workflowStep?->validatorRole?->nama_validator
                ?? 'Pejabat';
            $name = $approver?->nama ?? 'Belum ditentukan';
            $approvalAt = $approval->approved_at
                ?? $approval->logs->where('aksi', 'approved')->sortBy('aksi_at')->last()?->aksi_at;
            $statusLabel = match ($approval->status) {
                'approved' => 'Disetujui ' . ($formatDate($approvalAt) ?? ''),
                'rejected' => 'Ditolak ' . ($formatDate($approvalAt ?? $approval->closed_at) ?? ''),
                'revision' => 'Perlu revisi ' . ($formatDate($approvalAt ?? $approval->closed_at) ?? ''),
                'pending' => 'Menunggu approval',
                default => ucfirst((string) $approval->status),
            };

            $signatures->push([
                'jabatan' => $position,
                'nama' => $name,
                'nip' => $approver?->nip,
                'status_label' => $statusLabel,
                'qr_code' => $approval->status === 'approved'
                    ? $signatureQr($name, $approver?->nip, $position, $approvalAt)
                    : null,
            ]);
        }

        return Pdf::loadView('rkbu.change-requests.package-report', compact('changeRequest', 'signatures'))
            ->setPaper('a4', 'portrait')
            ->stream('pergeseran-rkbu-' . substr($changeRequest->id, 0, 8) . '.pdf');
    }

    private function authorizeTransferRequester(Request $request): void
    {
        $assignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($request->user());
        abort_unless($assignment, 403, 'Pengaju paket harus memiliki assignment jabatan aktif.');
        $level = trim((string) $assignment->position?->level_jabatan);
        abort_unless(
            preg_match('/(^|[^A-Z])KSP([^A-Z]|$)|KA\.?\s*INS/i', $level) === 1,
            403,
            'Paket pergeseran hanya dapat diajukan oleh Operator dengan level jabatan KSP / Ka.Ins.'
        );
    }

    private function requesterUnitId(Request $request): ?string
    {
        $assignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($request->user());
        $unitId = $assignment?->position?->unit_id ?? $request->user()?->unit_id;
        return $unitId ? (string) $unitId : null;
    }

    /**
     * Unit scope includes the active KSP/Ka.Ins position's unit and units
     * attached to positions below it in the organizational position tree.
     * This allows one KSP/Ka.Ins assignment to cover several child units.
     */
    private function requesterScopeUnitIds(Request $request): array
    {
        $assignment = app(\App\Services\Workflow\PositionAssignmentService::class)->getUserAssignment($request->user());
        $rootPositionId = $assignment?->position_id;
        if (! $rootPositionId) return [];

        $positions = DB::table('positions')->get(['id', 'parent_id', 'unit_id']);
        $positionIds = collect([(string) $rootPositionId]);

        do {
            $descendantIds = $positions
                ->filter(fn ($position) => $position->parent_id !== null
                    && $positionIds->contains((string) $position->parent_id))
                ->pluck('id')
                ->map(fn ($id) => (string) $id);
            $nextPositionIds = $positionIds->merge($descendantIds)->unique()->values();
            $changed = $nextPositionIds->count() !== $positionIds->count();
            $positionIds = $nextPositionIds;
        } while ($changed);

        return $positions
            ->filter(fn ($position) => $position->unit_id !== null
                && $positionIds->contains((string) $position->id))
            ->pluck('unit_id')
            ->map(fn ($unitId) => (string) $unitId)
            ->unique()
            ->values()
            ->all();
    }

    private function approvedRkbuIdsForRequester()
    {
        $assignments = app(\App\Services\Workflow\PositionAssignmentService::class)->getCurrentAssignments();
        if ($assignments->isEmpty()) return collect();

        return app(\App\DataTables\Workflow\WorkflowApprovalDataTable::class)
            ->approvalsForCurrentPosition($assignments)
            ->where('approvals.status', 'approved')
            ->whereHas('workflowInstance', fn ($workflow) => $workflow
                ->where('status', 'approved')
                ->whereNull('rkbu_change_request_id'))
            ->with('workflowInstance')
            ->get()
            ->pluck('workflowInstance.dokumen_id')
            ->filter()
            ->unique()
            ->values();
    }

    private function isWorkflowApproved(Rkbu $rkbu): bool
    {
        return $rkbu->status === 'approved'
            || $rkbu->workflowInstances()->where('status', 'approved')->exists();
    }

    private function canView(Request $request, RkbuChangeRequest $changeRequest): bool
    {
        $user = $request->user();
        $isWorkflowApprover = $user && (
            $user->hasRole('Super Admin')
            || $user->hasRole('Administrator')
            || app(\App\DataTables\Workflow\WorkflowApprovalDataTable::class)
                ->approvalsForCurrentPosition(app(\App\Services\Workflow\PositionAssignmentService::class)->getCurrentAssignments())
                ->where('status', 'pending')
                ->whereHas('workflowInstance', fn ($query) => $query
                    ->where('rkbu_change_request_id', $changeRequest->id))
                ->exists()
        );

        return $user && (
            $user->hasRole('Perencana')
            || $user->hasRole('Super Admin')
            || app(\App\Services\Workflow\RkbuTransferPackageService::class)->canConfirm($user)
            || (string) $changeRequest->requested_by === (string) $user->id
            || $isWorkflowApprover
        );
    }

    private function subcategoriesForModule(string $module)
    {
        $query = SubKategoriRkbu::query()
            ->where('status', 'aktif')
            ->whereHas('kategori.jenis_kategori_rkbu', function ($query) use ($module) {
                match ($module) {
                    'persediaan' => $query->where('nama_jenis_kategori_rkbu', 'like', '%persediaan%'),
                    'modal_kantor' => $query->where(function ($types) {
                        $types->where('nama_jenis_kategori_rkbu', 'like', '%modal kantor%')
                            ->orWhere('nama_jenis_kategori_rkbu', 'like', '%modal%');
                    }),
                    'modal_alkes' => $query->where(function ($types) {
                        $types->where('nama_jenis_kategori_rkbu', 'like', '%alat kesehatan%')
                            ->orWhere('nama_jenis_kategori_rkbu', 'like', '%modal%');
                    }),
                    'pegawai' => $query->where('nama_jenis_kategori_rkbu', 'like', '%pegawai%'),
                    default => $query->where(function ($types) {
                        $types->where('nama_jenis_kategori_rkbu', 'like', '%barang jasa%')
                            ->orWhere('nama_jenis_kategori_rkbu', 'like', '%barang dan jasa%');
                    }),
                };
            });

        if ($module === 'modal_kantor') {
            $query->where(function ($categories) {
                $categories->where('nama_sub_kategori_rkbu', 'like', '%kantor%')
                    ->orWhereHas('kategori', fn ($category) => $category->where('nama_kategori_rkbu', 'like', '%kantor%'))
                    ->orWhereHas('kategori.jenis_kategori_rkbu', fn ($type) => $type->where('nama_jenis_kategori_rkbu', 'like', '%modal kantor%'));
            });
        } elseif ($module === 'modal_alkes') {
            $query->where(function ($categories) {
                $categories->where('nama_sub_kategori_rkbu', 'like', '%alkes%')
                    ->orWhere('nama_sub_kategori_rkbu', 'like', '%alat kesehatan%')
                    ->orWhereHas('kategori', fn ($category) => $category->where('nama_kategori_rkbu', 'like', '%alkes%')->orWhere('nama_kategori_rkbu', 'like', '%alat kesehatan%'));
            });
        }

        return $query;
    }
}
