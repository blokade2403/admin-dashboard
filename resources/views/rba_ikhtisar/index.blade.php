@extends('layouts.admin')
@section('title', 'Ikhtisar RBA')
@section('breadcrumb', 'Pelaporan / Ikhtisar RBA')
@section('content')
@php
    $sectionLabels = [
        'pendapatan' => 'Pendapatan', 'belanja_operasi' => 'Belanja Operasi', 'belanja_modal' => 'Belanja Modal',
        'penerimaan_pembiayaan' => 'Penerimaan Pembiayaan', 'pengeluaran_pembiayaan' => 'Pengeluaran Pembiayaan',
        'ringkasan' => 'Ringkasan',
    ];
    $displayRows = collect($reportRows);
    $rowCount = $displayRows->count();
    $unmappedCount = $unmappedCount ?? 0;
    $zeroCount = $displayRows->filter(fn ($row) => (float) $row['jumlah'] <= 0)->count();
@endphp
<div class="rba-page">
    <header class="rba-hero"><div class="rba-hero-main"><div><span class="rba-eyebrow">LAPORAN PERENCANAAN</span><h1>Ikhtisar RBA</h1><p>Ringkasan target anggaran berdasarkan sumber dana dan realisasi tahun sebelumnya.</p></div></div>
        <div class="rba-hero-actions"><form method="get" action="{{ route('rba-ikhtisar.index') }}" class="rba-year-filters"><label>Tahun anggaran<select name="tahun_anggaran_id" onchange="this.form.submit()">@foreach($years as $option)<option value="{{ $option->id }}" @selected($yearId === $option->id)>{{ $option->nama_tahun_anggaran }}</option>@endforeach</select></label><label>Realisasi tahun<select name="realisasi_tahun_anggaran_id" onchange="this.form.submit()"><option value="">Tanpa pembanding</option>@foreach($years as $option)<option value="{{ $option->id }}" @selected($realizationYearId === $option->id)>{{ $option->nama_tahun_anggaran }}</option>@endforeach</select></label></form><button class="rba-secondary" type="button" id="exportRba"><svg><use href="#icon-file-spreadsheet"/></svg>Ekspor Excel</button><button class="rba-print" type="button" onclick="window.print()"><svg><use href="#icon-receipt"/></svg>Cetak</button></div>
    </header>
    @if(session('success'))<div class="rba-alert success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rba-alert error">{{ $errors->first() }}</div>@endif
    <section class="rba-metrics"><article><span>BARIS IKHTISAR AKTIF</span><strong>{{ number_format($rowCount) }}</strong><small>● Struktur laporan RBA</small><i><svg><use href="#icon-list-check"/></svg></i></article><article><span>TAHUN ANGGARAN</span><strong>{{ $year?->nama_tahun_anggaran ?? '—' }}</strong><small>● {{ $year?->fase?->nama_fase ?? 'Penetapan' }}</small><i class="violet"><svg><use href="#icon-calendar"/></svg></i></article><article class="warning"><span>BARIS BELUM ADA USULAN</span><strong class="amber">{{ number_format($zeroCount) }}</strong><small>Baris bernilai Rp 0 perlu ditinjau <b>{{ $rowCount ? round($zeroCount / $rowCount * 100) : 0 }}%</b></small><div class="rba-progress"><i style="width:{{ $rowCount ? min(100, $zeroCount / $rowCount * 100) : 0 }}%"></i></div><i class="amber-icon"><svg><use href="#icon-shield"/></svg></i></article></section>
    <section class="rba-table-card"><header class="rba-table-heading"><div><h2>Ikhtisar Pendapatan dan Belanja</h2><p>Klik baris mana saja untuk melihat rincian alokasi, sumber dana, dan catatan evaluasi.</p></div>@if($canManage)<div class="rba-heading-actions"><a class="rba-secondary" href="{{ route('rba-ikhtisar.mappings') }}"><svg><use href="#icon-sliders"/></svg>Pemetaan RBA</a><button class="rba-primary" type="button" id="addRbaItem"><svg><use href="#icon-plus"/></svg>Tambah baris</button></div>@endif</header>
        <div class="rba-toolbar"><div class="rba-tabs"><button class="active" data-rba-section="all">Semua</button><button data-rba-section="pendapatan">Pendapatan</button><button data-rba-section="belanja">Belanja</button></div><label class="rba-search"><svg><use href="#icon-search"/></svg><input type="search" id="rbaSearch" placeholder="Cari kode atau uraian ikhtisar..."></label><label class="rba-check"><input id="hideZero" type="checkbox"> Sembunyikan Rp 0</label><label class="rba-check"><input id="compactRows" type="checkbox"> Tampilan Ringkas</label><button class="rba-secondary" id="toggleRows" type="button">⌃ &nbsp; Tutup Semua</button></div>
        <div class="rba-table-wrap"><table class="rba-table"><thead><tr><th rowspan="2" colspan="2">KODE &amp; URAIAN IKHTISAR</th><th colspan="3" class="group-target">TARGET ANGGARAN</th><th colspan="3" class="group-realization">REALISASI</th><th colspan="2" class="group-evaluation">EVALUASI</th>@if($canManage)<th rowspan="2">AKSI</th>@endif</tr><tr><th class="numeric">BLUD</th><th class="numeric">NON BLUD</th><th class="numeric">JUMLAH</th><th class="numeric">BLUD</th><th class="numeric">NON BLUD</th><th class="numeric">TOTAL</th><th class="numeric">SELISIH</th><th class="numeric">% SELISIH</th></tr></thead><tbody>
            @forelse($reportRows as $reportRow)
                @php
                    $item = $reportRow['item'];
                    $isHeader = $item->jenis_baris === 'header';
                    $isTotal = $item->jenis_baris === 'total';
                    $itemValues = $reportRow['values'];
                    $typeLabel = $sectionLabels[$item->section] ?? $item->section;
                @endphp
                <tr class="{{ $isHeader ? 'section-row' : ($isTotal ? 'total-row' : '') }}" data-section="{{ $item->section }}" data-level="{{ (int) $item->level }}" data-kind="{{ $item->jenis_baris }}" data-amount="{{ $reportRow['jumlah'] }}">
                    @if($isHeader)
                        <td colspan="10" class="rba-section-title">{{ $item->kode_ikhtisar ? $item->kode_ikhtisar . ' · ' : '' }}{{ $item->nama_ikhtisar }}</td>
                    @else
                        <td class="rba-code">{{ $item->kode_ikhtisar ?: '—' }}</td>
                        <td class="rba-name" style="--item-level:{{ min(4, (int) $item->level) }}"><strong>{{ $item->nama_ikhtisar }}</strong><small>{{ $typeLabel }}</small></td>
                        <td class="numeric">Rp {{ number_format($itemValues['BLUD'], 0, ',', '.') }}</td><td class="numeric">Rp {{ number_format($itemValues['Non BLUD'], 0, ',', '.') }}</td>
                        <td class="numeric rba-planned">Rp {{ number_format($reportRow['jumlah'], 0, ',', '.') }}</td>
                        <td class="numeric">Rp {{ number_format($itemValues['realisasi_BLUD'], 0, ',', '.') }}</td><td class="numeric">Rp {{ number_format($itemValues['realisasi_Non BLUD'], 0, ',', '.') }}</td>
                        <td class="numeric">Rp {{ number_format($reportRow['realisasi'], 0, ',', '.') }}</td><td class="numeric {{ $reportRow['selisih'] >= 0 ? 'positive' : 'negative' }}">Rp {{ number_format($reportRow['selisih'], 0, ',', '.') }}</td>
                        <td class="numeric">{{ $reportRow['persentase'] !== null ? number_format($reportRow['persentase'], 1, ',', '.') . '%' : '—' }}</td>
                    @endif
                    @if($canManage)<td class="rba-actions"><div class="rba-row-actions">
                        @if($item->jenis_baris === 'detail' && $item->section !== 'ringkasan')<a href="{{ route('rba-ikhtisar.mapping.edit', $item) }}" title="Pemetaan dan realisasi" aria-label="Pemetaan dan realisasi"><svg><use href="#icon-sliders"/></svg></a>@endif
                        <button type="button" class="edit-rba-item" title="Edit baris" aria-label="Edit baris" data-id="{{ $item->id }}" data-section="{{ $item->section }}" data-order="{{ $item->urutan }}" data-code="{{ $item->kode_ikhtisar }}" data-name="{{ $item->nama_ikhtisar }}" data-kind="{{ $item->jenis_baris }}" data-level="{{ $item->level }}"><svg><use href="#icon-edit"/></svg></button>
                        <form method="post" action="{{ route('rba-ikhtisar.items.destroy', $item) }}" onsubmit="return confirm('Nonaktifkan baris ini? Pemetaan dan histori realisasi akan tetap disimpan.')">@csrf @method('DELETE')<button type="submit" title="Nonaktifkan baris" aria-label="Nonaktifkan baris"><svg><use href="#icon-trash"/></svg></button></form>
                    </div></td>@endif
                </tr>
            @empty<tr><td colspan="{{ $canManage ? 11 : 10 }}" class="rba-empty">Belum ada baris Ikhtisar RBA aktif.</td></tr>@endforelse
        </tbody></table></div>
        <footer class="rba-table-footer"><span>Data anggaran {{ $year?->nama_tahun_anggaran ?? 'belum dipilih' }}@if($realizationYear) · Pembanding realisasi {{ $realizationYear->nama_tahun_anggaran }}@endif</span><small>Pagu mengikuti pemetaan RBA; realisasi dapat dikelola melalui menu pemetaan.</small></footer>
    </section>
</div>

@if($canManage)
<div class="rba-modal-backdrop" id="rbaItemModal" @if($errors->any()) data-reopen="1" @else hidden @endif><form class="rba-item-modal" id="rbaItemForm" method="post" action="{{ route('rba-ikhtisar.items.store') }}" data-update-template="{{ route('rba-ikhtisar.items.update', ['item' => '__ID__']) }}"><header><span class="rba-modal-icon"><svg><use href="#icon-list-check"/></svg></span><div><h2 id="rbaModalTitle">Tambah baris Ikhtisar</h2><p>Atur informasi dan posisi baris di laporan.</p></div><button type="button" data-close-rba-modal aria-label="Tutup">×</button></header>@csrf<div id="rbaItemMethod"></div><input type="hidden" name="editing_item_id" id="editingRbaItemId" value="{{ old('editing_item_id') }}"><div class="rba-modal-fields"><label>Bagian *<select name="section" required>@foreach($sectionLabels as $key => $label)<option value="{{ $key }}" @selected(old('section') === $key)>{{ $label }}</option>@endforeach</select></label><label>Jenis baris *<select name="jenis_baris" required><option value="detail" @selected(old('jenis_baris', 'detail') === 'detail')>Detail</option><option value="header" @selected(old('jenis_baris') === 'header')>Header bagian</option><option value="total" @selected(old('jenis_baris') === 'total')>Baris total</option></select></label><label>Kode<input name="kode_ikhtisar" maxlength="50" value="{{ old('kode_ikhtisar') }}" placeholder="Opsional"></label><label>Urutan *<input type="number" name="urutan" min="0" max="65535" required value="{{ old('urutan') }}"></label><label class="wide">Nama uraian *<input name="nama_ikhtisar" maxlength="500" required value="{{ old('nama_ikhtisar') }}"></label><label>Level indentasi<input type="number" name="level" min="0" max="255" value="{{ old('level', 0) }}"></label></div><footer><button type="button" class="rba-secondary" data-close-rba-modal>Batal</button><button type="submit" class="rba-primary"><svg><use href="#icon-check"/></svg>Simpan baris</button></footer></form></div>
@endif
@endsection
@push('styles')
    @if (is_file(public_path('css/rba-ikhtisar.css')))
        <link rel="stylesheet" href="{{ asset('css/rba-ikhtisar.css') }}?v=20261218-1">
    @else
        <style>{!! file_get_contents(resource_path('css/rba-ikhtisar.css')) !!}</style>
    @endif
@endpush
@push('scripts')
    @if (is_file(public_path('js/rba-ikhtisar.js')))
        <script src="{{ asset('js/rba-ikhtisar.js') }}?v=20261218-1" defer></script>
    @endif
@endpush
