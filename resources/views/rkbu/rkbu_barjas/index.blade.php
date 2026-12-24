@extends('layouts.admin')
@section('title', 'RKBU Barjas')
@section('breadcrumb', 'Perencanaan / RKBU Barjas')
@push('styles')<link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}?v=20261213-1"><link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}?v=20261213-1">@endpush
@section('content')
@php
    $approvedCount = (int) ($statusCounts['approved'] ?? 0);
    $draftCount = (int) ($statusCounts['draft'] ?? 0);
    $pendingCount = max(0, (int) $totalItems - $approvedCount - $draftCount - (int) ($statusCounts['rejected'] ?? 0));
    $canManage = auth()->user()->status_edit === 'aktif';
    $canImport = auth()->user()->hasRole('Administrator') || auth()->user()->hasRole('Super Admin') || ($canManage && auth()->user()->hasRole('Operator'));
    $pageStart = max(1, $rkbubarjas->currentPage() - 2);
    $pageEnd = min($rkbubarjas->lastPage(), $rkbubarjas->currentPage() + 2);
@endphp
<main class="rkbu-management rb-page">
    <nav class="rb-tabs" aria-label="Navigasi RKBU"><a class="is-current" href="{{ route('rkbu.barjas.index') }}">Daftar RKBU Barjas</a><a href="{{ route('rkbu.barjas.create') }}">＋ Tambah Data RKBU</a></nav>
    <header class="rb-hero">
        <div class="rb-hero-icon" aria-hidden="true">▤</div>
        <div class="rb-hero-copy"><div><h1>Halaman RKBU Barjas</h1><span class="rb-tag">Belanja Barang &amp; Jasa BLUD</span></div><p>Pengelolaan rencana kebutuhan barang dan jasa rumah sakit serta pemantauan status validasi berjenjang.</p></div>
        <div class="rb-hero-actions">
            @if(auth()->user()->hasRole('Operator') && $canManage)<a class="rm-secondary" href="{{ route('rkbu.change-requests.create', ['module' => 'barjas']) }}">Ajukan Penambahan / Pergeseran</a>@endif
            <a class="rm-primary rb-add-cta" href="{{ route('rkbu.barjas.create') }}">
                <span class="rb-cta-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg></span>
                <span>Tambah Data</span>
            </a>
        </div>
    </header>
    @if(session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->has('file'))<div class="rm-alert error" role="alert" data-import-error>{{ $errors->first('file') }}</div>@endif
    <section class="rb-kpis" aria-label="Ringkasan RKBU">
        <article><div><small>Total item usulan</small><b class="rb-kpi-icon">▱</b></div><strong>{{ number_format($totalItems) }} Item</strong><footer><span>Sumber Dana:</span><b>BLUD</b></footer></article>
        <article><div><small>Total nilai anggaran RKBU</small><b class="rb-kpi-icon">▣</b></div><strong class="blue rb-money">Rp {{ number_format((float) $totalValue, 0, ',', '.') }}</strong><footer><span>Status perhitungan:</span><b>Termasuk pajak sesuai data</b></footer></article>
        <article><div><small>Status approved</small><b class="rb-kpi-icon green">✓</b></div><strong class="green-text">{{ number_format($approvedCount) }} Item</strong><footer><span>Alur validasi:</span><b>Berjenjang sesuai workflow</b></footer></article>
        <article><div><small>Menunggu / revisi</small><b class="rb-kpi-icon amber">◷</b></div><strong class="amber-text">{{ number_format($pendingCount) }} Item</strong><footer><span>Tindak lanjut:</span><b>Periksa status tiap usulan</b></footer></article>
    </section>
    <section class="rb-table-panel">
        <header class="rb-table-heading"><div><h2>RKBU Barjas</h2><span>TA {{ session('tahun_anggaran', 'Aktif') }}{{ session('fase_tahun_anggaran') ? ' - ' . session('fase_tahun_anggaran') : '' }}</span></div><details class="rb-export"><summary>⇩ Ekspor &amp; Template <span>⌄</span></summary><div><a href="{{ route('rkbu.barjas.print', request()->query()) }}" target="_blank" rel="noopener">Cetak PDF sesuai filter</a><a href="{{ route('rkbu.barjas.excel', request()->query()) }}">Unduh Excel sesuai filter</a>@if($canImport)<a href="{{ route('rkbu.barjas.template') }}">Unduh Template CSV</a><button type="button" data-open-rkbu-import>Import Data</button>@endif</div></details></header>
        <form method="get" action="{{ route('rkbu.barjas.index') }}" class="rb-filter-form {{ auth()->user()->hasRole('Super Admin') ? 'has-user-filter' : '' }}">
            @if(request()->filled('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
            @if(request()->filled('per_page'))<input type="hidden" name="per_page" value="{{ request('per_page') }}">@endif
            <label><span>Sumber Dana</span><select name="sumber_dana_id" data-searchable><option value="">Semua Sumber Dana</option>@foreach($sumber_dana as $option)<option value="{{ $option->id_sumber_dana }}" @selected(($filters['sumber_dana_id'] ?? '') === $option->id_sumber_dana)>{{ $option->nama_sumber_dana }}</option>@endforeach</select></label>
            <label><span>Sub Kategori RKBU</span><select name="sub_kategori_rkbu_id" data-searchable><option value="">Semua Sub Kategori RKBU</option>@foreach($sub_kategori_rkbu as $option)<option value="{{ $option->id_sub_kategori_rkbu }}" @selected(($filters['sub_kategori_rkbu_id'] ?? '') === $option->id_sub_kategori_rkbu)>{{ $option->kode_sub_kategori_rkbu }} · {{ $option->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
            <label><span>Status Approval</span><select name="approval_status" data-searchable><option value="">Semua Status</option>@foreach($approval_statuses as $key => $label)<option value="{{ $key }}" @selected(($filters['approval_status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            @if(auth()->user()->hasRole('Super Admin'))<label><span>User Pengusul</span><select name="pengusul_id" data-searchable><option value="">Semua Pengusul</option>@foreach($pengusul_options as $pengusul)<option value="{{ $pengusul->id }}" @selected(($filters['pengusul_id'] ?? '') === $pengusul->id)>{{ $pengusul->nama }}</option>@endforeach</select></label>@endif
            <div class="rb-filter-actions">
                <button type="submit" class="rb-filter-button">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M7 12h10m-7 6h4"/></svg>
                    <span>Tampilkan Data</span>
                </button>
                <a class="rb-reset-button" href="{{ route('rkbu.barjas.index') }}">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                    <span>Reset</span>
                </a>
            </div>
        </form>
        <form method="get" action="{{ route('rkbu.barjas.index') }}" class="rb-search-form">
            @foreach(request()->except(['q','page']) as $key => $value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
            <label class="rb-per-page">Tampilkan <select name="per_page" onchange="this.form.submit()">@foreach([10,25,50] as $size)<option value="{{ $size }}" @selected((int) request('per_page', 10) === $size)>{{ $size }}</option>@endforeach</select> data</label>
            <div class="rb-search-box">
                <div class="rb-search-input-wrap">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    <input type="search" name="q" maxlength="100" value="{{ $search }}" placeholder="Cari nama barang, nomor RKBU, spesifikasi..." autocomplete="off" aria-label="Cari RKBU">
                    <a class="rb-search-clear" href="{{ route('rkbu.barjas.index', request()->except(['q', 'page'])) }}" title="Hapus pencarian" aria-label="Hapus pencarian" @if($search === '') hidden @endif>×</a>
                </div>
            </div>
        </form>
        <div class="rb-bulk-toolbar" data-bulk-toolbar hidden><span class="rb-selected-count" data-selected-count>0 dipilih</span><form id="bulkSubmitForm" method="post" action="{{ route('rkbu.barjas.bulk-submit') }}" data-rkbu-confirm data-confirm-title="Ajukan RKBU terpilih?" data-confirm-text="RKBU yang memenuhi aturan akan diteruskan ke workflow persetujuan.">@csrf<button type="submit" class="rb-bulk-submit" disabled>✓ Ajukan Terpilih</button></form><form id="bulkDeleteForm" method="post" action="{{ route('rkbu.barjas.bulk-delete') }}" data-rkbu-confirm data-confirm-title="Hapus RKBU terpilih?" data-confirm-text="Data terpilih yang masih dapat diubah akan dihapus permanen.">@csrf<button type="submit" class="rb-bulk-delete" disabled>♜ Hapus Terpilih</button></form><button type="button" class="rb-bulk-cancel" data-clear-selection>Batalkan pilihan</button></div>
        <div class="rb-table-scroll"><table class="rb-table"><thead><tr><th class="rb-check"><input class="rb-select-all" type="checkbox" aria-label="Pilih semua data yang dapat dihapus" @disabled(!$canManage)></th><th class="rb-number">No.</th><th>Detail komponen &amp; status validasi berjenjang</th><th>Pengusul &amp; waktu</th><th class="right">Jumlah volume</th><th class="right">Harga satuan</th><th class="right">Total anggaran</th><th class="right">Aksi</th></tr></thead><tbody>
        @forelse($rkbubarjas as $item)
            @php($rkbu = $item->rkbu)
            @php($canManageThisRkbu = $canManage && (bool) ($item->can_manage_current_position ?? false))
            @php($canBulkDelete = $canManageThisRkbu && in_array($rkbu->status ?? '', ['draft','revision','rejected'], true))
            @php($canBulkSubmit = $canManageThisRkbu && in_array($rkbu->status ?? '', ['draft','revision','rejected'], true))
            @php($confirmedShiftRequest = $item->confirmed_change_request_id ?? null)
            <tr><td class="rb-check"><input class="rb-row-check" type="checkbox" value="{{ $item->id }}" data-can-submit="{{ $canBulkSubmit ? '1' : '0' }}" aria-label="Pilih {{ $item->nama_barang }}" @disabled(!$canBulkDelete)></td><td class="rb-number">{{ ($rkbubarjas->firstItem() ?? 1) + $loop->index }}</td>
                <td class="rb-detail"><div class="rb-pills"><span class="rb-code">{{ $rkbu->subKategoriRkbu->kode_sub_kategori_rkbu ?? 'RKBU' }}</span><span class="rb-source">{{ $rkbu->sumberDana->nama_sumber_dana ?? 'BLUD' }}</span>@if($item->rating)<span class="rb-priority">{{ ['Tinggi' => 'Prioritas 1', 'Sedang' => 'Prioritas 2', 'Rendah' => 'Prioritas 3'][$item->rating] ?? $item->rating }}</span>@endif</div><strong>{{ $item->nama_barang }}</strong>@if($item->spesifikasi)<p>{{ \Illuminate\Support\Str::limit($item->spesifikasi, 110) }}</p>@endif<small>Subkategori: {{ $rkbu->subKategoriRkbu->kode_sub_kategori_rkbu ?? '' }} - {{ $rkbu->subKategoriRkbu->nama_sub_kategori_rkbu ?? '—' }}</small>
                    @php($approvalInstance = $rkbu->workflowInstance ?? $rkbu->workflowInstances->sortByDesc('created_at')->first())
                    @php($approvals = $approvalInstance?->approvals?->sortBy('created_at') ?? collect())
                    @if($approvals->isNotEmpty())<div class="rb-approval-chain">@foreach($approvals as $approval)<span class="{{ $approval->status === 'approved' ? 'done' : ($approval->status === 'rejected' ? 'rejected' : 'waiting') }}">{{ $approval->status === 'approved' ? '✓' : ($approval->status === 'rejected' ? '!' : '◷') }} {{ optional($approval->position)->nama_jabatan ?? optional(optional($approval->workflowStep)->position)->nama_jabatan ?? optional(optional($approval->workflowStep)->validatorRole)->nama_validator ?? 'Validasi' }} ({{ ucfirst($approval->status) }})</span>@endforeach</div>@else<span class="rb-stage {{ in_array($rkbu->status, ['draft','revision','rejected'], true) ? 'draft' : 'waiting' }}">{{ $approval_statuses[$rkbu->status ?? 'draft'] ?? ucfirst($rkbu->status ?? 'Draft') }}</span>@endif
                </td>
                <td class="rb-proposer"><b>{{ $rkbu->creator->nama ?? 'Pengusul' }}</b><small>Unit: {{ $rkbu->unit->nama_unit ?? '—' }}</small><time>{{ optional($rkbu->created_at)->format('Y-m-d H:i:s') }}</time></td>
                <td class="right rb-volume"><b>{{ number_format((float) $item->volume_1, 0, ',', '.') }} {{ $item->satuan_1 ?: 'Unit' }} × {{ number_format((float) ($item->volume_2 ?: 1), 0, ',', '.') }} {{ $item->satuan_2 ?: 'Tahun' }}</b><small class="rb-remaining-value">Sisa: {{ number_format((float) ($item->sisa_vol_rkbu ?? $item->jumlah_volume ?? 0), 0, ',', '.') }} {{ $item->satuan_1 ?: 'Unit' }} × {{ number_format((float) ($item->volume_2 ?: 1), 0, ',', '.') }} {{ $item->satuan_2 ?: 'Tahun' }}</small></td>
                <td class="right rb-price">Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}@if($item->ppn > 0)<small>PPN {{ number_format((float) $item->ppn, 0) }}%</small>@endif</td><td class="right rb-total">Rp {{ number_format((float) $item->total_anggaran, 0, ',', '.') }}<small class="rb-remaining-value">Sisa: Rp {{ number_format((float) ($item->sisa_anggaran_rkbu ?? $item->total_anggaran ?? 0), 0, ',', '.') }}</small></td>
                <td class="right rb-actions"><div class="rb-action-group"><a class="rb-action rb-action-view" href="{{ route('rkbu.barjas.show', $item->id) }}" data-rkbu-drawer="{{ route('rkbu.barjas.show', $item->id) }}" title="Detail RKBU" aria-label="Detail RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a>@if($canManageThisRkbu && $confirmedShiftRequest)<a class="rb-action rb-action-edit" href="{{ route('rkbu.barjas.edit', ['barja' => $item->id, 'change_request_id' => $confirmedShiftRequest]) }}" title="Kurangi/Edit RKBU sesuai permintaan yang dikonfirmasi" aria-label="Kurangi RKBU">✎</a>@elseif($canManageThisRkbu && in_array($rkbu->status ?? '', ['draft','revision','rejected'], true))<a class="rb-action rb-action-edit" href="{{ route('rkbu.barjas.edit', $item->id) }}" title="Edit RKBU" aria-label="Edit RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 16.5-.8 4.3 4.3-.8L20 7.5 16.5 4 4 16.5Z"/><path d="m14.8 5.7 3.5 3.5"/></svg></a><form method="post" action="{{ route('rkbu.barjas.destroy', $item->id) }}" data-rkbu-confirm data-confirm-title="Hapus RKBU?" data-confirm-text="Data yang dihapus tidak dapat dikembalikan.">@csrf @method('DELETE')<button class="rb-action rb-action-delete" type="submit" title="Hapus RKBU" aria-label="Hapus RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/></svg></button></form>@endif @if(!$confirmedShiftRequest && $canManageThisRkbu && in_array($rkbu->status ?? '', ['draft','revision','rejected'], true))<form method="post" action="{{ route('rkbu.barjas.submit', $item->id) }}" data-rkbu-confirm data-confirm-title="Ajukan RKBU?" data-confirm-text="RKBU diteruskan ke tahap validasi pada workflow aktif.">@csrf<button class="rb-action rb-action-submit" type="submit" title="Ajukan RKBU" aria-label="Ajukan RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7ZM22 2 11 13"/></svg></button></form>@endif</div></td>
            </tr>
        @empty<tr><td colspan="8" class="rb-empty">Tidak ada RKBU yang cocok dengan filter yang dipilih.</td></tr>@endforelse
        </tbody></table></div>
        <footer class="rb-table-footer"><span>Menampilkan {{ number_format($rkbubarjas->firstItem() ?? 0) }}–{{ number_format($rkbubarjas->lastItem() ?? 0) }} dari {{ number_format($rkbubarjas->total()) }} data</span>@if($rkbubarjas->lastPage() > 1)<nav class="rb-pagination" aria-label="Navigasi halaman"><a class="{{ $rkbubarjas->onFirstPage() ? 'disabled' : '' }}" href="{{ $rkbubarjas->previousPageUrl() ?? '#' }}" @if($rkbubarjas->onFirstPage()) aria-disabled="true" tabindex="-1" @endif>Sebelumnya</a>@if($pageStart > 1)<a href="{{ $rkbubarjas->url(1) }}">1</a>@if($pageStart > 2)<span class="ellipsis">…</span>@endif @endif @for($page = $pageStart; $page <= $pageEnd; $page++)<a href="{{ $rkbubarjas->url($page) }}" @if($page === $rkbubarjas->currentPage()) class="current" aria-current="page" @endif>{{ $page }}</a>@endfor @if($pageEnd < $rkbubarjas->lastPage())@if($pageEnd < $rkbubarjas->lastPage() - 1)<span class="ellipsis">…</span>@endif<a href="{{ $rkbubarjas->url($rkbubarjas->lastPage()) }}">{{ $rkbubarjas->lastPage() }}</a>@endif<a class="{{ $rkbubarjas->hasMorePages() ? '' : 'disabled' }}" href="{{ $rkbubarjas->nextPageUrl() ?? '#' }}" @unless($rkbubarjas->hasMorePages()) aria-disabled="true" tabindex="-1" @endunless>Berikutnya</a></nav>@endif</footer>
    </section>
</main>
@if($canImport)<dialog class="rb-import-dialog" id="rkbuImportDialog" aria-labelledby="rkbuImportTitle"><form method="post" action="{{ route('rkbu.barjas.import') }}" enctype="multipart/form-data" data-rkbu-confirm data-confirm-title="Mulai impor RKBU?" data-confirm-text="File akan divalidasi sebelum data disimpan sebagai draft.">@csrf<header><div><small>IMPOR DATA RKBU BARJAS</small><h2 id="rkbuImportTitle">Import dari Template</h2></div><button type="button" data-close-rkbu-import aria-label="Tutup">×</button></header><p>Gunakan template CSV Barjas. Kolom header harus tetap sama. Sistem memeriksa seluruh baris sebelum menyimpan data sebagai draft.</p><a class="rb-template-download" href="{{ route('rkbu.barjas.template') }}">⇩ Unduh Template RKBU Barjas (CSV)</a><label class="rb-import-file"><span>Pilih file CSV atau Excel <b>*</b></span><input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required><small>Maksimum 10 MB. Format yang diterima: CSV, TXT, XLSX, XLS.</small><strong data-import-filename>Belum ada file dipilih</strong></label><footer><button type="button" class="rb-import-cancel" data-close-rkbu-import>Batal</button><button type="submit" class="rb-import-submit">Import Data</button></footer></form></dialog>@endif
<aside class="rm-drawer" id="rkbuDrawer" aria-hidden="true"><header><strong>Detail RKBU Barjas</strong><button type="button" data-rm-close aria-label="Tutup">×</button></header><iframe title="Detail RKBU Barjas" src="about:blank"></iframe></aside><div class="rm-shade" data-rm-close></div>
@endsection
@push('scripts')<script src="{{ asset('js/rkbu-management.js') }}?v=20261213-1" defer></script>@endpush
