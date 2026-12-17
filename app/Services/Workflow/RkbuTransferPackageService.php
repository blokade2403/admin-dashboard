<?php

namespace App\Services\Workflow;

use App\Models\MasterBackend\SettingInput\SumberDana;
use App\Models\MasterBackend\SettingInput\PaguSubkategoriRkbu;
use App\Models\MasterBackend\SettingInput\PaguSubkategoriRkbuHistory;
use App\Models\MasterBackend\SettingInput\TahunAnggaran;
use App\Models\MasterBackend\SettingUser\Position;
use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\UserProfil\User;
use App\Models\MasterBackend\SettingRkbu\SubKategoriRkbu;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuChangeRequest;
use App\Models\Rkbu\RkbuChangeRequestLine;
use App\Models\Rkbu\RkbuDetailBarjas;
use App\Models\Rkbu\RkbuDetailModal;
use App\Models\Rkbu\RkbuDetailModalAlkes;
use App\Models\Rkbu\RkbuDetailPegawai;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Models\WorkFlow\Approval;
use App\Models\WorkFlow\WorkflowInstance;
use App\Models\WorkFlow\Workflow;
use App\Models\WorkFlow\WorkflowStep;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RkbuTransferPackageService
{
    private const DETAIL_MODELS = [
        'barjas' => RkbuDetailBarjas::class,
        'persediaan' => RkbuDetailPersediaan::class,
        'modal_kantor' => RkbuDetailModal::class,
        'modal_alkes' => RkbuDetailModalAlkes::class,
        'pegawai' => RkbuDetailPegawai::class,
    ];

    public function detailModel(string $module): string
    {
        if (! isset(self::DETAIL_MODELS[$module])) {
            throw ValidationException::withMessages(['module' => 'Modul RKBU tidak dikenal.']);
        }

        return self::DETAIL_MODELS[$module];
    }

    public function formulaSnapshot(string $module, $detail): array
    {
        $fields = $module === 'pegawai'
            ? ['bulan', 'gaji_pokok', 'remunerasi', 'koefisien_gaji', 'koefisien_remunerasi', 'bpjs_kesehatan', 'bpjs_tk', 'bpjs_jht', 'pergeseran_pengurangan']
            : ($module === 'persediaan'
                ? ['rencana_pengadaan_tahun_x1', 'harga_satuan', 'ppn', 'pergeseran_pengurangan']
                : ['volume_1', 'volume_2', 'harga_satuan', 'ppn', 'pergeseran_pengurangan']);

        return collect($fields)
            ->mapWithKeys(fn ($field) => [$field => round((float) ($detail->getAttribute($field) ?? 0), 4)])
            ->all();
    }

    public function matchesFormulaSnapshot(string $module, $detail, array $snapshot): bool
    {
        $current = $this->formulaSnapshot($module, $detail);
        if (count($current) !== count($snapshot)
            || array_diff_key($current, $snapshot) !== []
            || array_diff_key($snapshot, $current) !== []) {
            return false;
        }

        foreach ($current as $field => $value) {
            if (abs((float) $value - (float) $snapshot[$field]) > 0.00005) {
                return false;
            }
        }

        return true;
    }

    public function calculateAdditionalAmount(string $module, $detail, float $additionalQuantity): float
    {
        $attributes = $this->additionalQuantityAttributes($module, $detail, $additionalQuantity);

        return round((float) $attributes['total_anggaran'] - (float) $detail->total_anggaran, 2);
    }

    public function applyAdditionalQuantity(string $module, $detail, float $additionalQuantity): void
    {
        $detail->fill($this->additionalQuantityAttributes($module, $detail, $additionalQuantity));
        $detail->save();
    }

    public function calculateReductionAmount(string $module, $detail, float $quantityReduction): float
    {
        return $this->quantityReductionChange($module, $detail, $quantityReduction)['amount'];
    }

    public function applyQuantityReduction(string $module, $detail, float $quantityReduction): void
    {
        $change = $this->quantityReductionChange($module, $detail, $quantityReduction);
        $detail->fill($change['attributes']);
        $detail->save();
    }

    private function quantityReductionChange(string $module, $detail, float $quantityReduction): array
    {
        if ($quantityReduction <= 0) {
            throw ValidationException::withMessages(['source_lines' => 'Volume pengurangan harus lebih besar dari nol.']);
        }
        if (in_array($module, ['pegawai', 'persediaan'], true) && $quantityReduction !== floor($quantityReduction)) {
            throw ValidationException::withMessages(['source_lines' => 'Bulan pegawai dan jumlah persediaan harus berupa bilangan bulat.']);
        }

        $shiftReduction = (float) ($detail->pergeseran_pengurangan ?? 0);
        $totalBefore = (float) $detail->total_anggaran;
        $availableVolumeBefore = (float) ($detail->sisa_vol_rkbu ?? $detail->jumlah_volume ?? 0);
        $availableBudgetBefore = (float) ($detail->sisa_anggaran_rkbu ?? $detail->total_anggaran ?? 0);

        if ($module === 'pegawai') {
            $monthsBefore = (int) ($detail->bulan ?? $detail->jumlah_volume ?? 0);
            $months = $monthsBefore - (int) $quantityReduction;
            if ($months < 0) {
                throw ValidationException::withMessages(['source_lines' => 'Volume pengurangan melebihi bulan pada detail RKBU.']);
            }

            $salary = (float) ($detail->gaji_pokok ?? 0);
            $salaryCoefficient = (float) ($detail->koefisien_gaji ?? 0);
            $remuneration = (float) ($detail->remunerasi ?? 0);
            $remunerationCoefficient = (float) ($detail->koefisien_remunerasi ?? 0);
            $bpjsRate = (float) ($detail->bpjs_kesehatan ?? 0)
                + (float) ($detail->bpjs_tk ?? 0)
                + (float) ($detail->bpjs_jht ?? 0);
            $salaryTotal = $salary * $months * $salaryCoefficient * (1 + $bpjsRate / 100);
            $remunerationTotal = $remuneration * $months * $remunerationCoefficient;
            $newTotal = max(0, round($salaryTotal + $remunerationTotal - $shiftReduction, 2));
            $quantityUnitsReduced = $quantityReduction;
            $attributes = [
                'bulan' => $months,
                'jumlah_volume' => $months,
                'total_gaji_pokok' => round($salaryTotal, 2),
                'total_remunerasi' => round($remunerationTotal, 2),
            ];
        } elseif ($module === 'persediaan') {
            $quantityBefore = (float) ($detail->rencana_pengadaan_tahun_x1 ?? $detail->jumlah_volume ?? 0);
            $quantity = $quantityBefore - $quantityReduction;
            if ($quantity < 0) {
                throw ValidationException::withMessages(['source_lines' => 'Volume pengurangan melebihi rencana pengadaan.']);
            }

            $quantityUnitsReduced = $quantityReduction;
            $attributes = [
                'rencana_pengadaan_tahun_x1' => $quantity,
                'jumlah_volume' => $quantity,
            ];
            $newTotal = max(0, round(
                $quantity * (float) $detail->harga_satuan * (1 + (float) ($detail->ppn ?? 0) / 100) - $shiftReduction,
                2
            ));
        } else {
            $volume1Before = $detail->volume_1 === null ? 1.0 : (float) $detail->volume_1;
            $volume2 = (float) ($detail->volume_2 ?: 1);
            $volume1 = $volume1Before - $quantityReduction;
            if ($volume1 < 0) {
                throw ValidationException::withMessages(['source_lines' => 'Volume pengurangan melebihi volume pada detail RKBU.']);
            }

            $quantity = $volume1 * $volume2;
            $quantityUnitsReduced = $quantityReduction * $volume2;
            $attributes = [
                'volume_1' => $volume1,
                'volume_2' => $volume2,
                'jumlah_volume' => $quantity,
            ];
            $newTotal = max(0, round(
                $quantity * (float) $detail->harga_satuan * (1 + (float) ($detail->ppn ?? 0) / 100) - $shiftReduction,
                2
            ));
        }

        $amount = round($totalBefore - $newTotal, 2);
        if ($quantityUnitsReduced > $availableVolumeBefore + 0.00001 || $amount > $availableBudgetBefore + 0.005) {
            throw ValidationException::withMessages([
                'source_lines' => 'Volume pengurangan melebihi sisa yang belum terpakai atau dipesan.',
            ]);
        }
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'source_lines' => 'Volume yang dipilih tidak menghasilkan pengurangan anggaran.',
            ]);
        }

        return [
            'amount' => $amount,
            'quantity_units_reduced' => $quantityUnitsReduced,
            'attributes' => $attributes + [
                'total_anggaran' => $newTotal,
                'sisa_vol_rkbu' => max(0, $availableVolumeBefore - $quantityUnitsReduced),
                'sisa_anggaran_rkbu' => max(0, round($availableBudgetBefore - $amount, 2)),
                'status_komponen' => 'approved',
            ],
        ];
    }

    private function additionalQuantityAttributes(string $module, $detail, float $additionalQuantity): array
    {
        if ($additionalQuantity <= 0) {
            throw ValidationException::withMessages(['destination_lines' => 'Volume tambahan harus lebih besar dari nol.']);
        }

        $reduction = (float) ($detail->pergeseran_pengurangan ?? 0);
        $availableVolumeBefore = (float) ($detail->sisa_vol_rkbu ?? $detail->jumlah_volume ?? 0);
        $availableBudgetBefore = (float) ($detail->sisa_anggaran_rkbu ?? $detail->total_anggaran ?? 0);
        $totalBefore = (float) $detail->total_anggaran;
        if ($module === 'pegawai') {
            $months = (int) ($detail->bulan ?? 1) + (int) $additionalQuantity;
            $salary = (float) ($detail->gaji_pokok ?? 0);
            $salaryCoefficient = (float) ($detail->koefisien_gaji ?? 0);
            $remuneration = (float) ($detail->remunerasi ?? 0);
            $remunerationCoefficient = (float) ($detail->koefisien_remunerasi ?? 0);
            $bpjsRate = (float) ($detail->bpjs_kesehatan ?? 0)
                + (float) ($detail->bpjs_tk ?? 0)
                + (float) ($detail->bpjs_jht ?? 0);
            $salaryTotal = $salary * $months * $salaryCoefficient * (1 + $bpjsRate / 100);
            $remunerationTotal = $remuneration * $months * $remunerationCoefficient;
            $total = max(0, round($salaryTotal + $remunerationTotal - $reduction, 2));

            return [
                'bulan' => $months,
                'jumlah_volume' => $months,
                'total_gaji_pokok' => round($salaryTotal, 2),
                'total_remunerasi' => round($remunerationTotal, 2),
                'total_anggaran' => $total,
                'sisa_vol_rkbu' => max(0, $availableVolumeBefore + $additionalQuantity),
                'sisa_anggaran_rkbu' => max(0, $availableBudgetBefore + $total - $totalBefore),
                'status_komponen' => 'draft',
            ];
        }

        if ($module === 'persediaan') {
            $currentQuantity = (float) ($detail->rencana_pengadaan_tahun_x1 ?? $detail->jumlah_volume ?? 0);
            $quantity = $currentQuantity + (int) $additionalQuantity;
            $attributes = ['rencana_pengadaan_tahun_x1' => $quantity];
        } else {
            $volume1Before = $detail->volume_1 === null ? 1.0 : (float) $detail->volume_1;
            $volume2 = (float) ($detail->volume_2 ?: 1);
            $currentQuantity = $volume1Before * $volume2;
            $volume1 = $volume1Before + $additionalQuantity;
            $quantity = $volume1 * $volume2;
            $attributes = ['volume_1' => $volume1, 'volume_2' => $volume2];
        }

        $subtotal = $quantity * (float) $detail->harga_satuan;
        $total = max(0, round($subtotal * (1 + (float) ($detail->ppn ?? 0) / 100) - $reduction, 2));

        return $attributes + [
            'jumlah_volume' => $quantity,
            'total_anggaran' => $total,
            'sisa_vol_rkbu' => max(0, $availableVolumeBefore + $quantity - $currentQuantity),
            'sisa_anggaran_rkbu' => max(0, $availableBudgetBefore + $total - $totalBefore),
            'status_komponen' => 'draft',
        ];
    }

    public function netReduction(float $totalReduction, float $totalAddition): float
    {
        if ($totalAddition > $totalReduction) {
            throw ValidationException::withMessages([
                'destination_lines' => 'Total penambahan tidak boleh melebihi pengurangan. Tambahan bersih membutuhkan sumber anggaran tersendiri.',
            ]);
        }

        return round($totalReduction - $totalAddition, 2);
    }

    public function startApprovalWorkflow(RkbuChangeRequest $changeRequest): void
    {
        $workflow = Workflow::query()->where('modul', 'PERGESERAN RKBU')->first();
        $steps = $workflow?->steps()->get() ?? collect();
        $plannerStep = $steps->firstWhere('step_order', 1);
        $headStep = $steps->firstWhere('step_order', 2);
        $directorStep = $steps->firstWhere('step_order', 3);
        if (! $workflow || ! $plannerStep || ! $headStep || ! $directorStep
            || mb_strtolower((string) $headStep->approval_type) !== 'parallel'
            || mb_strtolower((string) $directorStep->approval_type) !== 'sequential') {
            throw ValidationException::withMessages(['workflow' => 'Konfigurasi wajib workflow Pergeseran RKBU harus memiliki step Perencana, validasi Kabag/Kabid paralel, dan persetujuan Direktur berurutan.']);
        }
        $this->assertSupportedValidator($plannerStep);
        $this->assertSupportedValidator($headStep);
        $this->assertSupportedValidator($directorStep);

        $requester = $changeRequest->requester;
        $submitterAssignment = $requester ? $this->activeAssignments()->where('user_id', $requester->id)->first() : null;
        if (! $submitterAssignment) {
            throw ValidationException::withMessages(['workflow' => 'Pengaju tidak memiliki assignment aktif. Perbarui assignment sebelum mengonfirmasi paket.']);
        }
        $headAssignments = $this->resolveAffectedHeadAssignments($changeRequest, $headStep);
        if ($headAssignments->isEmpty()) {
            throw ValidationException::withMessages(['workflow' => 'Tidak ditemukan assignment Kabag/Kabid aktif pada unit yang terdampak. Lengkapi struktur unit sebelum mengonfirmasi paket.']);
        }
        $directorAssignment = $this->resolveCommonDirector($headAssignments, $directorStep);
        if (! $directorAssignment) {
            throw ValidationException::withMessages(['workflow' => 'Unit terdampak tidak memiliki satu Direktur bersama yang aktif sesuai konfigurasi workflow. Perbaiki struktur jabatan atau konfigurasi step Direktur.']);
        }

        $source = $changeRequest->lines()->where('line_type', 'source')->with('rkbu')->first()?->rkbu;
        $source ??= Rkbu::query()->find($changeRequest->rkbu_id);
        if (! $source) {
            throw ValidationException::withMessages(['source_lines' => 'RKBU sumber paket tidak ditemukan untuk memulai approval.']);
        }
        $instance = WorkflowInstance::query()->create([
            'workflow_id' => $workflow->id,
            'current_step_id' => $headStep->id,
            'current_position_id' => $headAssignments->first()['assignment']->position_id,
            'dokumen_id' => $source->id,
            'dokumen_type' => 'rkbu',
            'rkbu_change_request_id' => $changeRequest->id,
            'submitted_by' => $changeRequest->requested_by,
            'submitted_position_id' => $submitterAssignment->position_id,
            'submitted_assignment_id' => $submitterAssignment->id,
            'submitted_at' => now(),
            'status' => 'proses',
        ]);
        foreach ($headAssignments as $headAssignment) {
            Approval::query()->create([
                'workflow_instance_id' => $instance->id,
                'workflow_step_id' => $headStep->id,
                'validator_user_id' => $headAssignment['assignment']->user_id,
                'position_id' => $headAssignment['assignment']->position_id,
                'position_assignment_id' => $headAssignment['assignment']->id,
                'context_snapshot' => ['step' => 'Validasi dampak unit', 'units' => array_values($headAssignment['units']), 'impacts' => array_values($headAssignment['impacts'])],
                'received_at' => now(),
                'sequence' => $headStep->step_order,
                'is_current' => true,
                'status' => 'pending',
            ]);
        }
        // Keep the configured final assignment in the workflow snapshot so the
        // last unit head can activate exactly this director after all approvals.
        $instance->approvals()->create([
            'workflow_step_id' => $directorStep->id,
            'validator_user_id' => $directorAssignment->user_id,
            'position_id' => $directorAssignment->position_id,
            'position_assignment_id' => $directorAssignment->id,
            'context_snapshot' => ['step' => 'Persetujuan final Direktur', 'unit_head_assignments' => $headAssignments->map(fn ($item) => [
                'assignment_id' => $item['assignment']->id,
                'position_id' => $item['assignment']->position_id,
                'pejabat' => $item['assignment']->user?->nama,
                'jabatan' => $item['assignment']->position?->nama_jabatan,
                'units' => array_values($item['units']),
            ])->values()->all()],
            'received_at' => now(),
            'sequence' => $directorStep->step_order,
            'is_current' => false,
            // The director stays queued until every affected unit head approves.
            'status' => 'queued',
        ]);
    }

    public function canConfirm(User $user): bool
    {
        if ($user->hasRole('Super Admin')) return true;
        $step = Workflow::query()->where('modul', 'PERGESERAN RKBU')->first()?->steps()->where('step_order', 1)->first();
        if (! $step) return false;
        return $this->matchesConfiguredValidator($step, $user);
    }

    private function assertSupportedValidator(WorkflowStep $step): void
    {
        $type = $step->validator_type ?: ($step->position_id ? 'position' : 'hierarchy');
        if (! in_array($type, ['hierarchy', 'position', 'role', 'user'], true)) {
            throw ValidationException::withMessages(['workflow' => 'Tipe validator workflow Pergeseran RKBU belum didukung.']);
        }
        if (($type === 'position' && ! $step->position_id)
            || ($type === 'role' && ! $step->role_id)
            || ($type === 'user' && ! $step->validator_role_id)
            || ($type === 'hierarchy' && (int) $step->hierarchy_level < 1)) {
            throw ValidationException::withMessages(['workflow' => 'Konfigurasi validator pada Workflow Step belum lengkap.']);
        }
    }

    private function matchesConfiguredValidator(WorkflowStep $step, User $user): bool
    {
        $type = $step->validator_type ?: ($step->position_id ? 'position' : 'hierarchy');
        $assignments = $this->activeAssignments()->where('user_id', $user->id)->get();
        return match ($type) {
            'position' => $assignments->contains(fn ($assignment) => (string) $assignment->position_id === (string) $step->position_id),
            'role' => $step->role_id && $user->roles()->whereKey($step->role_id)->exists(),
            'user' => $step->validator_role_id && $user->validatorRoles()->whereKey($step->validator_role_id)->exists(),
            'hierarchy' => $assignments->contains(function ($assignment) use ($step) {
                $position = $assignment->position;
                for ($level = 0; $position && $level < (int) $step->hierarchy_level; $level++) $position = $position->parent;
                return $position && $this->activeAssignments()->where('position_id', $position->id)->exists();
            }),
            default => false,
        };
    }

    private function resolveAffectedHeadAssignments(RkbuChangeRequest $changeRequest, WorkflowStep $step)
    {
        $lineRows = $changeRequest->lines()->with(['rkbu.creator', 'createdRkbu.creator'])->get();
        $assignments = collect();
        foreach ($lineRows as $line) {
            $isNewDestination = $line->line_type === 'destination' && $line->destination_type === 'new';
            $rkbu = $line->rkbu ?? $line->createdRkbu;
            if (! $isNewDestination && ! $rkbu && $line->line_type === 'destination') $rkbu = $lineRows->firstWhere('line_type', 'source')?->rkbu;
            $owner = $rkbu?->creator;
            $payload = $line->detail_payload ?? [];
            $unitId = (string) ($isNewDestination ? ($payload['target_unit_id'] ?? '') : ($rkbu?->unit_id ?? ''));
            $ownerUserId = $isNewDestination ? $changeRequest->requested_by : $owner?->id;
            $ownerAssignment = $ownerUserId && $unitId !== ''
                ? $this->activeAssignments()->where('user_id', $ownerUserId)->whereHas('position', fn ($query) => $query->where('unit_id', $unitId))->first()
                : null;
            $position = $ownerAssignment?->position;
            $validatorType = $step->validator_type ?: ($step->position_id ? 'position' : 'hierarchy');
            if ($validatorType !== 'position') {
                $depth = max(1, (int) $step->hierarchy_level);
                for ($level = 0; $position && $level < $depth; $level++) $position = $position->parent;
            } else {
                $position = Position::query()->find($step->position_id);
            }
            $candidate = $position ? $this->configuredAssignmentsAtPosition($step, $position)->first() : null;
            if (! $candidate) {
                $unitLabel = $isNewDestination
                    ? ($ownerAssignment?->position?->unit?->nama_unit ?? 'unit pengaju')
                    : ($rkbu?->unit?->nama_unit ?? 'unit RKBU');
                throw ValidationException::withMessages([
                    'workflow' => "Assignment Kabag/Kabid aktif untuk {$unitLabel} tidak ditemukan sesuai konfigurasi step workflow. Lengkapi struktur jabatan sebelum melanjutkan paket.",
                ]);
            }
            if ($candidate) {
                $entry = $assignments->get($candidate->id, ['assignment' => $candidate, 'units' => [], 'impacts' => []]);
                $unitName = $isNewDestination ? $ownerAssignment?->position?->unit?->nama_unit : $rkbu?->unit?->nama_unit;
                if ($unitId !== '') $entry['units'][$unitId] = ['id' => $unitId, 'nama' => $unitName];
                $entry['impacts'][$line->id] = [
                    'side' => $line->line_type,
                    'unit_id' => $unitId,
                    'unit' => $unitName,
                    'rkbu_id' => $rkbu?->id,
                    'detail_id' => $payload['source_detail_id'] ?? $payload['target_detail_id'] ?? null,
                    'amount' => (float) $line->amount,
                ];
                $assignments->put($candidate->id, $entry);
            }
        }
        return $assignments->values();
    }

    private function configuredAssignmentsAtPosition(WorkflowStep $step, Position $position)
    {
        $query = $this->activeAssignments()->where('position_id', $position->id);
        $type = $step->validator_type ?: ($step->position_id ? 'position' : 'hierarchy');
        if ($type === 'position') $query->where('position_id', $step->position_id);
        if ($type === 'role') $query->whereHas('user.roles', fn ($roles) => $roles->whereKey($step->role_id));
        if ($type === 'user') $query->whereHas('user.validatorRoles', fn ($roles) => $roles->whereKey($step->validator_role_id));
        return $query->get();
    }

    private function resolveCommonDirector($heads, WorkflowStep $step): ?PositionAssignment
    {
        $commonPositionIds = null;
        foreach ($heads as $head) {
            $position = $head['assignment']->position;
            $chain = collect();
            $depth = max(1, (int) $step->hierarchy_level);
            for ($level = 0; $position && $level < $depth; $level++) $position = $position->parent;
            if ($position) $chain->push($position->id);
            $commonPositionIds = $commonPositionIds === null ? $chain : $commonPositionIds->intersect($chain);
        }
        if (! $commonPositionIds || $commonPositionIds->isEmpty()) return null;
        foreach ($commonPositionIds as $positionId) {
            $position = Position::query()->find($positionId);
            if (! $position) continue;
            $candidate = $this->configuredAssignmentsAtPosition($step, $position)->first();
            if ($candidate) return $candidate;
        }
        return null;
    }

    private function activeAssignments()
    {
        return PositionAssignment::query()->with(['user', 'position.parent'])
            ->where('is_active', true)->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($query) => $query->whereNull('tanggal_selesai')->orWhereDate('tanggal_selesai', '>=', today()))
            ->whereHas('user', fn ($query) => $query->where('status_user', 'aktif'));
    }

    public function assertSourceMatchesRequest(RkbuChangeRequest $changeRequest, RkbuChangeRequestLine $line): Rkbu
    {
        $source = Rkbu::query()
            ->with(['sumberDana', 'subKategoriRkbu', 'subKegiatan'])
            ->lockForUpdate()
            ->find($line->rkbu_id);
        $payload = $line->detail_payload ?? [];
        $detailQuery = $this->detailModel($line->module)::query()->where('rkbu_id', $line->rkbu_id);
        if (! empty($payload['source_detail_id'])) {
            $detailQuery->whereKey($payload['source_detail_id']);
        }
        $detail = $detailQuery->lockForUpdate()->first();
        if ($detail) {
            app(UsulanBelanjaBalanceService::class)->applyToDetail($detail);
        }
        $hasQuantityReduction = array_key_exists('quantity_reduction', $payload);

        if (! $source
            || ! $detail
            || (string) $source->tahun_anggaran_id !== (string) $changeRequest->tahun_anggaran_id
            || (string) app(PaguAnggaranService::class)->resolveAccountId($source) !== (string) $changeRequest->rekening_belanja_asal_id
            || mb_strtolower((string) $source->sumberDana?->nama_sumber_dana) !== mb_strtolower((string) $changeRequest->jenis_sumber_dana_sebelum)
            || abs((float) $detail->sisa_anggaran_rkbu - (float) ($payload['available_before'] ?? 0)) > 0.005
            || (array_key_exists('available_volume_before', $payload)
                && abs((float) $detail->sisa_vol_rkbu - (float) $payload['available_volume_before']) > 0.005)
            || (float) $line->amount > (float) $detail->sisa_anggaran_rkbu
            || abs((float) $detail->total_anggaran - (float) $line->amount_before) > 0.005
            || (! empty($payload['formula_snapshot'])
                && ! $this->matchesFormulaSnapshot($line->module, $detail, $payload['formula_snapshot']))
            || ($hasQuantityReduction
                && abs($this->calculateReductionAmount($line->module, $detail, (float) $payload['quantity_reduction']) - (float) $line->amount) > 0.005)) {
            throw ValidationException::withMessages([
                'source_lines' => 'Salah satu RKBU sumber berubah setelah paket diajukan. Muat ulang data dan ajukan paket baru.',
            ]);
        }

        return $source;
    }

    public function assertDestinationUnchanged(RkbuChangeRequest $changeRequest, RkbuChangeRequestLine $line): void
    {
        $paguService = app(PaguAnggaranService::class);
        $source = Rkbu::query()->find($changeRequest->rkbu_id);
        if (! $source) {
            throw ValidationException::withMessages(['source_lines' => 'RKBU sumber paket tidak lagi tersedia.']);
        }

        if ($line->destination_type === 'existing') {
            $payload = $line->detail_payload ?? [];
            $target = Rkbu::query()
                ->with('sumberDana')
                ->lockForUpdate()
                ->find($line->rkbu_id);
            $detail = $target
                ? $this->detailModel($line->module)::query()
                    ->whereKey($payload['target_detail_id'] ?? '')
                    ->where('rkbu_id', $target->id)
                    ->lockForUpdate()
                    ->first()
                : null;
            if (! $target
                || ! $detail
                || (string) $target->tahun_anggaran_id !== (string) $changeRequest->tahun_anggaran_id
                || (string) $target->unit_id !== (string) ($payload['target_unit_id'] ?? $source->unit_id)
                || (string) $paguService->resolveAccountId($target) !== (string) $changeRequest->rekening_belanja_asal_id
                || mb_strtolower((string) $target->sumberDana?->nama_sumber_dana) !== mb_strtolower((string) $changeRequest->jenis_sumber_dana)
                || abs((float) $detail->total_anggaran - (float) $line->amount_before) > 0.005
                || ! $this->matchesFormulaSnapshot($line->module, $detail, (array) ($payload['formula_snapshot'] ?? []))
                || abs($this->calculateAdditionalAmount($line->module, $detail, (float) ($payload['additional_quantity'] ?? 0)) - (float) $line->amount) > 0.005) {
                throw ValidationException::withMessages([
                    'destination_lines' => 'Salah satu detail tujuan berubah setelah paket diajukan. Muat ulang data dan ajukan paket baru.',
                ]);
            }

            return;
        }

        $targetAccountId = $paguService->accountIdForSubcategory(
            $changeRequest->tahun_anggaran_id,
            (string) $line->sub_kategori_rkbu_id,
            (string) $changeRequest->jenis_sumber_dana,
            $source->sub_kegiatan_id,
        );
        if (! $line->subKategori()->where('status', 'aktif')->exists()
            || (string) $targetAccountId !== (string) $changeRequest->rekening_belanja_asal_id) {
            throw ValidationException::withMessages([
                'destination_lines' => 'Subkategori atau rekening belanja tujuan paket sudah berubah atau tidak lagi aktif.',
            ]);
        }
    }

    public function apply(RkbuChangeRequest $changeRequest, string $userId): void
    {
        $sources = $changeRequest->lines()->where('line_type', 'source')->get();
        $destinations = $changeRequest->lines()->where('line_type', 'destination')->get();
        $sourceContext = null;
        $subcategoryAdjustments = [];

        foreach ($sources as $line) {
            $source = $this->assertSourceMatchesRequest($changeRequest, $line);
            $subcategoryId = (string) $source->sub_kategori_rkbu_id;
            $subcategoryAdjustments[$subcategoryId] = ($subcategoryAdjustments[$subcategoryId] ?? 0)
                - (float) $line->amount;
            $payload = $line->detail_payload ?? [];
            $detailQuery = $this->detailModel($line->module)::query()->where('rkbu_id', $source->id);
            if (! empty($payload['source_detail_id'])) {
                $detailQuery->whereKey($payload['source_detail_id']);
            }
            $detail = $detailQuery->lockForUpdate()->firstOrFail();
            app(UsulanBelanjaBalanceService::class)->applyToDetail($detail);
            $reduction = (float) $line->amount;
            if (array_key_exists('quantity_reduction', $payload)) {
                $this->applyQuantityReduction($line->module, $detail, (float) $payload['quantity_reduction']);
            } else {
                $currentTotal = (float) $detail->total_anggaran;
                $availableAmount = (float) $detail->sisa_anggaran_rkbu;
                if ($reduction <= 0 || $reduction > $availableAmount || $reduction > $currentTotal) {
                    throw ValidationException::withMessages([
                        'source_lines' => 'Nilai pengurangan melebihi sisa anggaran sumber yang belum terpakai atau dipesan.',
                    ]);
                }

                $detail->pergeseran_pengurangan = (float) ($detail->pergeseran_pengurangan ?? 0) + $reduction;
                $detail->total_anggaran = round($currentTotal - $reduction, 2);
                $detail->sisa_anggaran_rkbu = $detail->total_anggaran;
                $detail->save();
            }
            $source->update(['status' => 'approved']);
            $sourceContext ??= $source;
        }

        if (! $sourceContext) {
            throw ValidationException::withMessages(['source_lines' => 'Paket tidak memiliki baris sumber.']);
        }

        foreach ($destinations as $line) {
            $this->assertDestinationUnchanged($changeRequest, $line);
            $subcategoryId = (string) ($line->sub_kategori_rkbu_id ?: $line->rkbu?->sub_kategori_rkbu_id);
            $subcategoryAdjustments[$subcategoryId] = ($subcategoryAdjustments[$subcategoryId] ?? 0)
                + (float) $line->amount;
            if ($line->destination_type === 'existing') {
                $target = Rkbu::query()
                    ->with(['sumberDana', 'subKategoriRkbu.sub_kategori_rekening', 'subKegiatan', 'jenisBelanja'])
                    ->whereKey($line->rkbu_id)
                    ->where('tahun_anggaran_id', $changeRequest->tahun_anggaran_id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $payload = $line->detail_payload ?? [];
                $targetDetail = $this->detailModel($line->module)::query()
                    ->whereKey($payload['target_detail_id'] ?? '')
                    ->where('rkbu_id', $target->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $targetAccountId = app(PaguAnggaranService::class)->resolveAccountId($target);
                if (abs((float) $targetDetail->total_anggaran - (float) $line->amount_before) > 0.005
                    || (string) $targetAccountId !== (string) $changeRequest->rekening_belanja_asal_id
                    || (isset($line->detail_payload['target_unit_id']) && (string) $target->unit_id !== (string) $line->detail_payload['target_unit_id'])
                    || mb_strtolower((string) $target->sumberDana?->nama_sumber_dana) !== mb_strtolower((string) $changeRequest->jenis_sumber_dana)) {
                    throw ValidationException::withMessages([
                        'destination_lines' => 'RKBU tujuan berubah setelah paket diajukan. Muat ulang data dan ajukan paket baru.',
                    ]);
                }
                app(UsulanBelanjaBalanceService::class)->applyToDetail($targetDetail);
                $this->applyAdditionalQuantity($line->module, $targetDetail, (float) ($payload['additional_quantity'] ?? 0));
                $targetDetail->update(['status_komponen' => 'approved']);
                $target->update(['status' => 'approved']);
            } else {
                $subcategory = SubKategoriRkbu::query()
                    ->with('kategori.jenis_kategori_rkbu')
                    ->where('status', 'aktif')
                    ->findOrFail($line->sub_kategori_rkbu_id);
                $fundingSource = SumberDana::query()
                    ->where('nama_sumber_dana', $changeRequest->jenis_sumber_dana)
                    ->firstOrFail();
                $targetAccountId = app(PaguAnggaranService::class)->accountIdForSubcategory(
                    $changeRequest->tahun_anggaran_id,
                    $subcategory->id_sub_kategori_rkbu,
                    $changeRequest->jenis_sumber_dana,
                    $sourceContext->sub_kegiatan_id,
                );
                if ((string) $targetAccountId !== (string) $changeRequest->rekening_belanja_asal_id) {
                    throw ValidationException::withMessages([
                        'destination_lines' => 'Rekening belanja subkategori tujuan berubah setelah paket diajukan.',
                    ]);
                }
                $category = $subcategory->kategori;
                $categoryType = $category?->jenis_kategori_rkbu;
                if (! $category || ! $categoryType) {
                    throw ValidationException::withMessages(['destination_lines' => 'Kategori subkategori tujuan belum lengkap.']);
                }

                $requesterAssignment = $this->activeAssignments()->where('user_id', $changeRequest->requested_by)->first();
                $destinationUnitId = (string) (($line->detail_payload['target_unit_id'] ?? null) ?: $requesterAssignment?->position?->unit_id ?: $sourceContext->unit_id);
                if (! $destinationUnitId) {
                    throw ValidationException::withMessages(['destination_lines' => 'Unit tujuan baru tidak tersedia pada snapshot paket.']);
                }
                $target = Rkbu::query()->create([
                    'id' => (string) Str::uuid(),
                    'nomor_rkbu' => $this->generateNomorRkbu(),
                    'tahun_anggaran_id' => $changeRequest->tahun_anggaran_id,
                    'unit_id' => $destinationUnitId,
                    'sub_kegiatan_id' => $sourceContext->sub_kegiatan_id,
                    'sumber_dana_id' => $fundingSource->id_sumber_dana,
                    'jenis_belanja_id' => $categoryType->id_jenis_belanja,
                    'jenis_kategori_rkbu_id' => $category->id_jenis_kategori_rkbu,
                    'sub_kategori_rkbu_id' => $subcategory->id_sub_kategori_rkbu,
                    'created_by' => $changeRequest->requested_by,
                    'status' => 'approved',
                ]);
            }

            if ($line->destination_type !== 'existing') {
                $this->createDestinationDetail($line, $target);
            }
            $line->update(['created_rkbu_id' => $target->id]);
        }

        $this->updateSubcategoryAllocations($changeRequest, $subcategoryAdjustments, $userId);
    }

    private function updateSubcategoryAllocations(RkbuChangeRequest $changeRequest, array $adjustments, string $userId): void
    {
        $phase = TahunAnggaran::query()->with('fase')->find($changeRequest->tahun_anggaran_id)?->fase?->nama_fase;
        foreach ($adjustments as $subcategoryId => $adjustment) {
            if ($subcategoryId === '' || abs($adjustment) < 0.005) {
                continue;
            }

            $pagu = PaguSubkategoriRkbu::query()
                ->where('tahun_anggaran_id', $changeRequest->tahun_anggaran_id)
                ->where('sub_kategori_rkbu_id', $subcategoryId)
                ->where('jenis_sumber_dana', $changeRequest->jenis_sumber_dana)
                ->lockForUpdate()
                ->first();
            if (! $pagu && $adjustment < 0) {
                continue;
            }

            $before = (float) ($pagu?->jumlah_pagu ?? 0);
            $after = max(0, round($before + $adjustment, 2));
            if ($pagu) {
                $pagu->update(['jumlah_pagu' => $after]);
            } else {
                $pagu = PaguSubkategoriRkbu::query()->create([
                    'tahun_anggaran_id' => $changeRequest->tahun_anggaran_id,
                    'sub_kategori_rkbu_id' => $subcategoryId,
                    'jenis_sumber_dana' => $changeRequest->jenis_sumber_dana,
                    'jumlah_pagu' => $after,
                ]);
            }

            PaguSubkategoriRkbuHistory::query()->create([
                'pagu_subkategori_rkbu_id' => $pagu->id,
                'tahun_anggaran_id' => $changeRequest->tahun_anggaran_id,
                'sub_kategori_rkbu_id' => $subcategoryId,
                'jenis_sumber_dana' => $changeRequest->jenis_sumber_dana,
                'aksi' => 'pergeseran',
                'pagu_sebelum' => $before,
                'pagu_sesudah' => $after,
                'fase' => $phase,
                'alasan' => $changeRequest->alasan,
                'diubah_oleh' => $userId,
            ]);
        }
    }

    private function createDestinationDetail(RkbuChangeRequestLine $line, Rkbu $rkbu): void
    {
        $amount = round((float) $line->amount, 2);
        $payload = $line->detail_payload ?? [];
        $name = trim((string) ($payload['nama_barang'] ?? $payload['nama_pegawai'] ?? ''));
        if ($amount <= 0 || $name === '') {
            throw ValidationException::withMessages([
                'destination_lines' => 'Setiap tujuan harus memiliki nama item dan nilai tambah yang lebih besar dari nol.',
            ]);
        }

        $values = [
            'id' => (string) Str::uuid(),
            'rkbu_id' => $rkbu->id,
            'nama_barang' => $name,
            'nama_pegawai' => $name,
            'spesifikasi' => $payload['spesifikasi'] ?? null,
            'volume_1' => 1,
            'volume_2' => 1,
            'rencana_pengadaan_tahun_x1' => 1,
            'jumlah_volume' => 1,
            'harga_satuan' => $amount,
            'ppn' => 0,
            'total_anggaran' => $amount,
            'total_gaji_pokok' => $amount,
            'total_remunerasi' => 0,
            'gaji_pokok' => $amount,
            'koefisien_gaji' => 1,
            'koefisien_remunerasi' => 0,
            'bulan' => 1,
            'pergeseran_pengurangan' => 0,
            'sisa_vol_rkbu' => 1,
            'sisa_anggaran_rkbu' => $amount,
            'status_komponen' => 'approved',
        ];
        $model = $this->detailModel($line->module);
        $fillable = (new $model())->getFillable();
        $model::query()->create(array_intersect_key($values, array_flip($fillable)));
    }

    private function generateNomorRkbu(): string
    {
        $year = now()->year;
        $sequence = Rkbu::query()->where('nomor_rkbu', 'like', "RKBU-{$year}-%")->count() + 1;
        do {
            $number = sprintf('RKBU-%s-%04d', $year, $sequence++);
        } while (Rkbu::query()->where('nomor_rkbu', $number)->exists());

        return $number;
    }
}
