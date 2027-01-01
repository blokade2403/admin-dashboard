@extends('layouts.admin')
@section('title', 'Permintaan Perubahan RKBU')
@section('breadcrumb', 'Perencanaan / Permintaan Perubahan RKBU')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests.css') }}?v=20261226-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests-responsive.css') }}{{ is_file(public_path('css/rkbu-change-requests-responsive.css')) ? '?v=' . filemtime(public_path('css/rkbu-change-requests-responsive.css')) : '' }}">
@endpush
@section('content')
<main class="rkbu-management cr-page cr-list-page">
    <header class="cr-list-heading">
        <div>
            <span class="cr-eyebrow">PERENCANAAN RKBU</span>
            <h1>Permintaan Perubahan RKBU</h1>
            <p>TA {{ session('tahun_anggaran', 'Aktif') }} <i>·</i> Surat usulan wajib untuk penambahan atau pergeseran anggaran.</p>
        </div>
        @if($canSubmitTransferPackage ?? false)
            <div class="cr-heading-actions">
                <a class="cr-button cr-button-primary" href="{{ route('rkbu.change-requests.create') }}"><span aria-hidden="true">＋</span> Ajukan Penambahan / Pengurangan</a>
                <a class="cr-button cr-button-secondary" href="{{ route('rkbu.change-requests.package.create') }}">＋ Ajukan Paket Pergeseran</a>
                <a class="cr-button cr-button-secondary" href="{{ route('rkbu.change-requests.package.create', ['mode' => 'lintas-unit']) }}">+ Ajukan Paket Lintas Unit</a>
            </div>
        @endif
    </header>

    @if(session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif

    <section class="cr-stat-grid" aria-label="Ringkasan permintaan">
        <article class="cr-stat-card"><div class="cr-stat-top"><span>TOTAL PERMINTAAN</span><i class="cr-stat-icon neutral">▧</i></div><div class="cr-stat-value">{{ $counts->sum() }} <small>usulan</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>MENUNGGU VERIFIKASI</span><i class="cr-stat-icon amber">◷</i></div><div class="cr-stat-value">{{ $counts->get('pending', 0) }} <small class="amber-text">diproses</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>DISETUJUI / DALAM APPROVAL</span><i class="cr-stat-icon green">✓</i></div><div class="cr-stat-value">{{ $counts->get('confirmed', 0) + $counts->get('processed', 0) }} <small class="green-text">terkonfirmasi</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>DITOLAK / REVISI</span><i class="cr-stat-icon red">×</i></div><div class="cr-stat-value">{{ $counts->get('rejected', 0) + $counts->get('revision', 0) }} <small>berkas</small></div></article>
    </section>

    @if($canViewTransferTotals ?? false)
        <section class="cr-transfer-overview" aria-label="Ringkasan total paket pergeseran">
            <header class="cr-transfer-overview-heading">
                <div><span class="cr-overview-eyebrow">MONITORING PERGESERAN</span><h2>Ringkasan Nilai Pergeseran</h2><p>Akumulasi seluruh paket pada TA {{ session('tahun_anggaran', 'Aktif') }}, termasuk semua status.</p></div>
                <span class="cr-overview-scope">Tahun Anggaran Aktif</span>
            </header>
            <div class="cr-transfer-overview-grid">
                <article class="cr-overview-card is-reduction"><span class="cr-overview-icon" aria-hidden="true">↘</span><div><small>Total Pengurangan</small><strong>Rp {{ number_format($transferTotals['reduction'] ?? 0, 0, ',', '.') }}</strong><span>Nilai yang diambil dari RKBU sumber</span></div></article>
                <article class="cr-overview-card is-addition"><span class="cr-overview-icon" aria-hidden="true">↗</span><div><small>Total Penambahan</small><strong>Rp {{ number_format($transferTotals['addition'] ?? 0, 0, ',', '.') }}</strong><span>Nilai yang dialihkan ke RKBU tujuan</span></div></article>
                <article class="cr-overview-card is-net"><span class="cr-overview-icon" aria-hidden="true">−</span><div><small>Pengurangan Bersih</small><strong>Rp {{ number_format($transferTotals['net_reduction'] ?? 0, 0, ',', '.') }}</strong><span>Pengurangan dikurangi penambahan</span></div></article>
            </div>
        </section>
    @endif

    <section class="cr-list-panel">
        <form class="cr-list-filters" method="get" action="{{ route('rkbu.change-requests.index') }}">
            <label class="cr-search"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari no. permintaan atau subkategori" aria-label="Cari permintaan"></label>
            <label class="cr-status-filter"><span class="sr-only">Filter status</span><select name="status"><option value="">Semua Status</option>@foreach(['pending' => 'Menunggu Verifikasi', 'confirmed' => 'Disetujui', 'processed' => 'Diproses', 'rejected' => 'Ditolak'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <button class="cr-filter-submit" type="submit">Cari</button>
        </form>
        <div class="cr-request-list">
            @forelse($requests as $item)
                @php
                    $isPackage = $item->jenis_permintaan === 'paket_pergeseran';
                    $sourceLines = $item->lines->where('line_type', 'source');
                    $destinationLines = $item->lines->where('line_type', 'destination');
                    $totalReduction = (float) $sourceLines->sum('amount');
                    $totalAddition = (float) $destinationLines->sum('amount');
                    $netReduction = (float) ($item->detail_payload['selisih_bersih'] ?? max(0, $totalReduction - $totalAddition));
                    $approvals = $item->workflowInstance?->approvals ?? collect();
                    $headApprovals = $approvals->where('sequence', 2);
                    $directorApprovals = $approvals->where('sequence', 3);
                    $verificationDone = in_array($item->status, ['confirmed', 'processed'], true);
                    $headsDone = $headApprovals->isNotEmpty() && $headApprovals->every(fn ($approval) => $approval->status === 'approved');
                    $directorDone = $directorApprovals->isNotEmpty() && $directorApprovals->every(fn ($approval) => $approval->status === 'approved');
                    $requestNumber = $item->nomor_permintaan ?? ('PR-' . strtoupper(substr((string) $item->id, 0, 8)));
                    $requestStatus = match($item->status) {'pending' => 'Menunggu Verifikasi', 'confirmed' => $isPackage ? 'Menunggu Approval' : 'Disetujui', 'processed' => 'Diproses', 'rejected' => 'Ditolak', default => ucfirst($item->status)};
                @endphp
                <article class="cr-request-card" data-status="{{ $item->status }}">
                    <header class="cr-request-card-header">
                        <div class="cr-request-identifiers">
                            <strong class="cr-request-number">{{ $requestNumber }}</strong>
                            <span class="cr-request-date">▢ {{ $item->created_at?->format('d/m/Y H:i') }}</span>
                            <span class="cr-request-dot">·</span>
                            <span class="cr-type-pill">{{ $isPackage ? '↔ Paket Pergeseran' : ucfirst($item->jenis_permintaan) }}</span>
                            <span class="cr-status-pill status-{{ $item->status }}">{{ $requestStatus }}</span>
                        </div>
                        <div class="cr-request-links">
                            <a href="{{ route('rkbu.change-requests.letter', $item->id) }}">Surat usulan ↗</a>
                            @if($item->report_url)<a href="{{ $item->report_url }}">Laporan pergeseran ↗</a>@endif
                        </div>
                    </header>

                    <div class="cr-request-card-body">
                        <h2>{{ $isPackage ? 'Paket pergeseran RKBU' : ($item->nama_barang ?: ($modules[$item->module]['label'] ?? $item->module)) }}</h2>
                        <div class="cr-request-context">
                            <strong>{{ $modules[$item->module]['label'] ?? $item->module }}</strong>
                            @if($item->rkbu?->rekeningBelanja)<span>{{ $item->rkbu->rekeningBelanja->kode_rekening_belanja }}</span><span>—</span>{{ $item->rkbu->rekeningBelanja->nama_rekening_belanja }}@endif
                            @if(!$item->rkbu?->rekeningBelanja && $item->subKategori)<span>{{ $item->subKategori->kode_sub_kategori_rkbu }}</span><span>—</span>{{ $item->subKategori->nama_sub_kategori_rkbu }}@endif
                        </div>
                        <div class="cr-request-tags">
                            @if($item->rkbu)<span>RKBU asal: <strong>{{ $item->rkbu->nomor_rkbu }}</strong></span>@endif
                            @if($isPackage)<span>{{ $sourceLines->count() }} sumber · {{ $destinationLines->count() }} tujuan</span>@endif
                            @if($item->jenis_sumber_dana)<span>Sumber dana: <strong>{{ $item->jenis_sumber_dana }}</strong></span>@endif
                        </div>

                        @if($isPackage)
                            <div class="cr-transfer-summary">
                                <article class="is-reduction"><small>Total Pengurangan Sumber</small><strong>Rp {{ number_format($totalReduction, 0, ',', '.') }}</strong><span>Nilai yang dikurangi dari RKBU sumber</span></article>
                                <article class="is-addition"><small>Total Penambahan Tujuan</small><strong>Rp {{ number_format($totalAddition, 0, ',', '.') }}</strong><span>Nilai yang ditambahkan ke RKBU tujuan</span></article>
                                <article class="is-net"><small>Pengurangan Bersih</small><strong>Rp {{ number_format($netReduction, 0, ',', '.') }}</strong><span>Selisih sumber dan tujuan</span></article>
                            </div>

                            <details class="cr-transfer-details" open>
                                <summary><span>↗ Rincian Paket Pergeseran</span><span class="cr-details-toggle">Tutup Rincian</span></summary>
                                <div class="cr-transfer-panels">
                                    @foreach([['Pengurangan dari Sumber', $sourceLines, 'source'], ['Penambahan ke Tujuan', $destinationLines, 'destination']] as [$panelTitle, $lines, $lineType])
                                        <section class="cr-transfer-panel {{ $lineType === 'source' ? 'is-source' : 'is-destination' }}">
                                            <header><h3>{{ $panelTitle }} ({{ $lines->count() }} item)</h3><span>{{ $lineType === 'source' ? 'Sumber' : 'Tujuan' }}</span></header>
                                            @forelse($lines as $line)
                                                @php
                                                    $lineRkbu = $line->rkbu ?? $line->createdRkbu;
                                                    $payload = (array) ($line->detail_payload ?? []);
                                                    $snapshot = (array) ($payload['formula_snapshot'] ?? []);
                                                    $detailId = $payload[$lineType === 'source' ? 'source_detail_id' : 'target_detail_id'] ?? null;
                                                    $lineDetails = match($line->module) {
                                                        'pegawai' => $lineRkbu?->detailPegawai ?? collect(),
                                                        'persediaan' => $lineRkbu?->detailPersediaan ?? collect(),
                                                        'modal_kantor' => $lineRkbu?->detailModal ?? collect(),
                                                        'modal_alkes' => $lineRkbu?->detailModalAlkes ?? collect(),
                                                        default => $lineRkbu?->detailBarjas ?? collect(),
                                                    };
                                                    $detail = $lineDetails->first(fn ($row) => $detailId && (string) $row->getKey() === (string) $detailId) ?? $lineDetails->first();
                                                    $lineName = $payload['nama_barang'] ?? $payload['nama_pegawai'] ?? $detail?->nama_barang ?? $detail?->nama_pegawai ?? 'Rincian item';
                                                    $lineAmountBefore = (float) ($line->amount_before ?? 0);
                                                    $lineAmount = (float) $line->amount;
                                                    $lineAmountAfter = $lineType === 'source' ? max(0, $lineAmountBefore - $lineAmount) : $lineAmountBefore + $lineAmount;
                                                    $quantityField = match($line->module) {'pegawai' => 'bulan', 'persediaan' => 'rencana_pengadaan_tahun_x1', default => 'volume_1'};
                                                    $quantityUnit = $line->module === 'pegawai' ? 'bulan' : ($line->module === 'persediaan' ? 'unit' : ($detail?->satuan_1 ?? 'unit'));
                                                    $quantityBefore = (float) ($snapshot[$quantityField] ?? $detail?->{$quantityField} ?? 0);
                                                    $quantityDelta = (float) ($payload[$lineType === 'source' ? 'quantity_reduction' : 'additional_quantity'] ?? 0);
                                                    $quantityAfter = $lineType === 'source' ? max(0, $quantityBefore - $quantityDelta) : $quantityBefore + $quantityDelta;
                                                    $targetUnitId = $payload['target_unit_id'] ?? null;
                                                    $lineUnit = $lineRkbu?->unit?->nama_unit
                                                        ?? ($targetUnitId ? \App\Models\MasterBackend\SettingUser\Unit::query()->find($targetUnitId)?->nama_unit : null)
                                                        ?? 'Unit tujuan';
                                                    $lineSubcategory = $line->subKategori ?? $lineRkbu?->subKategoriRkbu;
                                                @endphp
                                                <article class="cr-transfer-item">
                                                    <div class="cr-transfer-item-heading"><div><h4>{{ $lineName }}</h4><span>{{ $lineRkbu?->nomor_rkbu ?? ($line->destination_type === 'new' ? 'RKBU baru' : 'Nomor RKBU tidak tersedia') }}</span></div><strong>{{ $lineType === 'source' ? '−' : '+' }}{{ number_format($quantityDelta, 2, ',', '.') }} {{ $quantityUnit }}</strong></div>
                                                    <p>{{ $lineSubcategory?->nama_sub_kategori_rkbu ?? 'Subkategori tidak tersedia' }} · Unit: {{ $lineUnit }}</p>
                                                    <div class="cr-transfer-item-values"><div><small>Volume</small><strong>{{ number_format($quantityBefore, 2, ',', '.') }} → {{ number_format($quantityAfter, 2, ',', '.') }} {{ $quantityUnit }}</strong></div><div><small>Alur nilai</small><strong>Semula Rp {{ number_format($lineAmountBefore, 0, ',', '.') }} → Menjadi Rp {{ number_format($lineAmountAfter, 0, ',', '.') }}</strong><span>{{ $lineType === 'source' ? 'Dikurangi' : 'Ditambahkan' }} Rp {{ number_format($lineAmount, 0, ',', '.') }}</span></div></div>
                                                </article>
                                            @empty
                                                <p class="cr-transfer-empty">Tidak ada rincian pada bagian ini.</p>
                                            @endforelse
                                        </section>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <div class="cr-standard-summary"><strong>Nilai diminta: Rp {{ number_format((float) $item->nilai_anggaran_diminta, 0, ',', '.') }}</strong>@if($item->nilai_anggaran_sebelum !== null)<span>Sebelumnya Rp {{ number_format((float) $item->nilai_anggaran_sebelum, 0, ',', '.') }}</span>@endif</div>
                        @endif
                    </div>

                    <footer class="cr-request-card-footer">
                        <div class="cr-decision-info"><span>{{ mb_strtoupper(mb_substr($item->confirmer?->nama ?? $item->requester?->nama ?? 'P', 0, 2)) }}</span><div><small>{{ $item->confirmer ? 'KEPUTUSAN / VERIFIKASI' : 'PENGUSUL' }}</small><strong>{{ $item->confirmer?->nama ?? $item->requester?->nama ?? 'Pengusul tidak tersedia' }} · {{ ($item->confirmed_at ?? $item->created_at)?->format('d/m/Y H:i') }}</strong><small>Catatan: {{ $item->catatan_konfirmasi ?: '—' }}</small></div></div>
                        @if($isPackage)
                            <div class="cr-request-progress">
                                <div class="cr-progress-next">Tindak lanjut: <strong>{{ $item->status === 'processed' ? 'Pergeseran selesai' : ($item->status === 'rejected' ? 'Permintaan ditolak' : ($item->status === 'pending' ? 'Menunggu verifikasi Perencana' : ($headsDone ? 'Menunggu approval Direktur' : 'Menunggu approval Kabag/Kabid'))) }}</strong></div>
                                <div class="cr-progress-steps">
                                    <span class="is-complete">✓ 1. Pengajuan Selesai</span><i>›</i>
                                    <span class="{{ $verificationDone ? 'is-complete' : ($item->status === 'pending' ? 'is-active' : 'is-waiting') }}">{{ $verificationDone ? '✓' : '2' }} 2. Verifikasi</span><i>›</i>
                                    <span class="{{ $headsDone ? 'is-complete' : ($verificationDone ? 'is-active' : 'is-waiting') }}">{{ $headsDone ? '✓' : '3' }} 3. Approval Kabag/Kabid</span><i>›</i>
                                    <span class="{{ $directorDone || $item->status === 'processed' ? 'is-complete' : ($headsDone ? 'is-active' : 'is-waiting') }}">{{ $directorDone || $item->status === 'processed' ? '✓' : '4' }} 4. Approval Direktur</span>
                                </div>
                            </div>
                        @endif
                        <div class="cr-request-follow-up">
                            @if($item->status === 'pending' && (($isPackage && ($canConfirmTransfer ?? false)) || (!$isPackage && ($canReviewRegular ?? false))))
                                <form method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="confirmed"><button type="submit" class="cr-approve">Konfirmasi</button></form>
                                <form class="cr-reject-form" method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="rejected"><input name="catatan_konfirmasi" placeholder="Alasan penolakan" required><button type="submit" class="cr-reject">Tolak</button></form>
                            @elseif(!$canReview && $item->status === 'confirmed' && $isPackage)
                                <small class="cr-muted">Menunggu approval Kabag/Kabid dan Direktur</small>
                            @elseif(!$canReview && $item->status === 'confirmed' && $item->execution_url)
                                <a class="cr-follow-button" href="{{ $item->execution_url }}">{{ $item->jenis_permintaan === 'penambahan' ? 'Periksa & simpan RKBU' : 'Terapkan pengurangan' }} →</a>
                            @elseif(!$canReview && $item->status === 'processed' && $item->rkbu_url)
                                <a class="cr-follow-button" href="{{ $item->rkbu_url }}">Buka RKBU hasil pergeseran →</a>
                            @endif
                        </div>
                    </footer>
                </article>
            @empty
                <div class="cr-empty"><div class="cr-empty-icon">▱</div><h2>Belum ada permintaan perubahan RKBU</h2><p>Belum ada permintaan yang tercatat untuk Tahun Anggaran {{ session('tahun_anggaran', 'aktif') }}.</p>@if($canSubmitTransferPackage ?? false)<a class="cr-button cr-button-primary" href="{{ route('rkbu.change-requests.create') }}">＋ Ajukan Penambahan / Pengurangan</a><a class="cr-button cr-button-secondary" href="{{ route('rkbu.change-requests.package.create') }}">＋ Ajukan Paket Pergeseran</a>@endif</div>
            @endforelse
        </div>
        @if($requests->hasPages())<div class="cr-pagination">{{ $requests->links() }}</div>@endif
    </section>
</main>
@endsection
