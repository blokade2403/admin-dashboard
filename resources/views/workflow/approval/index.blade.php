@extends('layouts.admin')
@section('title', $approvalType === 'paket_pergeseran' ? 'Approval Usulan Pergeseran' : 'Approval RKBU')
@section('breadcrumb', 'Validasi / Approval Saya')
@section('content')
@php
    $summaryRows = collect($paguAccountSummary);
    $paguTotal = $summaryRows->sum('pagu');
    $approvedTotal = $summaryRows->sum('approved_total');
    $remainingTotal = $summaryRows->sum('selisih');
@endphp
<div @class(['approval-page', 'is-transfer-approval' => $approvalType === 'paket_pergeseran']) id="approvalApp" data-module="{{ $module }}" data-approval-type="{{ $approvalType }}" data-list-url="{{ route('workflowapproval.data', ['approval_type' => $approvalType]) }}" data-bulk-url="{{ route('workflowapproval.bulk-action') }}" data-tag-preview-url="{{ route('workflowapproval.bulk-tagging.preview') }}" data-tag-url="{{ route('workflowapproval.bulk-tagging') }}" data-approve-template="{{ route('workflowapproval.approve', ['id' => '__APPROVAL_ID__']) }}" data-revision-template="{{ route('workflowapproval.revision', ['id' => '__APPROVAL_ID__']) }}" data-reject-template="{{ route('workflowapproval.reject', ['id' => '__APPROVAL_ID__']) }}" data-is-super-admin="{{ $isSuperAdmin ? '1' : '0' }}" data-can-tag="{{ auth()->user()->hasRole('Super Admin') ? '1' : '0' }}">
    <div class="approval-page-heading">
        <div class="approval-title-wrap"><span class="approval-title-icon"><svg><use href="#icon-clipboard-check"/></svg></span><div><div class="approval-title-line"><h1>{{ $approvalType === 'paket_pergeseran' ? 'Approval Usulan Pergeseran' : 'Approval Saya' }}</h1><span class="approval-count" id="approvalCount">Mengambil dataâ€¦</span></div><p>{{ $approvalType === 'paket_pergeseran' ? 'Tinjau dan setujui paket pergeseran RKBU sesuai tahapan workflow.' : 'Tinjau usulan RKBU dan proses persetujuan sesuai kewenangan Anda.' }}</p></div></div>
        <div class="approval-heading-actions">
            @if ($approvalType === 'paket_pergeseran')
                <a class="approval-print-link" href="{{ route('workflowapproval.transfer-approval.history') }}">
                    <svg><use href="#icon-clock"/></svg><span>Riwayat Paket</span>
                </a>
            @endif

            <a class="approval-print-link" href="{{ route('monitoring-anggaran.keseluruhan') }}">
                <svg><use href="#icon-landmark"/></svg><span>Ringkasan Pagu</span>
            </a>

            @if ($approvalType === 'all')
                <a class="approval-print-link" href="{{ route('workflowapproval.print-all', ['module' => $module, 'print_type' => 'rba']) }}" target="_blank" rel="noopener">
                    <svg><use href="#icon-file-chart"/></svg><span>Cetak PDF Gabungan (Tanpa Unit/Pengusul)</span>
                </a>

                @if ($module !== 'all')
                    <a class="approval-print-link" href="{{ route('workflowapproval.print-all', ['module' => $module, 'print_type' => 'rkbu', 'approved_only' => 1]) }}" target="_blank" rel="noopener">
                        <svg><use href="#icon-file-chart"/></svg><span>Cetak PDF {{ ucfirst(str_replace('-', ' ', $module)) }}</span>
                    </a>
                @else
                    <a class="approval-print-link" href="{{ route('workflowapproval.print-all') }}">
                        <svg><use href="#icon-file-chart"/></svg><span>Cetak &amp; Ekspor</span>
                    </a>
                @endif
            @endif
        </div>
    </div>

    @php
        $approvalModules = [
            'all' => 'Semua',
            'barjas' => 'Barjas',
            'pegawai' => 'Pegawai',
            'persediaan' => 'Persediaan',
            'modal-alkes' => 'Modal Alkes',
            'modal-kantor' => 'Modal Kantor',
        ];
    @endphp
    <nav class="approval-module-tabs" aria-label="Pilih modul RKBU">
        @foreach($approvalModules as $moduleKey => $moduleLabel)
            <a href="{{ route('workflowapproval.index', ['module' => $moduleKey]) }}" @class(['is-active' => $module === $moduleKey]) @if($module === $moduleKey) aria-current="page" @endif>{{ $moduleLabel }}</a>
        @endforeach
    </nav>

    <section class="approval-summary-grid" aria-label="Ringkasan pagu"><article class="approval-summary-card"><span class="approval-summary-icon blue"><svg><use href="#icon-landmark"/></svg></span><div><span class="approval-summary-label">Pagu Anggaran</span><strong>Rp {{ number_format($paguTotal, 0, ",", ".") }}</strong><small>Sesuai sumber dana aktif</small></div></article><article class="approval-summary-card"><span class="approval-summary-icon cyan"><svg><use href="#icon-package"/></svg></span><div><span class="approval-summary-label">Nilai RKBU Disetujui</span><strong class="blue-value">Rp {{ number_format($approvedTotal, 0, ",", ".") }}</strong><small>Total item terdaftar: <b id="approvalFilteredCount">?</b> usulan</small></div></article><article class="approval-summary-card"><span class="approval-summary-icon green"><svg><use href="#icon-check"/></svg></span><div><span class="approval-summary-label">Sisa Pagu</span><strong class="green-value">Rp {{ number_format($remainingTotal, 0, ",", ".") }}</strong><small>Serapan perencanaan</small></div></article><article class="approval-summary-card"><span class="approval-summary-icon amber"><svg><use href="#icon-shield"/></svg></span><div><span class="approval-summary-label">Status Validasi</span><strong><span id="approvalPendingCount">?</span> menunggu</strong><small>Jenjang berjalan sesuai workflow</small></div></article></section>

    <section class="approval-budget-banner"><div class="budget-banner-icon"><svg><use href="#icon-receipt"/></svg></div><div class="budget-banner-copy"><span>REKENING BELANJA AKTIF</span><strong>{{ count($summaryRows) }} rekening pagu pada modul ini</strong><small>Total disetujui Rp {{ number_format($approvedTotal, 0, ",", ".") }} dari Rp {{ number_format($paguTotal, 0, ",", ".") }}.</small></div><a href="{{ route('monitoring-anggaran.keseluruhan') }}">Lihat ringkasan pagu <svg><use href="#icon-chevron-right"/></svg></a></section>

    <section class="approval-list-panel">
        <div class="approval-list-heading"><div><span class="approval-kicker">ALUR VALIDASI</span><h2>{{ $approvalType === 'paket_pergeseran' ? 'Paket Pergeseran' : 'Approval RKBU' }} <span class="year-chip">Tahun Anggaran {{ session('tahun_anggaran', 'Aktif') }}</span></h2></div><div class="approval-list-actions"><div class="rb-visible-total" aria-live="polite"><span>Total tampil</span><strong id="approvalVisibleTotal">Rp 0</strong><small><b id="approvalVisibleCount">0</b> data sesuai filter</small></div><button class="approval-print-link" type="button" id="resetApprovalFilters"><svg><use href="#icon-refresh"/></svg>Reset Filter</button><button class="approval-refresh" type="button" id="refreshApprovals"><svg><use href="#icon-refresh"/></svg><span>Muat ulang</span></button></div></div>
        <input type="hidden" id="filterModule" value="{{ $module }}">
        <div class="approval-filter-grid">
            <label><span>Unit kerja</span><select id="filterUnit" data-searchable><option value="">Semua unit kerja</option>@foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->nama_unit }}</option>@endforeach</select></label>
            <label><span>Sumber dana</span><select id="filterSource" data-searchable><option value="">Semua sumber dana</option>@foreach($sumberDanas as $source)<option value="{{ $source->id_sumber_dana }}">{{ $source->nama_sumber_dana }}</option>@endforeach<option value="__none">Belum ditentukan</option></select></label>
            <label><span>Sub kegiatan</span><select id="filterSubactivity" data-searchable><option value="">Semua sub kegiatan</option>@foreach($subKegiatans as $activity)<option value="{{ $activity->id_sub_kegiatan }}">{{ $activity->kode_sub_kegiatan }} Â· {{ $activity->nama_sub_kegiatan }}</option>@endforeach</select></label>
            <label><span>Status tagging sub kegiatan</span><select id="filterTagging" data-searchable><option value="">Semua status tagging</option><option value="untagged">Belum ditagging</option><option value="tagged">Sudah ditagging</option></select></label>
            <label><span>Subkategori RBA</span><select id="filterSubcategory" data-searchable><option value="">Semua subkategori</option>@foreach($subKategoris as $category)<option value="{{ $category->id_sub_kategori_rkbu }}">{{ $category->kode_sub_kategori_rkbu }} Â· {{ $category->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
            <label><span>Status approval</span><select id="filterStatus" data-searchable><option value="">Semua status</option><option value="pending">Menunggu</option><option value="approved">Disetujui</option><option value="revision">Perlu revisi</option><option value="rejected">Ditolak</option></select></label>
        </div>
        <div class="approval-table-toolbar"><div class="approval-page-size"><span>Tampilkan</span><select id="pageSize" aria-label="Jumlah data per halaman"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select><span>data</span><span class="selected-pill" id="selectedPill" hidden>0 dipilih</span>@if(auth()->user()->hasRole('Super Admin'))<button type="button" class="bulk-inline tag-inline" id="openBulkTagging">Tagging Massal</button>@endif</div><label class="approval-search"><svg><use href="#icon-search"/></svg><span class="sr-only">Cari usulan</span><input id="approvalSearch" type="search" maxlength="100" placeholder="Cari item, nomor RKBU, spesifikasi..."></label></div>
        <div class="approval-bulk-bar" id="bulkBar" hidden><span><strong id="selectedCount">0</strong> baris dipilih</span><div>@if(auth()->user()->hasRole('Super Admin'))<button type="button" class="bulk-inline tag-inline" id="openSelectedTagging">Tagging Sub Kegiatan Terpilih</button>@endif<button type="button" class="bulk-inline approve-inline" data-bulk-action="approve" @disabled($isSuperAdmin)>Setujui Terpilih</button><button type="button" class="bulk-inline revision-inline" data-bulk-action="revision">Minta Revisi Terpilih</button><button type="button" class="bulk-inline reject-inline" data-bulk-action="reject">Tolak Terpilih</button><button type="button" id="clearSelection">Batalkan pilihan</button></div></div>
        <div class="approval-table-scroll"><table class="approval-table"><thead @class(['transfer-table-head' => $approvalType === 'paket_pergeseran'])><tr><th class="check-col"><input type="checkbox" id="selectVisible" aria-label="Pilih baris pada halaman ini"></th><th class="number-col">NO</th><th>DETAIL KOMPONEN &amp; VALIDASI BERJENJANG</th><th>VOLUME &amp; HARGA</th><th class="align-right">TOTAL &amp; SISA ANGGARAN</th><th class="action-col">AKSI</th></tr></thead><tbody id="approvalRows"><tr><td colspan="6"><div class="approval-loading"><span></span>Memuat antrean approval…</div></td></tr></tbody></table></div>
        <div class="approval-table-footer"><span id="paginationInfo">Memuat dataâ€¦</span><div class="approval-pagination"><button type="button" id="prevPage" aria-label="Halaman sebelumnya">&#x2039;</button><span id="pageIndicator">1</span><button type="button" id="nextPage" aria-label="Halaman berikutnya">&#x203A;</button></div></div>
        <div class="approval-notice" id="approvalNotice" role="status" hidden></div>
    </section>
    <footer class="approval-footer"><span>Si-Penguin Â· Approval Saya</span><span>Keputusan dicatat pada riwayat workflow.</span></footer>
</div>

<div class="approval-drawer-backdrop" id="detailBackdrop" hidden></div><aside class="approval-drawer" id="detailDrawer" aria-labelledby="drawerTitle" aria-modal="true" role="dialog" hidden><div class="drawer-header"><div><span class="approval-kicker">TINJAUAN DOKUMEN</span><h2 id="drawerTitle">Detail usulan</h2></div><button type="button" id="closeDrawer" aria-label="Tutup detail"><svg><use href="#icon-close"/></svg></button></div><div class="drawer-content" id="drawerContent"><div class="approval-loading"><span></span>Memuat detailâ€¦</div></div><div class="drawer-actions" id="drawerActions" hidden></div></aside>

<div class="approval-modal-backdrop" id="actionModal" hidden><section class="approval-action-modal" role="dialog" aria-modal="true" aria-labelledby="actionTitle"><div class="drawer-header"><div><span class="approval-kicker">KONFIRMASI TINDAKAN</span><h2 id="actionTitle">Proses approval</h2></div><button type="button" data-close-action aria-label="Tutup"><svg><use href="#icon-close"/></svg></button></div><p id="actionDescription">Tindakan ini akan dicatat pada workflow.</p><label class="action-note-label" id="noteLabel">Catatan <span id="noteRequiredText">(wajib untuk revisi atau penolakan)</span><textarea id="actionNote" rows="4" maxlength="5000" placeholder="Tulis catatan untuk pengusul"></textarea></label><label class="action-note-label" id="officialField" hidden>Pejabat pada tahap berikutnya<select id="nextOfficial"><option value="">Pilih pejabat</option></select></label><div class="modal-buttons"><button type="button" data-close-action class="button-reset">Batal</button><button type="button" id="confirmAction" class="button button-primary">Konfirmasi</button></div><div class="modal-error" id="actionError" role="alert" hidden></div></section></div>
@if(auth()->user()->hasRole('Super Admin'))
<div class="approval-modal-backdrop" id="taggingModal" hidden><section class="approval-action-modal" role="dialog" aria-modal="true" aria-labelledby="taggingTitle"><div class="drawer-header"><div><span class="approval-kicker">PENGELOMPOKAN USULAN</span><h2 id="taggingTitle">Tagging RKBU massal</h2></div><button type="button" id="closeTagging" aria-label="Tutup">Ã—</button></div><p id="taggingDescription">Filter menentukan RKBU yang akan diperbarui. Perubahan hanya mengisi sumber dana dan sub kegiatan.</p><div class="tagging-fields"><label>Sumber dana tujuan<select id="tagTargetSource"><option value="">Pilih sumber dana</option>@foreach($sumberDanas as $source)<option value="{{ $source->id_sumber_dana }}">{{ $source->nama_sumber_dana }}</option>@endforeach</select></label><label>Sub kegiatan tujuan<select id="tagTargetSubactivity"><option value="">Pilih sub kegiatan</option>@foreach($subKegiatans as $activity)<option value="{{ $activity->id_sub_kegiatan }}" data-sumber-dana="{{ $activity->id_sumber_dana }}">{{ $activity->kode_sub_kegiatan }} - {{ $activity->nama_sub_kegiatan }}</option>@endforeach</select></label></div><div class="tagging-preview" id="taggingPreview" role="status"></div><div class="modal-buttons"><button type="button" id="cancelTagging">Batal</button><button type="button" id="previewTagging" class="button-primary">Pratinjau jumlah</button><button type="button" id="confirmTagging" class="button-primary" disabled>Terapkan perubahan</button></div><div class="modal-error" id="taggingError" role="alert" hidden></div></section></div>
@endif
@endsection
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/approval-page.css') }}?v=11">
    <link rel="stylesheet" href="{{ asset('css/rkbu-visible-total.css') }}?v=20261226-1">
    <link rel="stylesheet" href="{{ asset('css/approval-detail-cell.css') }}{{ is_file(public_path('css/approval-detail-cell.css')) ? '?v=' . filemtime(public_path('css/approval-detail-cell.css')) : '' }}">
@endpush
@push('scripts')
    <script src="{{ asset('js/approval-page.js') }}?v=12" defer></script>
@endpush
