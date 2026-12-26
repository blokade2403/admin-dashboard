@extends('layouts.admin')
@section('title', $config['title'])
@section('breadcrumb', 'Perencanaan / ' . $config['title'])
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}?v=20261213-1">
    <link rel="stylesheet" href="{{ asset('css/rkbu-visible-total.css') }}?v=20261226-1">
    @if (is_file(public_path('css/rkbu-modules.css')))
        <link rel="stylesheet" href="{{ asset('css/rkbu-modules.css') }}?v=20261212-4">
    @else
        <style>{!! file_get_contents(resource_path('css/rkbu-modules.css')) !!}</style>
    @endif
@endpush
@section('content')
    @php
        $route = 'rkbu.' . $config['route'];
        $isPegawai = $config['model'] === \App\Models\Rkbu\RkbuDetailPegawai::class;
        $supportsBulkSubmit = in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true);
        $importModules = ['persediaan', 'modal_kantor', 'modal_alkes', 'pegawai'];
        $importUser = auth()->user();
        $canImport = in_array($config['route'], $importModules, true) && $importUser && (
            $importUser->roles->contains(fn ($role) => in_array(strtolower(trim($role->nama_role)), ['administrator', 'super admin'], true))
            || ($importUser->status_edit === 'aktif' && $importUser->roles->contains('nama_role', 'Operator'))
        );
        $templateRoute = $route . '.template';
        $importRoute = $route . '.import';
        $approvedCount = $records->getCollection()->filter(fn ($item) => ($item->rkbu?->status ?? '') === 'approved')->count();
        $waitingCount = $records->getCollection()->filter(fn ($item) => !in_array($item->rkbu?->status ?? 'draft', ['approved', 'draft', 'rejected'], true))->count();
        $pageStart = max(1, $records->currentPage() - 2);
        $pageEnd = min($records->lastPage(), $records->currentPage() + 2);
    @endphp
    <main class="rkbu-management rb-page rb-module-index">
        <nav class="rb-tabs" aria-label="Navigasi RKBU">
            <a class="is-current" href="{{ route($route . '.index') }}">Daftar {{ $config['title'] }}</a>
            <a href="{{ route($route . '.create') }}">+ Tambah Data RKBU</a>
        </nav>
        <header class="rb-hero">
            <div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 4h14v16H5zM9 8h6M9 12h6M9 16h3"/><path d="M8 2v4m8-4v4"/></svg></div>
            <div class="rb-hero-copy"><div><h1>Halaman {{ $config['title'] }}</h1><span class="rb-tag">Perencanaan Kebutuhan BLUD</span></div><p>Kelola rencana kebutuhan unit, pantau validasi berjenjang, dan tindak lanjuti sesuai workflow yang berlaku.</p></div>
            <div class="rb-hero-actions">
                @if(auth()->user()->hasRole('Operator') && auth()->user()->status_edit === 'aktif')<a class="rm-secondary" href="{{ route('rkbu.change-requests.create', ['module' => $config['route']]) }}">Ajukan Penambahan / Pergeseran</a>@endif
                <a class="rm-primary rb-add-cta" href="{{ route($route . '.create') }}">
                    <span class="rb-cta-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg></span>
                    <span>Tambah Data</span>
                </a>
            </div>
        </header>
        @if (session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rm-alert error" role="alert" @if($errors->has('file')) data-import-error @endif>{{ $errors->has('file') ? $errors->first('file') : 'Data belum valid. Periksa kembali isian Anda.' }}</div>@endif

        <section class="rb-kpis" aria-label="Ringkasan RKBU">
            <article><div><small>Total item usulan</small><b class="rb-kpi-icon">▱</b></div><strong>{{ number_format((int) $records->total(), 0, ',', '.') }} Item</strong><footer><span>Modul:</span><b>{{ $config['title'] }}</b></footer></article>
            <article><div><small>Total nilai anggaran RKBU</small><b class="rb-kpi-icon">▣</b></div><strong class="blue rb-money">Rp {{ number_format((float) ($totalValue ?? $records->getCollection()->sum('total_anggaran')), 0, ',', '.') }}</strong><footer><span>Status perhitungan:</span><b>Termasuk pajak sesuai data</b></footer></article>
            <article><div><small>Status approved</small><b class="rb-kpi-icon green">✓</b></div><strong class="green-text">{{ number_format($approvedCount, 0, ',', '.') }} Item</strong><footer><span>Alur validasi:</span><b>Berjenjang sesuai workflow</b></footer></article>
            <article><div><small>Menunggu / revisi</small><b class="rb-kpi-icon amber">◷</b></div><strong class="amber-text">{{ number_format($waitingCount, 0, ',', '.') }} Item</strong><footer><span>Tindak lanjut:</span><b>Periksa status tiap usulan</b></footer></article>
        </section>

        <section class="rb-table-panel">
            <header class="rb-table-heading"><div><h2>{{ $config['title'] }}</h2><span>TA {{ session('tahun_anggaran', 'Aktif') }}{{ session('fase_tahun_anggaran') ? ' - ' . session('fase_tahun_anggaran') : '' }}</span></div><div class="rb-table-tools"><div class="rb-visible-total" aria-live="polite"><span>Total tampil</span><strong>Rp {{ number_format((float) $totalValue, 0, ',', '.') }}</strong><small>{{ number_format((int) $records->total(), 0, ',', '.') }} data sesuai filter</small></div>@if($canImport || in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true))<details class="rb-export"><summary>⇩ Ekspor &amp; Template <span>⌄</span></summary><div>@unless($isPegawai)<a href="{{ route($route . '.print', request()->query()) }}" target="_blank" rel="noopener">Cetak PDF sesuai filter</a><a href="{{ route($route . '.excel', request()->query()) }}">Unduh Excel sesuai filter</a>@endunless @if($canImport)<a href="{{ route($templateRoute) }}">Unduh Template CSV</a><button type="button" data-open-rkbu-import>Import Data</button>@endif</div></details>@endif</div></header>
            <form method="get" action="{{ route($route . '.index') }}" class="rb-filter-form {{ in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true) && auth()->user()->hasRole('Super Admin') ? 'has-user-filter' : '' }}">
                @if (request()->filled('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                @if (request()->filled('per_page'))<input type="hidden" name="per_page" value="{{ request('per_page') }}">@endif
                <label><span>Sub Kategori RKBU</span><select name="sub_kategori_rkbu_id" data-searchable><option value="">Semua Sub Kategori</option>@foreach ($subcategories as $subcategory)<option value="{{ $subcategory->id_sub_kategori_rkbu }}" @selected($selectedSubcategory === $subcategory->id_sub_kategori_rkbu)>{{ $subcategory->kode_sub_kategori_rkbu ?? '' }} {{ $subcategory->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
                <label><span>Sumber Dana</span><select name="sumber_dana_id" data-searchable><option value="">Semua Sumber Dana</option>@foreach ($sumberDanaOptions as $source)<option value="{{ $source->id_sumber_dana }}" @selected(($filters['sumber_dana_id'] ?? '') === $source->id_sumber_dana)>{{ $source->nama_sumber_dana }}</option>@endforeach</select></label>
                <label><span>Status Approval</span><select name="approval_status" data-searchable><option value="">Semua Status</option>@foreach (\App\Support\Rkbu\RkbuListFilters::APPROVAL_STATUSES as $key => $label)<option value="{{ $key }}" @selected(request('approval_status') === $key)>{{ $label }}</option>@endforeach</select></label>
                @if (in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true) && auth()->user()->hasRole('Super Admin'))<label><span>User Pengusul</span><select name="pengusul_id" data-searchable><option value="">Semua Pengusul</option>@foreach($pengusulOptions as $pengusul)<option value="{{ $pengusul->id }}" @selected(($filters['pengusul_id'] ?? '') === $pengusul->id)>{{ $pengusul->nama }}</option>@endforeach</select></label>@endif
                <div class="rb-filter-actions">
                    <button type="submit" class="rb-filter-button">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M7 12h10m-7 6h4"/></svg>
                        <span>Tampilkan Data</span>
                    </button>
                    <a class="rb-reset-button" href="{{ route($route . '.index') }}">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                        <span>Reset</span>
                    </a>
                </div>
            </form>
            <form method="get" action="{{ route($route . '.index') }}" class="rb-search-form">
                @foreach (request()->except(['q', 'per_page', 'page']) as $key => $value)@if (is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endif @endforeach
                <label class="rb-per-page">Tampilkan <select name="per_page" onchange="this.form.submit()">@foreach ([15, 25, 50] as $size)<option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }}</option>@endforeach</select> data</label>
                <div class="rb-search-box">
                    <div class="rb-search-input-wrap">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="{{ $isPegawai ? 'Cari nama pegawai, nomor RKBU, pengusul...' : 'Cari nama barang, nomor RKBU, spesifikasi...' }}" autocomplete="off" aria-label="Cari data RKBU">
                        <a class="rb-search-clear" href="{{ route($route . '.index', request()->except(['q', 'page'])) }}" title="Hapus pencarian" aria-label="Hapus pencarian" @if(!request()->filled('q')) hidden @endif>×</a>
                    </div>
                </div>
            </form>
            @if ($supportsBulkSubmit)
                <div class="rb-bulk-toolbar" data-bulk-toolbar hidden><span class="rb-selected-count" data-selected-count>0 dipilih</span><form id="bulkSubmitForm" method="post" action="{{ route($route . '.bulk-submit') }}" data-rkbu-confirm data-confirm-title="Ajukan RKBU terpilih?" data-confirm-text="RKBU yang memenuhi syarat akan diteruskan ke workflow persetujuan.">@csrf<button type="submit" class="rb-bulk-submit" disabled>✓ Ajukan Terpilih</button></form><button type="button" class="rb-bulk-cancel" data-clear-selection>Batalkan pilihan</button></div>
            @endif
            <div class="rb-table-scroll"><table class="rb-table">
                <thead><tr>@if ($supportsBulkSubmit)<th class="rb-check"><input class="rb-select-all" type="checkbox" aria-label="Pilih seluruh RKBU yang dapat diajukan"></th>@endif<th class="rb-number">No.</th><th>Detail komponen &amp; status validasi berjenjang</th><th>Pengusul &amp; unit</th><th class="right">Jumlah volume</th><th class="right">Harga satuan</th><th class="right">Total anggaran</th><th>Status</th><th class="right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($records as $record)
                        @php($rkbu = $record->rkbu)
                        @php($itemName = $record->{$isPegawai ? 'nama_pegawai' : 'nama_barang'} ?? 'Kebutuhan RKBU')
                        @php($editableStatus = in_array($rkbu->status ?? '', ['draft', 'revision', 'rejected'], true))
                        @php($canManageThisRkbu = (bool) ($record->can_manage_current_position ?? false))
                        @php($confirmedShiftRequest = $record->confirmed_change_request_id ?? null)
                        @php($canEdit = $editableStatus && $canManageThisRkbu && !$confirmedShiftRequest)
                        <tr>
                            @if ($supportsBulkSubmit)
                                @php($canBulkSubmit = $editableStatus && $canManageThisRkbu)
                                <td class="rb-check"><input class="rb-row-check" type="checkbox" value="{{ $record->id }}" data-can-submit="{{ $canBulkSubmit ? '1' : '0' }}" aria-label="Pilih {{ $itemName }}" @disabled(!$canBulkSubmit)></td>
                            @endif
                            <td class="rb-number">{{ ($records->firstItem() ?? 1) + $loop->index }}</td>
                            <td class="rb-detail"><div class="rb-pills"><span class="rb-code">{{ $rkbu->subKategoriRkbu->kode_sub_kategori_rkbu ?? 'RKBU' }}</span><span class="rb-source">{{ $rkbu->sumberDana->nama_sumber_dana ?? 'BLUD' }}</span>@if ($record->rating)<span class="rb-priority">{{ ['Tinggi' => 'Prioritas 1', 'Sedang' => 'Prioritas 2', 'Rendah' => 'Prioritas 3'][$record->rating] ?? $record->rating }}</span>@endif</div><strong>{{ $itemName }}</strong>@if ($record->spesifikasi)<p>{{ \Illuminate\Support\Str::limit($record->spesifikasi, 120) }}</p>@endif<small>Subkategori: {{ $rkbu->subKategoriRkbu->kode_sub_kategori_rkbu ?? '' }} {{ $rkbu->subKategoriRkbu->nama_sub_kategori_rkbu ?? '—' }}</small></td>
                            <td class="rb-proposer"><b>{{ $rkbu->creator->nama ?? 'Pengusul' }}</b><small>Unit: {{ $rkbu->unit->nama_unit ?? '—' }}</small><time>{{ optional($rkbu->created_at)->format('Y-m-d H:i') }}</time></td>
                            <td class="right rb-volume"><b>{{ number_format((float) ($record->volume_1 ?? $record->jumlah_volume ?? 0), 0, ',', '.') }} {{ $record->satuan_1 ?? '' }} × {{ number_format((float) ($record->volume_2 ?? 1), 0, ',', '.') }} {{ $record->satuan_2 ?? '' }}</b><small class="rb-remaining-value">Sisa: {{ number_format((float) ($record->sisa_vol_rkbu ?? $record->jumlah_volume ?? 0), 0, ',', '.') }} {{ $record->satuan_1 ?? '' }}</small></td>
                            <td class="right rb-price">Rp {{ number_format((float) ($record->harga_satuan ?? 0), 0, ',', '.') }}@if (($record->ppn ?? 0) > 0)<small>PPN {{ number_format((float) $record->ppn, 0) }}%</small>@endif</td>
                            <td class="right rb-total">Rp {{ number_format((float) ($record->total_anggaran ?? 0), 0, ',', '.') }}<small class="rb-remaining-value">Sisa: Rp {{ number_format((float) ($record->sisa_anggaran_rkbu ?? $record->total_anggaran ?? 0), 0, ',', '.') }}</small></td>
                            <td><span class="rb-stage {{ ($rkbu->status ?? 'draft') === 'approved' ? 'done' : (in_array($rkbu->status ?? '', ['draft', 'revision', 'rejected'], true) ? 'draft' : 'waiting') }}">{{ \App\Support\Rkbu\RkbuListFilters::APPROVAL_STATUSES[$rkbu->status ?? 'draft'] ?? ucfirst($rkbu->status ?? 'Draft') }}</span></td>
                            <td class="right rb-actions"><div class="rb-action-group">
                                <a class="rb-action rb-action-view" href="{{ route($route . '.show', $record->id) }}" data-rkbu-drawer="{{ route($route . '.show', $record->id) }}" title="Detail RKBU" aria-label="Detail RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg></a>
                                @if (in_array($config['route'], ['modal_kantor', 'modal_alkes'], true))
                                    <a class="rb-action rb-action-analysis" href="{{ route($route . '.analysis-preview', $record->id) }}" data-rkbu-drawer="{{ route($route . '.analysis-preview', $record->id) }}" title="Preview analisis kebutuhan" aria-label="Preview analisis kebutuhan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6m-6 4h6"/></svg></a>
                                    <a class="rb-action rb-action-download" href="{{ route($route . '.analysis-download', $record->id) }}" title="Unduh analisis kebutuhan dalam format Word" aria-label="Unduh analisis kebutuhan dalam format Word"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4"/></svg></a>
                                @endif
                                @if ($confirmedShiftRequest && auth()->user()->hasRole('Operator') && auth()->user()->status_edit === 'aktif')<a class="rb-action rb-action-edit" href="{{ route($route . '.edit', ['id' => $record->id, 'change_request_id' => $confirmedShiftRequest]) }}" title="Kurangi/Edit RKBU sesuai permintaan yang dikonfirmasi" aria-label="Kurangi RKBU">✎</a>@endif
                                @if ($canEdit)<a class="rb-action rb-action-edit" href="{{ route($route . '.edit', $record->id) }}" title="Edit RKBU" aria-label="Edit RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 16.5-.8 4.3 4.3-.8L20 7.5 16.5 4 4 16.5Z"/><path d="m14.8 5.7 3.5 3.5"/></svg></a>
                                    <form method="post" action="{{ route($route . '.destroy', $record->id) }}" data-rkbu-confirm data-confirm-title="Hapus RKBU?" data-confirm-text="Data yang dihapus tidak dapat dikembalikan.">@csrf @method('DELETE')<button class="rb-action rb-action-delete" type="submit" title="Hapus RKBU" aria-label="Hapus RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg></button></form>
                                @endif
                                @if ($editableStatus && $canManageThisRkbu && !$confirmedShiftRequest)<form method="post" action="{{ route($route . '.submit', $record->id) }}" data-rkbu-confirm data-confirm-title="Ajukan RKBU?" data-confirm-text="RKBU akan diteruskan ke tahapan persetujuan sesuai workflow aktif.">@csrf<button class="rb-action rb-action-submit" type="submit" title="Ajukan RKBU" aria-label="Ajukan RKBU"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h13M12 5l7 7-7 7"/></svg></button></form>@endif
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $supportsBulkSubmit ? 9 : 8 }}"><div class="rm-empty">Belum ada data RKBU yang sesuai filter.</div></td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <footer class="rb-table-footer"><span>Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ number_format((int) $records->total(), 0, ',', '.') }} data</span>
                <nav class="rb-pagination" aria-label="Navigasi halaman">
                    <a class="{{ $records->onFirstPage() ? 'disabled' : '' }}" href="{{ $records->previousPageUrl() ?? '#' }}" aria-label="Halaman sebelumnya">Sebelumnya</a>
                    @for ($page = $pageStart; $page <= $pageEnd; $page++)<a class="{{ $page === $records->currentPage() ? 'current' : '' }}" href="{{ $records->url($page) }}" aria-current="{{ $page === $records->currentPage() ? 'page' : 'false' }}">{{ $page }}</a>@endfor
                    <a class="{{ $records->hasMorePages() ? '' : 'disabled' }}" href="{{ $records->nextPageUrl() ?? '#' }}" aria-label="Halaman berikutnya">Berikutnya</a>
                </nav>
            </footer>
        </section>
    </main>
    @if($canImport)<dialog class="rb-import-dialog" id="rkbuImportDialog" aria-labelledby="rkbuImportTitle"><form method="post" action="{{ route($importRoute) }}" enctype="multipart/form-data" data-rkbu-confirm data-confirm-title="Mulai impor RKBU?" data-confirm-text="File akan divalidasi sebelum data disimpan sebagai draft.">@csrf<header><div><small>IMPOR DATA {{ strtoupper($config['title']) }}</small><h2 id="rkbuImportTitle">Import dari Template</h2></div><button type="button" data-close-rkbu-import aria-label="Tutup">×</button></header><p>Gunakan template CSV {{ $config['title'] }}. Kolom header harus tetap sama. Sistem memeriksa seluruh baris sebelum menyimpan data sebagai draft.</p><a class="rb-template-download" href="{{ route($templateRoute) }}">⇩ Unduh Template {{ $config['title'] }} (CSV)</a><label class="rb-import-file"><span>Pilih file CSV atau Excel <b>*</b></span><input type="file" name="file" accept=".csv,.txt,.xlsx,.xls" required><small>Maksimum 10 MB. Format yang diterima: CSV, TXT, XLSX, XLS.</small><strong data-import-filename>Belum ada file dipilih</strong></label><footer><button type="button" class="rb-import-cancel" data-close-rkbu-import>Batal</button><button type="submit" class="rb-import-submit">Import Data</button></footer></form></dialog>@endif
    <aside class="rm-drawer" id="rkbuDrawer" aria-hidden="true"><header><strong>Detail RKBU</strong><button type="button" data-rm-close aria-label="Tutup">×</button></header><iframe title="Detail RKBU" src="about:blank"></iframe></aside>
    <div class="rm-shade" data-rm-close></div>
@endsection
@push('scripts')@if(in_array($config['route'], ['persediaan', 'modal_kantor', 'modal_alkes'], true))<script src="{{ asset('js/rkbu-form.js') }}?v=20261213-1" defer></script>@endif<script src="{{ asset('js/rkbu-management.js') }}?v=20261213-1" defer></script>@endpush
