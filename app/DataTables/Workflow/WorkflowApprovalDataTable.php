<?php

namespace App\DataTables\Workflow;

use App\Models\MasterBackend\SettingUser\PositionAssignment;
use App\Models\MasterBackend\SettingUser\Unit;
use App\Models\Rkbu\Rkbu;
use App\Models\Rkbu\RkbuDetailPersediaan;
use App\Models\WorkFlow\Approval;
use App\Support\Rkbu\PersediaanListPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class WorkflowApprovalDataTable
{
    public function render(Request $request, bool $isSuperAdmin, ?Collection $assignments)
    {
        if ((! $assignments || $assignments->isEmpty()) && ! $isSuperAdmin) {
            return response()->json([
                'draw' => (int) $request->input('draw', 0),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'totalValueFiltered' => 0,
                'data' => [],
                'filterOptions' => [
                    'units' => [],
                    'sources' => [],
                    'hasMissingSource' => false,
                    'subactivities' => [],
                    'subcategories' => [],
                    'approvalStatuses' => [],
                    'taggingStatuses' => [],
                ],
                'notice' => 'Akun Anda tidak memiliki assignment jabatan yang aktif. Hubungi administrator untuk memperbarui penugasan pejabat.',
            ]);
        }

        $filters = $request->validate([
            'unit_id' => ['nullable', 'uuid', Rule::exists('units', 'id')],
            'sumber_dana_id' => [
                'nullable',
                'string',
                'max:36',
                function ($attribute, $value, $fail) {
                    if ($value !== '__none' && ! DB::table('sumber_danas')->where('id_sumber_dana', $value)->exists()) {
                        $fail('Sumber dana filter tidak valid.');
                    }
                },
            ],
            'sub_kategori_rkbu_id' => [
                'nullable',
                'uuid',
                Rule::exists('sub_kategori_rkbus', 'id_sub_kategori_rkbu'),
            ],
            'sub_kegiatan_id' => ['nullable', 'uuid', Rule::exists('sub_kegiatans', 'id_sub_kegiatan')],
            'tagging_status' => ['nullable', Rule::in(['tagged', 'untagged'])],
            'approval_status' => [
                'nullable',
                Rule::in(['pending', 'approved', 'rejected', 'revision']),
            ],
        ]);

        $module = $request->query('module', 'all');
        abort_unless(in_array($module, ['all', 'barjas', 'pegawai', 'persediaan', 'modal', 'modal-kantor', 'modal-alkes'], true), 404);
        $approvalType = $request->query('approval_type', 'all');
        abort_unless(in_array($approvalType, ['all', 'paket_pergeseran'], true), 404);
        $data = ($isSuperAdmin
            ? $this->approvalsForCurrentYear()
            : $this->approvalsForCurrentPosition($assignments))->with([
            'workflowInstance.rkbu.creator',
            'workflowInstance.changeRequest.lines',
            'workflowInstance.rkbu.unit',
            'workflowInstance.rkbu.sumberDana',
            'workflowInstance.rkbu.subKegiatan',
            'workflowInstance.rkbu.detailBarjas',
            'workflowInstance.rkbu.detailPegawai',
            'workflowInstance.rkbu.detailPersediaan',
            'workflowInstance.rkbu.detailModal',
            'workflowInstance.rkbu.detailModalAlkes',
            'workflowInstance.rkbu.subKategoriRkbu.kategori.jenis_kategori_rkbu',
            'workflowInstance.rkbu.subKategoriRkbu',
            'workflowInstance.rkbu.tahunAnggaran',
            'workflowInstance.rkbu.rekeningBelanja',
            'workflowInstance.changeRequest.lines.rkbu.unit',
            'workflowInstance.changeRequest.lines.rkbu.subKategoriRkbu',
            'workflowInstance.changeRequest.lines.rkbu.detailBarjas',
            'workflowInstance.changeRequest.lines.rkbu.detailPegawai',
            'workflowInstance.changeRequest.lines.rkbu.detailPersediaan',
            'workflowInstance.changeRequest.lines.rkbu.detailModal',
            'workflowInstance.changeRequest.lines.rkbu.detailModalAlkes',
            'workflowInstance.changeRequest.lines.createdRkbu.unit',
            'workflowInstance.changeRequest.lines.createdRkbu.subKategoriRkbu',
            'workflowInstance.changeRequest.lines.subKategori',
            'workflowInstance.changeRequest.requester',
            'workflowInstance.approvals.position',
            'workflowInstance.approvals.validatorUser',
            'workflowInstance.approvals.workflowStep.validatorRole',
            'workflowInstance.approvals.workflowStep.position',
            'workflowStep',
            'validatorUser',
        ]);

        if ($approvalType === 'paket_pergeseran') {
            $data->whereHas('workflowInstance.changeRequest', fn(Builder $query) => $query->where('jenis_permintaan', 'paket_pergeseran'));
            $data->where('status', 'pending')->where('is_current', true);
        } else {
            $data->whereDoesntHave('workflowInstance.changeRequest', fn(Builder $query) => $query->where('jenis_permintaan', 'paket_pergeseran'));
        }

        if (! empty($filters['approval_status'])) {
            $data->where('status', $filters['approval_status']);
        }

        if ($module !== 'all' || ! empty($filters['unit_id']) || ! empty($filters['sumber_dana_id']) || ! empty($filters['sub_kategori_rkbu_id']) || ! empty($filters['sub_kegiatan_id']) || ! empty($filters['tagging_status'])) {
            $data->whereHas('workflowInstance.rkbu', function ($rkbuQuery) use ($module, $filters) {
                if (! empty($filters['unit_id'])) {
                    $rkbuQuery->where('unit_id', $filters['unit_id']);
                }
                if (! empty($filters['sumber_dana_id'])) {
                    $filters['sumber_dana_id'] === '__none'
                        ? $rkbuQuery->whereNull('sumber_dana_id')
                        : $rkbuQuery->where('sumber_dana_id', $filters['sumber_dana_id']);
                }

                if (! empty($filters['sub_kategori_rkbu_id'])) {
                    $rkbuQuery->where('sub_kategori_rkbu_id', $filters['sub_kategori_rkbu_id']);
                }
                if (! empty($filters['sub_kegiatan_id'])) {
                    $rkbuQuery->where('sub_kegiatan_id', $filters['sub_kegiatan_id']);
                }
                if (($filters['tagging_status'] ?? null) === 'untagged') {
                    $rkbuQuery->whereNull('sub_kegiatan_id');
                } elseif (($filters['tagging_status'] ?? null) === 'tagged') {
                    $rkbuQuery->whereNotNull('sub_kegiatan_id');
                }

                if ($module !== 'all') {
                    $this->filterByModule($rkbuQuery, $module);
                }
            });
        }

        $recordsTotal = (clone $data)->count();
        $keyword = trim((string) $request->input('search.value', ''));
        $keyword = mb_substr($keyword, 0, 100);
        if ($keyword !== '') {
            $like = '%' . addcslashes($keyword, '%_\\') . '%';
            $data->whereHas('workflowInstance.rkbu', function ($rkbuQuery) use ($like) {
                $rkbuQuery->where(function ($searchQuery) use ($like) {
                    $searchQuery->where('nomor_rkbu', 'like', $like)
                        ->orWhereHas('detailBarjas', fn($q) => $q->where('nama_barang', 'like', $like)->orWhere('spesifikasi', 'like', $like))
                        ->orWhereHas('detailPersediaan', fn($q) => $q->where('nama_barang', 'like', $like)->orWhere('spesifikasi', 'like', $like))
                        ->orWhereHas('detailModal', fn($q) => $q->where('nama_barang', 'like', $like)->orWhere('spesifikasi', 'like', $like))
                        ->orWhereHas('detailModalAlkes', fn($q) => $q->where('nama_barang', 'like', $like)->orWhere('spesifikasi', 'like', $like))
                        ->orWhereHas('detailPegawai', fn($q) => $q->where('nama_pegawai', 'like', $like)->orWhere('jabatan', 'like', $like))
                        ->orWhereHas('creator', fn($q) => $q->where('nama', 'like', $like))
                        ->orWhereHas('unit', fn($q) => $q->where('nama_unit', 'like', $like));
                });
            });
        }

        $recordsFiltered = (clone $data)->count();
        $totalValueFiltered = $this->filteredTotalAmount($data, $module, $approvalType);
        $start = max(0, min((int) $request->input('start', 0), 500000));
        $length = (int) $request->input('length', 10);
        $length = in_array($length, [10, 25, 50], true) ? $length : 10;
        $rows = $data
            ->orderByDesc('approvals.received_at')
            ->orderByDesc('approvals.created_at')
            ->orderByDesc('approvals.id')
            ->skip($start)
            ->take($length)
            ->get();

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'totalValueFiltered' => $totalValueFiltered,
            'data' => $rows->values()->map(fn($row, $index) => $this->formatApprovalRow($row, $start + $index + 1, $module, $isSuperAdmin, $assignments))->all(),
            'filterOptions' => $this->availableFilterOptions($module, $isSuperAdmin, $assignments, $approvalType),
        ]);
    }

    private function filteredTotalAmount(Builder $approvals, string $module, string $approvalType): float
    {
        $workflowInstanceIds = (clone $approvals)
            ->select('approvals.workflow_instance_id')
            ->distinct();

        if ($approvalType === 'paket_pergeseran') {
            $requestIds = DB::table('workflow_instances as total_workflow_instances')
                ->whereIn('total_workflow_instances.id', $workflowInstanceIds)
                ->whereNotNull('total_workflow_instances.rkbu_change_request_id')
                ->select('total_workflow_instances.rkbu_change_request_id')
                ->distinct();

            return (float) DB::table('rkbu_change_request_lines')
                ->whereIn('rkbu_change_request_id', $requestIds)
                ->sum('amount');
        }

        $rkbuIds = DB::table('workflow_instances as total_workflow_instances')
            ->whereIn('total_workflow_instances.id', $workflowInstanceIds)
            ->whereNotNull('total_workflow_instances.dokumen_id')
            ->select('total_workflow_instances.dokumen_id')
            ->distinct();
        $detailTables = match ($module) {
            'barjas' => ['rkbu_detail_barjass'],
            'pegawai' => ['rkbu_detail_pegawais'],
            'persediaan' => ['rkbu_detail_persediaans'],
            'modal-kantor' => ['rkbu_detail_modals'],
            'modal-alkes' => ['rkbu_detail_modal_alkes', 'rkbu_detail_modals'],
            'modal' => ['rkbu_detail_modals', 'rkbu_detail_modal_alkes'],
            default => [
                'rkbu_detail_barjass',
                'rkbu_detail_pegawais',
                'rkbu_detail_persediaans',
                'rkbu_detail_modals',
                'rkbu_detail_modal_alkes',
            ],
        };

        $total = 0.0;
        foreach ($detailTables as $table) {
            $ids = clone $rkbuIds;
            $total += (float) DB::table($table)->whereIn('rkbu_id', $ids)->sum('total_anggaran');
        }

        return $total;
    }

    private function availableFilterOptions(string $module, bool $isSuperAdmin, ?Collection $assignments, string $approvalType): array
    {
        $approvals = $isSuperAdmin
            ? $this->approvalsForCurrentYear()
            : $this->approvalsForCurrentPosition($assignments);
        if ($approvalType === 'paket_pergeseran') {
            $approvals->whereHas('workflowInstance.changeRequest', fn(Builder $query) => $query
                ->where('jenis_permintaan', 'paket_pergeseran'));
        } else {
            $approvals->whereDoesntHave('workflowInstance.changeRequest', fn(Builder $query) => $query
                ->where('jenis_permintaan', 'paket_pergeseran'));
        }

        $rkbuIds = (clone $approvals)
            ->join('workflow_instances as filter_workflow_instances', 'filter_workflow_instances.id', '=', 'approvals.workflow_instance_id')
            ->whereNotNull('filter_workflow_instances.dokumen_id')
            ->select('filter_workflow_instances.dokumen_id')
            ->distinct();

        $rkbuQuery = Rkbu::query()->whereIn('id', $rkbuIds);
        if ($module !== 'all') {
            $this->filterByModule($rkbuQuery, $module);
        }
        $records = $rkbuQuery->with(['unit:id,nama_unit', 'sumberDana', 'subKegiatan', 'subKategoriRkbu'])
            ->get(['id', 'unit_id', 'sumber_dana_id', 'sub_kegiatan_id', 'sub_kategori_rkbu_id']);

        $approvalStatuses = (clone $approvals)
            ->whereHas('workflowInstance.rkbu', function (Builder $query) use ($module) {
                if ($module !== 'all') {
                    $this->filterByModule($query, $module);
                }
            })
            ->select('status')
            ->distinct()
            ->pluck('status')
            ->filter(fn($status) => in_array($status, ['pending', 'approved', 'revision', 'rejected'], true))
            ->values();

        $taggingStatuses = [];
        if ($records->contains(fn($rkbu) => empty($rkbu->sub_kegiatan_id))) {
            $taggingStatuses[] = ['id' => 'untagged', 'text' => 'Belum ditagging'];
        }
        if ($records->contains(fn($rkbu) => ! empty($rkbu->sub_kegiatan_id))) {
            $taggingStatuses[] = ['id' => 'tagged', 'text' => 'Sudah ditagging'];
        }

        return [
            'units' => $records->pluck('unit')->filter()->unique('id')->sortBy('nama_unit')->map(fn($item) => ['id' => $item->id, 'text' => $item->nama_unit])->values(),
            'sources' => $records->pluck('sumberDana')->filter()->unique('id_sumber_dana')->sortBy('nama_sumber_dana')->map(fn($item) => ['id' => $item->id_sumber_dana, 'text' => $item->nama_sumber_dana])->values(),
            'hasMissingSource' => $records->contains(fn($rkbu) => empty($rkbu->sumber_dana_id)),
            'subactivities' => $records->pluck('subKegiatan')->filter()->unique('id_sub_kegiatan')->sortBy('kode_sub_kegiatan')->map(fn($item) => ['id' => $item->id_sub_kegiatan, 'text' => trim($item->kode_sub_kegiatan . ' · ' . $item->nama_sub_kegiatan)])->values(),
            'subcategories' => $records->pluck('subKategoriRkbu')->filter()->unique('id_sub_kategori_rkbu')->sortBy('kode_sub_kategori_rkbu')->map(fn($item) => ['id' => $item->id_sub_kategori_rkbu, 'text' => trim($item->kode_sub_kategori_rkbu . ' · ' . $item->nama_sub_kategori_rkbu)])->values(),
            'approvalStatuses' => $approvalStatuses->map(fn($status) => ['id' => $status, 'text' => ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'revision' => 'Perlu revisi', 'rejected' => 'Ditolak'][$status]])->values(),
            'taggingStatuses' => $taggingStatuses,
        ];
    }

    private function formatApprovalRow($row, int $index, string $module, bool $isSuperAdmin, ?Collection $assignments): array
    {
        $rkbu = $row->workflowInstance?->rkbu;
        $changeRequest = $row->workflowInstance?->changeRequest;
        $details = $this->detailsForRkbu($rkbu);
        $detail = $details->first();
        $subcategory = $rkbu?->subKategoriRkbu;
        $subcategoryLabel = $subcategory
            ? trim($subcategory->kode_sub_kategori_rkbu . ' - ' . $subcategory->nama_sub_kategori_rkbu)
            : '-';
        $validationStatuses = ($row->workflowInstance?->approvals ?? collect())
            ->sortBy('sequence')
            ->map(function ($approval) {
                $status = strtolower((string) $approval->status);
                $statusDisplay = [
                    'pending' => ['Pending', 'primary'],
                    'approved' => ['Disetujui', 'success'],
                    'rejected' => ['Ditolak', 'danger'],
                    'revision' => ['Revisi', 'warning'],
                ][$status] ?? [ucfirst($status), 'secondary'];
                $validator = $approval->validatorUser?->nama
                    ?? $approval->position?->nama_jabatan
                    ?? $approval->workflowStep?->position?->nama_jabatan
                    ?? $approval->workflowStep?->validatorRole?->nama_validator
                    ?? 'Validator';

                return '<span class="badge approval-meta-badge badge-light-' . $statusDisplay[1] . ' me-2 mb-1">' . e($validator . ': ' . $statusDisplay[0]) . '</span>';
            })->implode('');

        $pegawaiInfo = '';
        if ($detail?->getTable() === 'rkbu_detail_pegawais') {
            $months = (float) ($detail->bulan ?? $detail->jumlah_volume ?? 0);
            $pegawaiInfo = '<div class="text-gray-700 mt-3"><div class="fw-bold mb-1">Profil Pegawai</div>'
                . '<div>NIP: ' . e($detail->nip ?? '-') . '</div>'
                . '<div>Jabatan: ' . e($detail->jabatan ?? '-') . '</div>'
                . '<div>Pendidikan: ' . e($detail->pendidikan ?? '-') . '</div>'
                . '<div>Nomor Kontrak: ' . e($detail->nomor_kontrak ?? '-') . '</div></div>'
                . '<div class="text-gray-700 mt-3"><div class="fw-bold mb-1">Detail Anggaran</div>'
                . '<div>Total Gaji Pokok: Rp ' . number_format((float) ($detail->total_gaji_pokok ?? 0), 0, ',', '.') . '</div>'
                . '<div>Total Remunerasi: Rp ' . number_format((float) ($detail->total_remunerasi ?? 0), 0, ',', '.') . '</div></div>';
        }
        $activityInfo = $rkbu?->subKegiatan
            ? '<div class="text-gray-700 mt-3">Detail Kegiatan: ' . e(trim(($rkbu->subKegiatan->kode_sub_kegiatan ?? '') . ' - ' . ($rkbu->subKegiatan->nama_sub_kegiatan ?? ''), ' -')) . '</div>'
            : '';
        $componentHtml = '<div class="d-flex flex-column">'
            . '<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">'
            . '<span class="badge approval-meta-badge badge-light-primary">Nomor RKBU: ' . e($rkbu?->nomor_rkbu ?? '-') . '</span>'
            . '<span class="badge approval-meta-badge badge-light-info">' . e($this->moduleLabel($rkbu, $details)) . '</span>'
            . ($detail instanceof RkbuDetailPersediaan && $detail->rating ? '<span class="badge approval-meta-badge badge-light-success">Prioritas ' . e($detail->rating) . '</span>' : '')
            . '<span class="badge approval-meta-badge badge-light-warning">Sumber Dana: ' . e($rkbu?->sumberDana?->nama_sumber_dana ?? '-') . '</span>'
            . (! $rkbu?->sub_kegiatan_id ? '<span class="badge approval-meta-badge badge-light-danger badge-untagged">Belum tagging sub kegiatan</span>' : '')
            . '</div><div class="mb-3"><span class="text-gray-700 fw-bold fs-7 me-2">Status Validasi:</span>'
            . ($validationStatuses !== '' ? $validationStatuses : '<span class="text-muted fs-7">Belum ada data approval.</span>')
            . '</div><div class="mb-0">Subkategori: ' . e($subcategoryLabel) . '</div>'
            . '<div class="card mb-2"><div class="card-body"><div class="fw-bold fs-5 text-gray-900">' . e($detail?->nama_barang ?? $detail?->nama_pegawai ?? '-') . '</div>'
            . '<div class="text-gray-700 mt-2">Spesifikasi / Jabatan: ' . e($detail?->spesifikasi ?? $detail?->jabatan ?? '-') . '</div>'
            . $pegawaiInfo . $activityInfo
            . '<div class="text-gray-400 fw-bold fs-7 mt-2">Tanggal Dibuat: ' . e($detail?->created_at ?? $rkbu?->created_at ?? '-') . '</div></div>'
            . '<div class="mb-3 ps-10"><div class="d-flex flex-column"><span class="text-gray-800 fw-bolder">' . e($rkbu?->creator?->nama ?? '-') . '</span>'
            . '<span class="text-gray-400 fw-bold fs-7">(Unit: ' . e($rkbu?->unit?->nama_unit ?? '-') . ')</span>'
            . '<span class="text-gray-800 fs-7">ID : ' . e($row->id) . '</span></div></div>'
            . '<div class="d-flex flex-stack position-relative mt-8 mb-8"><div class="fw-bold ms-6 w-100 text-gray-600">'
            . '<div>Sisa Volume : <span>' . e($detail?->sisa_vol_rkbu ?? '-') . ' ' . e($detail?->satuan_1 ?? '') . ' x ' . e($detail?->volume_2 ?? '') . ' ' . e($detail?->satuan_2 ?? '') . '</span></div>'
            . '<div>Sisa Anggaran : <span class="text-primary">Rp. ' . number_format((float) ($detail?->sisa_anggaran_rkbu ?? 0), 0, ',', '.') . '</span></div>'
            . '</div></div></div></div>';
        if ($changeRequest?->jenis_permintaan === 'paket_pergeseran') {
            $componentHtml .= $this->transferPackageDetailsHtml($changeRequest);
            $context = $row->context_snapshot ?? [];
            if (! empty($context['impacts'])) {
                $componentHtml .= '<div class="alert alert-light-primary mt-2"><strong>Fokus validasi unit Anda</strong><ul class="mb-0 mt-2">';
                foreach ($context['impacts'] as $impact) {
                    $side = ($impact['side'] ?? '') === 'source' ? 'Pengurangan sumber' : 'Penambahan tujuan';
                    $componentHtml .= '<li>' . e($side . ' · ' . ($impact['unit'] ?? 'Unit'))
                        . ' · Rp ' . number_format((float) ($impact['amount'] ?? 0), 0, ',', '.') . '</li>';
                }
                $componentHtml .= '</ul></div>';
            } elseif (! empty($context['unit_head_assignments'])) {
                $componentHtml .= '<div class="alert alert-light-primary mt-2"><strong>Semua Kabag/Kabid telah menyetujui.</strong> Paket menunggu persetujuan final Direktur.</div>';
            }
        }

        if ($detail && $detail->getTable() === 'rkbu_detail_pegawais') {
            $volumeHtml = '<div class="text-end text-dark fs-6">' . e($detail->jumlah_volume ?? '-') . ' bulan</div>';
        } elseif ($detail instanceof RkbuDetailPersediaan) {
            $volumeHtml = '<div class="text-end text-dark fs-6">' . e($detail->jumlah_volume ?? '-') . ' ' . e($detail->satuan_1 ?? '') . ' / ' . e($detail->sisa_vol_rkbu ?? '-') . '</div>';
        } else {
            $volumeHtml = '<div class="text-end text-dark fs-6">' . e($detail?->volume_1 ?? $detail?->jumlah_volume ?? '-') . ' ' . e($detail?->satuan_1 ?? '') . ($detail?->volume_2 ? ' x ' . e($detail->volume_2) . ' ' . e($detail->satuan_2 ?? '') : '') . '</div>';
        }
        $price = $detail?->harga_satuan;
        if ($price === null && (float) ($detail?->jumlah_volume ?? 0) > 0) {
            $price = (float) ($detail?->total_anggaran ?? 0) / (float) $detail->jumlah_volume;
        }
        $priceHtml = '<div class="text-end text-dark fw-bold fs-6">Rp. ' . number_format((float) $price, 0, ',', '.') . '</div>';
        if ($detail instanceof RkbuDetailPersediaan) {
            $priceHtml .= '<div class="text-end text-muted fs-7">PPN: ' . e($detail->ppn ?? 0) . '%</div>';
        }
        $totalHtml = '<div class="text-end text-dark fw-bold fs-6">Rp. ' . number_format((float) $details->sum('total_anggaran'), 0, ',', '.') . '</div>';
        if ($changeRequest?->jenis_permintaan === 'paket_pergeseran') {
            $totalHtml = '<div class="text-end fs-7 transfer-total-summary">'
                . '<div class="d-flex justify-content-between gap-3 text-nowrap"><span class="text-muted">Pengurangan</span><strong class="text-dark" data-transfer-amount>Rp ' . number_format((float) $changeRequest->lines->where('line_type', 'source')->sum('amount'), 0, ',', '.') . '</strong></div>'
                . '<div class="d-flex justify-content-between gap-3 text-nowrap mt-2"><span class="text-muted">Penambahan</span><strong class="text-dark" data-transfer-amount>Rp ' . number_format((float) $changeRequest->lines->where('line_type', 'destination')->sum('amount'), 0, ',', '.') . '</strong></div>'
                . '</div>';
        }
        $remainingVolume = $detail
            ? trim(implode(' ', array_filter([
                $detail->sisa_vol_rkbu ?? null,
                $detail->satuan_1 ?? null,
                $detail->volume_2 ? '× ' . $detail->volume_2 . ' ' . ($detail->satuan_2 ?? '') : null,
            ], fn($part) => $part !== null && $part !== '')))
            : '';
        $remainingAmount = 'Rp ' . number_format((float) ($detail?->sisa_anggaran_rkbu ?? 0), 0, ',', '.');
        $actions = '<div class="d-flex justify-content-end flex-shrink-0"><button type="button" class="btn btn-icon btn-bg-light btn-active-color-info btn-sm me-1 btn-detail" data-id="' . e($row->id) . '" data-url="' . e(route('workflowapproval.show', $row->id)) . '" title="Detail">Detail</button>';
        $hasActiveAssignment = $assignments?->contains(
            fn($assignment) => ($row->position_assignment_id && $assignment->id === $row->position_assignment_id)
                || ($row->position_id && $assignment->position_id === $row->position_id)
        ) ?? false;
        $canAct = $row->status === 'pending' && (! $isSuperAdmin || $hasActiveAssignment);
        if ($canAct) {
            $actions .= '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-success btn-sm me-1 btn-approve" data-id="' . e($row->id) . '" data-url="' . e(route('workflowapproval.approve', $row->id)) . '" title="Approve">?</button>'
                . '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-warning btn-sm me-1 btn-revision" data-id="' . e($row->id) . '" data-url="' . e(route('workflowapproval.revision', $row->id)) . '" title="Revision">?</button>'
                . '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-reject" data-id="' . e($row->id) . '" data-url="' . e(route('workflowapproval.reject', $row->id)) . '" title="Reject">?</button>';
        }
        $actions .= '</div>';
        $checkbox = '<div class="form-check form-check-sm form-check-custom form-check-solid"><input class="form-check-input approval-row-checkbox" type="checkbox" value="' . e($row->id) . '" ' . ($canAct ? '' : 'disabled') . '></div>';

        $analysisUrls = [];
        $rowModule = $this->moduleKey($rkbu, $details);
        if ($detail && in_array($rowModule, ['modal-kantor', 'modal-alkes'], true)) {
            $routePrefix = $rowModule === 'modal-alkes' ? 'rkbu.modal_alkes' : 'rkbu.modal_kantor';
            $analysisUrls = [
                'analysis_preview' => route($routePrefix . '.analysis-preview', $detail->getKey()),
                'analysis_download' => route($routePrefix . '.analysis-download', $detail->getKey()),
            ];
        }
        $editUrl = null;
        if (
            $detail
            && $changeRequest?->jenis_permintaan !== 'paket_pergeseran'
            && auth()->user()?->hasRole('Super Admin')
        ) {
            $editRoute = match ($rowModule) {
                'pegawai' => 'rkbu.pegawai.edit',
                'persediaan' => 'rkbu.persediaan.edit',
                'modal-kantor' => 'rkbu.modal_kantor.edit',
                'modal-alkes' => 'rkbu.modal_alkes.edit',
                default => 'rkbu.barjas.edit',
            };
            $editUrl = route($editRoute, [$detail->getKey(), 'workflow_approval' => 1]);
        }

        return [
            'DT_RowIndex' => $index,
            'id' => (string) $row->id,
            'rkbu_id' => (string) ($rkbu?->id ?? ''),
            'transfer_number' => $changeRequest?->jenis_permintaan === 'paket_pergeseran'
                ? 'PR-' . strtoupper(substr((string) $changeRequest->id, 0, 8))
                : null,
            'transfer_date' => $changeRequest?->jenis_permintaan === 'paket_pergeseran'
                ? $changeRequest->created_at?->format('d/m/Y H:i')
                : null,
            'status' => (string) $row->status,
            'checkbox' => $checkbox,
            'nama_komponen' => $componentHtml,
            'persediaan_info' => $module === 'persediaan' && $detail instanceof RkbuDetailPersediaan ? PersediaanListPresenter::renderInfo($detail, $rkbu) : '',
            'satuan' => $volumeHtml,
            'harga_barang' => $priceHtml,
            'total' => $totalHtml,
            'sisa_volume' => $remainingVolume,
            'sisa_anggaran' => $remainingAmount,
            'action' => $actions,
            'edit_url' => $editUrl,
            ...$analysisUrls,
        ];
    }

    private function transferPackageDetailsHtml($changeRequest): string
    {
        $sources = $changeRequest->lines->where('line_type', 'source');
        $destinations = $changeRequest->lines->where('line_type', 'destination');
        $totalReduction = (float) $sources->sum('amount');
        $totalAddition = (float) $destinations->sum('amount');
        $netReduction = max(0, $totalReduction - $totalAddition);
        $html = '<section class="transfer-package-details">'
            . '<div class="transfer-breakdown-heading"><div><h3>Rincian Pergeseran Anggaran</h3><p>' . e($changeRequest->alasan ?: 'Tidak ada alasan yang dicantumkan.') . '</p></div>'
            . '<span>Perbandingan sumber vs tujuan</span></div><div class="transfer-comparison">';

        foreach ([['Pengurangan dari Sumber', $sources, 'source'], ['Penambahan ke Tujuan', $destinations, 'destination']] as [$heading, $lines, $kind]) {
            $panelClass = $kind === 'source' ? 'transfer-panel-source' : 'transfer-panel-destination';
            $sideTotal = (float) $lines->sum('amount');
            $html .= '<section class="transfer-panel ' . $panelClass . '"><div class="transfer-panel-heading"><h4>' . e($heading) . '</h4><span>' . $lines->count() . ' item</span></div><div class="transfer-panel-items">';
            foreach ($lines as $index => $line) {
                $rkbu = $line->rkbu ?? $line->createdRkbu;
                $snapshot = (array) ($line->detail_payload['formula_snapshot'] ?? []);
                $detailId = $line->detail_payload[$kind === 'source' ? 'source_detail_id' : 'target_detail_id'] ?? null;
                $lineDetails = $this->detailsForRkbu($rkbu);
                $detail = $lineDetails->first(fn($item) => $detailId && (string) $item->getKey() === (string) $detailId) ?? $lineDetails->first();
                $itemName = $line->detail_payload['nama_barang']
                    ?? $line->detail_payload['nama_pegawai']
                    ?? $detail?->nama_barang
                    ?? $detail?->nama_pegawai
                    ?? 'Rincian item';
                $itemName .= ! empty($line->detail_payload['spesifikasi']) ? ' · ' . $line->detail_payload['spesifikasi'] : '';
                $targetUnitId = $line->detail_payload['target_unit_id'] ?? null;
                $unit = $rkbu?->unit?->nama_unit
                    ?? ($targetUnitId ? Unit::query()->find($targetUnitId)?->nama_unit : null)
                    ?? 'Unit tujuan tidak tersedia';
                $before = (float) ($line->amount_before ?? 0);
                $amount = (float) $line->amount;
                $after = $kind === 'source' ? max(0, $before - $amount) : $before + $amount;
                $quantity = $line->detail_payload[$kind === 'source' ? 'quantity_reduction' : 'additional_quantity'] ?? null;
                $quantityUnit = $line->module === 'pegawai' ? 'bulan' : ($line->module === 'persediaan' ? 'unit' : ($detail?->satuan_1 ?: 'volume'));
                $quantityField = match ($line->module) {
                    'pegawai' => 'bulan',
                    'persediaan' => 'rencana_pengadaan_tahun_x1',
                    default => 'volume_1',
                };
                $quantityBefore = (float) ($snapshot[$quantityField] ?? $detail?->{$quantityField} ?? 0);
                $quantityDelta = (float) ($quantity ?? 0);
                $quantityAfter = $kind === 'source' ? max(0, $quantityBefore - $quantityDelta) : $quantityBefore + $quantityDelta;
                $quantityText = $quantity !== null
                    ? 'Volume: ' . number_format($quantityBefore, 2, ',', '.') . ' → ' . number_format($quantityAfter, 2, ',', '.') . ' ' . $quantityUnit
                    . ' (' . ($kind === 'source' ? 'dikurangi ' : 'ditambah ') . number_format($quantityDelta, 2, ',', '.') . ')'
                    : ($line->destination_type === 'new' ? 'RKBU baru setelah approval Direktur' : 'Penambahan pada RKBU tujuan');
                $subcategory = $line->subKategori ?? $rkbu?->subKategoriRkbu;
                $html .= '<article class="transfer-line-card"><div class="transfer-line-title"><div><h5>' . e($itemName) . '</h5>'
                    . '<span>' . e($rkbu?->nomor_rkbu ?? ($line->destination_type === 'new' ? 'RKBU baru' : 'Nomor RKBU tidak tersedia')) . '</span></div>'
                    . '<b>' . ($kind === 'source' ? '−' : '+') . number_format((float) ($quantity ?? 0), 2, ',', '.') . ' ' . e($quantityUnit) . '</b></div>'
                    . '<div class="transfer-line-meta">' . e($subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori tidak tersedia') . ' · Unit: ' . e($unit) . '</div>'
                    . '<div class="transfer-line-amounts"><span>' . e($quantityText) . '</span><div><span>Semula ' . ($kind === 'source' ? '<s>' : '') . 'Rp ' . number_format($before, 0, ',', '.') . ($kind === 'source' ? '</s>' : '') . '</span>'
                    . ($kind === 'source'
                        ? '<b>Dikurangi Rp ' . number_format($amount, 0, ',', '.') . '</b><strong>Menjadi Rp ' . number_format($after, 0, ',', '.') . '</strong>'
                        : '<b>Menjadi Rp ' . number_format($after, 0, ',', '.') . '</b><em>(+Rp ' . number_format($amount, 0, ',', '.') . ')</em>')
                    . '</div></div>'
                    . ($kind === 'source' ? '<div class="transfer-line-subtotal">Total dikurangi <strong>−Rp ' . number_format($amount, 0, ',', '.') . '</strong></div>' : '')
                    . '</article>';
            }
            $html .= '</div><div class="transfer-panel-total"><span>' . ($kind === 'source' ? 'Total dikurangi' : 'Total ditambahkan') . '</span><strong>' . ($kind === 'source' ? '−' : '+') . 'Rp ' . number_format($sideTotal, 0, ',', '.') . '</strong></div></section>';
        }

        $requesterName = $changeRequest->requester?->nama ?? 'Pengusul';
        $submittedAt = $changeRequest->created_at?->format('d/m/Y H:i') ?? 'Waktu tidak tersedia';
        $html .= '</div><footer class="transfer-summary-footer"><div class="transfer-requester"><span>' . e(mb_strtoupper(mb_substr($requesterName, 0, 2))) . '</span><div><strong>Pengusul: ' . e($requesterName) . '</strong><small>' . e($submittedAt) . ' · ID: ' . e(substr((string) $changeRequest->id, 0, 13)) . '</small></div></div>'
            . '<div class="transfer-summary-value transfer-red"><small>Total Pengurangan</small><strong>Rp ' . number_format($totalReduction, 0, ',', '.') . '</strong></div>'
            . '<div class="transfer-summary-value transfer-green"><small>Total Penambahan</small><strong>Rp ' . number_format($totalAddition, 0, ',', '.') . '</strong></div>'
            . '<div class="transfer-summary-value transfer-net"><small>Selisih Bersih</small><strong>Rp ' . number_format($netReduction, 0, ',', '.') . '</strong></div></footer>'
            . '<div class="transfer-report-link"><a href="' . e(route('rkbu.change-requests.package.report', $changeRequest->id)) . '" target="_blank" rel="noopener">Buka laporan lengkap pergeseran ↗</a></div></section>';

        return $html;
    }

    public function detailsForRkbu(?Rkbu $rkbu)
    {
        if (! $rkbu) {
            return collect();
        }

        $details = $rkbu->detailBarjas
            ->concat($rkbu->detailPegawai)
            ->concat($rkbu->detailPersediaan)
            ->concat($rkbu->detailModal)
            ->concat($rkbu->detailModalAlkes)
            ->values();

        return app(\App\Services\Workflow\UsulanBelanjaBalanceService::class)
            ->applyToCollection($details);
    }

    public function moduleKey(?Rkbu $rkbu, $details): string
    {
        if ($details->first()?->getTable() === 'rkbu_detail_pegawais') {
            return 'pegawai';
        }
        if ($details->first()?->getTable() === 'rkbu_detail_persediaans') {
            return 'persediaan';
        }
        if ($details->first()?->getTable() === 'rkbu_detail_modal_alkes') {
            return 'modal-alkes';
        }
        if ($details->first()?->getTable() === 'rkbu_detail_modals') {
            $labels = strtolower(implode(' ', [
                $rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '',
                $rkbu?->subKategoriRkbu?->kategori?->nama_kategori_rkbu ?? '',
                $rkbu?->subKategoriRkbu?->kategori?->jenis_kategori_rkbu?->nama_jenis_kategori_rkbu ?? '',
            ]));

            return str_contains($labels, 'alkes') || str_contains($labels, 'alat kesehatan')
                ? 'modal-alkes'
                : 'modal-kantor';
        }

        return 'barjas';
    }

    public function moduleLabel(?Rkbu $rkbu, $details): string
    {
        return [
            'pegawai' => 'RKBU Pegawai',
            'persediaan' => 'RKBU Persediaan',
            'modal-alkes' => 'RKBU Modal Alkes',
            'modal-kantor' => 'RKBU Modal Kantor',
            'barjas' => 'RKBU Barjas',
        ][$this->moduleKey($rkbu, $details)];
    }

    public function filterByModule($query, string $module): void
    {
        match ($module) {
            'barjas' => $query->whereHas('detailBarjas'),
            'pegawai' => $query->whereHas('detailPegawai'),
            'persediaan' => $query->whereHas('detailPersediaan'),
            'modal' => $query->where(fn($modalQuery) => $modalQuery
                ->whereHas('detailModal')
                ->orWhereHas('detailModalAlkes')),
            'modal-kantor' => $query->whereHas('detailModal')
                // moduleKey treats every detailModal record as Modal Kantor
                // unless the linked category explicitly identifies Alkes.
                ->whereDoesntHave('subKategoriRkbu', fn($subcategoryQuery) => $this->filterLabel($subcategoryQuery, ['alkes', 'alat kesehatan'])),
            // Some Alkes RKBU records use the dedicated detail table while older
            // records are stored in detailModal and identified by category text.
            'modal-alkes' => $query->where(function ($modalQuery) {
                $modalQuery->whereHas('detailModalAlkes')
                    ->orWhere(fn($legacyQuery) => $legacyQuery
                        ->whereHas('detailModal')
                        ->whereHas('subKategoriRkbu', fn($subcategoryQuery) => $this->filterLabel($subcategoryQuery, ['alkes', 'alat kesehatan'])));
            }),
            default => null,
        };
    }

    public function approvalsForCurrentYear(): Builder
    {
        return $this->approvalsForCurrentYearHistory()->whereNotExists(function ($query) {
            $query->selectRaw('1')
                ->from('approvals as later_approval')
                ->whereColumn('later_approval.workflow_instance_id', 'approvals.workflow_instance_id')
                ->where(function ($query) {
                    $query->whereColumn('later_approval.sequence', '>', 'approvals.sequence')
                        ->orWhere(function ($sameSequenceQuery) {
                            $sameSequenceQuery->whereColumn('later_approval.sequence', '=', 'approvals.sequence')
                                ->where(function ($laterQuery) {
                                    $laterQuery->whereColumn('later_approval.created_at', '>', 'approvals.created_at')
                                        ->orWhere(function ($sameTimestampQuery) {
                                            $sameTimestampQuery->whereColumn('later_approval.created_at', '=', 'approvals.created_at')
                                                ->whereColumn('later_approval.id', '>', 'approvals.id');
                                        });
                                });
                        });
                });
        });
    }

    public function approvalsForCurrentYearHistory(): Builder
    {
        return Approval::query()->whereHas(
            'workflowInstance.rkbu',
            fn(Builder $query) => $query
                ->where('tahun_anggaran_id', session('tahun_anggaran_id'))
                ->where(function (Builder $instanceQuery) {
                    $instanceQuery->whereColumn('rkbus.workflow_instance_id', 'workflow_instances.id')
                        ->orWhereExists(function ($requestQuery) {
                            $requestQuery->selectRaw('1')
                                ->from('rkbu_change_requests as package_requests')
                                ->whereColumn('package_requests.id', 'workflow_instances.rkbu_change_request_id')
                                ->whereColumn('package_requests.rkbu_id', 'rkbus.id');
                        });
                })
        );
    }

    public function approvalsForCurrentPosition(PositionAssignment|Collection $assignments): Builder
    {
        $positionIds = $assignments instanceof PositionAssignment
            ? [$assignments->position_id]
            : $assignments->pluck('position_id')->filter()->unique()->values()->all();

        return $this->approvalsForCurrentYearHistory()->where(function (Builder $query) use ($positionIds) {
            $query->whereIn('position_id', $positionIds)
                ->orWhere(function (Builder $legacyQuery) use ($positionIds) {
                    $legacyQuery->whereNull('position_id')
                        ->whereHas(
                            'workflowInstance',
                            fn(Builder $instanceQuery) => $instanceQuery
                                ->whereIn('current_position_id', $positionIds)
                        );
                });
        });
    }

    private function filterLabel($query, array $labels): void
    {
        $query->where(function ($labelQuery) use ($labels) {
            foreach ($labels as $label) {
                $pattern = '%' . $label . '%';
                $labelQuery->orWhere('nama_sub_kategori_rkbu', 'like', $pattern)
                    ->orWhereHas('kategori', function ($categoryQuery) use ($pattern) {
                        $categoryQuery->where('nama_kategori_rkbu', 'like', $pattern)
                            ->orWhereHas('jenis_kategori_rkbu', function ($typeQuery) use ($pattern) {
                                $typeQuery->where('nama_jenis_kategori_rkbu', 'like', $pattern);
                            });
                    });
            }
        });
    }
}
