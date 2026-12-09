@extends('layouts.admin')

@section('title', 'Detail Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja / Detail')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <style>
        .ub-detail-page{max-width:1380px;margin:0 auto}
        .ub-detail-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(300px,330px);gap:20px;align-items:start}
        .ub-detail-grid>.rb-summary{position:sticky;top:20px;min-width:0;align-self:start}
        .ub-detail-grid>.rb-form-main{display:grid;grid-template-columns:minmax(0,1fr);min-width:0;max-width:100%}
        .ub-detail-grid>.rb-form-main>*{min-width:0;max-width:100%}
        .ub-detail-grid .rb-table-scroll{width:100%;max-width:100%;min-width:0;overflow-x:auto}
        .ub-panel{padding:22px}
        .ub-meta-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-top:16px}
        .ub-meta{padding:14px;border:1px solid #e5ebf3;border-radius:12px;background:#f8fafc}
        .ub-meta small{display:block;color:#64748b;font-size:10px}
        .ub-meta b{display:block;margin-top:5px;color:#1e293b;font-size:13px}
        .ub-table{min-width:760px}
        .ub-table th{white-space:nowrap;background:#f7f9fc}
        .ub-table td{vertical-align:top}
        .ub-detail-table{min-width:1120px;table-layout:fixed}
        .ub-detail-table th{padding:14px 12px}
        .ub-detail-table td{padding:17px 12px;border-bottom-color:#e6edf5}
        .ub-detail-table tbody tr:hover{background:#fbfdff}
        .ub-detail-table .ub-col-item{width:440px}
        .ub-detail-table .ub-col-volume{width:125px}
        .ub-detail-table .ub-col-price{width:155px}
        .ub-detail-table .ub-col-tax{width:145px}
        .ub-detail-table .ub-col-total{width:145px}
        .ub-detail-table .ub-col-actions{width:85px}
        .ub-detail-table input[type=number]{box-sizing:border-box;width:100%;min-width:100px;padding:9px 10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#172a47;font-size:12px}
        .ub-detail-table textarea{display:block;box-sizing:border-box;width:100%;min-width:380px;height:104px;min-height:104px;margin-top:7px;padding:10px 11px;resize:vertical;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#25364f;font:12px/1.5 Inter,system-ui,sans-serif}
        .ub-item-title{display:block;color:#172a47;font-size:13px;font-weight:750}
        .ub-item-caption{display:block;margin-top:5px;color:#718096;font-size:10px}
        .ub-spec-label{display:block;margin-top:12px;color:#52647c;font-size:10px;font-weight:700}
        .ub-available-toolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:8px 0 14px}
        .ub-available-search{width:min(420px,100%);height:40px;padding:0 12px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#172a47;font-size:12px}
        .ub-available-count{color:#64748b;font-size:11px;white-space:nowrap}
        .ub-available-table{min-width:940px}
        .ub-available-table td{vertical-align:middle}
        .ub-available-table tr[hidden]{display:none}
        .ub-select-item{width:17px;height:17px;accent-color:#2563eb}
        .ub-available-name{display:block;color:#172a47;font-size:12px;font-weight:750}
        .ub-available-meta{display:block;margin-top:5px;color:#64748b;font-size:10px;line-height:1.5}
        .ub-available-spec{display:block;margin-top:4px;color:#52647c;font-size:10px;line-height:1.5}
        .ub-ppn-control{display:flex;min-width:118px;align-items:center;gap:8px}
        .ub-ppn-switch{position:relative;display:inline-flex;width:42px;height:24px;flex:0 0 42px;align-items:center;cursor:pointer}
        .ub-ppn-switch input{position:absolute;width:1px;height:1px;opacity:0}
        .ub-ppn-switch span{position:relative;width:42px;height:24px;border-radius:99px;background:#cbd5e1;transition:background .18s ease}
        .ub-ppn-switch span::after{position:absolute;top:3px;left:3px;width:18px;height:18px;border-radius:50%;background:#fff;box-shadow:0 1px 3px #0f172a30;content:"";transition:transform .18s ease}
        .ub-ppn-switch input:checked+span{background:#2563eb}
        .ub-ppn-switch input:checked+span::after{transform:translateX(18px)}
        .ub-ppn-switch input:focus-visible+span{outline:3px solid #93c5fd;outline-offset:2px}
        .ub-ppn-rate{display:block;margin-top:5px;color:#64748b;font-size:10px;white-space:nowrap}
        .ub-timeline{display:grid;gap:12px;margin:16px 0 0;padding:0;list-style:none}
        .ub-timeline li{border-left:2px solid #cbd5e1;padding:0 0 5px 13px}
        .ub-timeline b{display:block;color:#24364f;font-size:12px}
        .ub-timeline small{display:block;margin-top:4px;color:#64748b;font-size:10px}
        .ub-item-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}
        .ub-button{display:inline-flex;align-items:center;justify-content:center;gap:9px}
        .ub-button-icon{width:17px;height:17px;flex:0 0 17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ub-item-actions .rb-save-button{min-height:46px;border-radius:11px;letter-spacing:.01em}
        .ub-detail-table .ub-delete-button{width:36px;height:36px;min-width:36px;padding:0;border:1px solid #fecdd3!important;border-radius:10px;background:#fff5f6!important;color:#dc3545!important;transition:background .15s,border-color .15s,transform .15s}
        .ub-detail-table .ub-delete-button:hover{transform:translateY(-1px);border-color:#fda4af!important;background:#ffe4e8!important}
        .ub-detail-table .ub-delete-button svg{width:17px;height:17px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .ub-detail-table .ub-action-cell{text-align:center;vertical-align:middle}
        .ub-summary-content .rb-save-button,.ub-summary-content .rb-cancel-button{display:flex;align-items:center;gap:9px}
        .ub-summary-content .rb-save-button .ub-button-icon,.ub-summary-content .rb-cancel-button .ub-button-icon{width:16px;height:16px}
        .ub-notice{padding:13px 15px;border:1px solid #bfdbfe;border-radius:12px;background:#eff6ff;color:#24549a;font-size:12px;line-height:1.6}
        .ub-status{display:inline-flex;padding:5px 9px;border-radius:999px;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:700}
        .ub-status.approved{background:#ecfdf3;color:#067647}
        .ub-status.revision,.ub-status.rejected{background:#fff1f0;color:#b42318}
        @media(max-width:1050px){.ub-detail-grid{grid-template-columns:minmax(0,1fr) minmax(280px,310px)}}
        @media(max-width:850px){.ub-detail-grid{grid-template-columns:minmax(0,1fr)}.ub-detail-grid>.rb-summary{position:static;grid-row:1}.ub-detail-grid>.rb-form-main{grid-row:2}.ub-meta-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:560px){.ub-panel{padding:16px}.ub-meta-grid{grid-template-columns:1fr}.ub-available-toolbar{align-items:stretch;flex-direction:column}.ub-detail-table{min-width:1050px}}
    </style>
@endpush

@section('content')
    @php
        $statusLabels = ['draft' => 'Draft', 'proses' => 'Dalam proses', 'revision' => 'Perlu revisi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $total = $selectedItems->sum(fn ($item) => (float) $item->harga_satuan * (float) $item->volume * (1 + (float) $item->ppn / 100));
        $backRoute = $fromRekap ? route('usulan-belanja.rekap') : route('usulan-belanja.index');
        $canResubmit = $usulanBelanja->user_id === auth()->id() && $usulanBelanja->status_usulan === 'revision';
    @endphp
    <main class="rkbu-management rb-form-page ub-detail-page">
        <nav class="rb-tabs" aria-label="Navigasi Usulan Belanja"><a href="{{ $backRoute }}">Daftar Usulan</a><a class="is-current" href="{{ route('usulan-belanja.show', $usulanBelanja->id) }}">Detail Usulan</a></nav>
        <header class="rb-form-hero"><div class="rb-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 4h14v16H5zM8 9h8M8 13h8M8 17h5"/></svg></div><div class="rb-hero-copy"><div><h1>{{ $usulanBelanja->no_usulan_belanja }}</h1><span class="rb-tag green-tag">{{ $statusLabels[$usulanBelanja->status_usulan] ?? ucfirst($usulanBelanja->status_usulan) }}</span></div><p>Kelola item draft dan pantau validasi melalui workflow Usulan Belanja.</p></div><a class="rm-secondary" href="{{ $backRoute }}">← Kembali</a></header>

        @if (session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <section class="rb-form-card ub-panel">
            <header class="rb-section-heading"><span>i</span><div><h2>Informasi Usulan</h2><p>Identitas pengajuan dan status proses saat ini.</p></div><span class="ub-status {{ $usulanBelanja->status_usulan }}">{{ $statusLabels[$usulanBelanja->status_usulan] ?? ucfirst($usulanBelanja->status_usulan) }}</span></header>
            <div class="ub-meta-grid"><div class="ub-meta"><small>Pengusul</small><b>{{ $usulanBelanja->nama_pengusul ?: $usulanBelanja->pengusul?->nama }}</b></div><div class="ub-meta"><small>Unit</small><b>{{ $usulanBelanja->unit?->nama_unit ?? '—' }}</b></div><div class="ub-meta"><small>Tahun Anggaran</small><b>{{ $usulanBelanja->tahunAnggaran?->nama_tahun_anggaran ?? '—' }}</b></div><div class="ub-meta"><small>Subkategori</small><b>{{ $usulanBelanja->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '—' }}</b></div><div class="ub-meta"><small>Sumber Dana</small><b>{{ $usulanBelanja->sumberDana?->nama_sumber_dana ?? '—' }}</b></div><div class="ub-meta"><small>Nilai item</small><b id="ub-meta-total">Rp {{ number_format($total, 0, ',', '.') }}</b></div></div>
        </section>

        <div class="ub-detail-grid" style="margin-top:20px">
            <div class="rb-form-main">
                @if ($canAddItems)
                    <section class="rb-form-card ub-panel">
                        <header class="rb-section-heading"><span>1</span><div><h2>Tambah Item dari RKBU</h2><p>Hanya item approved dalam subkategori dan sumber dana usulan yang ditampilkan.</p></div></header>
                        @if ($availableItems->isEmpty())
                            <div class="ub-notice">Tidak ada item RKBU dengan sisa volume yang dapat ditambahkan.</div>
                        @else
                            <form method="post" action="{{ route('usulan-belanja.items.store', $usulanBelanja->id) }}" data-rkbu-confirm data-confirm-title="Tambahkan item?" data-confirm-text="Item yang dipilih akan dimasukkan ke draft Usulan Belanja.">
                                @csrf
                                <div class="ub-available-toolbar"><label><span class="sr-only">Cari item RKBU</span><input class="ub-available-search" type="search" data-item-search placeholder="Cari nama, nomor RKBU, spesifikasi..."></label><span class="ub-available-count" data-available-count>{{ $availableItems->count() }} item</span></div>
                                <div class="rb-table-scroll"><table class="rb-table ub-table ub-available-table"><thead><tr><th>Pilih</th><th>Item RKBU</th><th>Sisa Volume</th><th>Harga Satuan</th><th>Sisa Anggaran</th></tr></thead><tbody>
                                    @foreach($availableItems as $item)
                                        @php($searchText = mb_strtolower($item->nama_barang . ' ' . $item->nomor_rkbu . ' ' . $item->detail_type . ' ' . ($item->spesifikasi ?? '')))
                                        <tr data-available-item data-search="{{ $searchText }}"><td><input class="ub-select-item" type="checkbox" name="items[]" value="{{ $item->detail_type }}:{{ $item->detail_id }}" aria-label="Pilih {{ $item->nama_barang }}"></td><td><span class="ub-available-name">{{ $item->nama_barang }}</span><span class="ub-available-meta">{{ strtoupper(str_replace('_', ' ', $item->detail_type)) }} / RKBU {{ $item->nomor_rkbu }}</span>@if($item->spesifikasi)<span class="ub-available-spec">{{ \Illuminate\Support\Str::limit($item->spesifikasi, 180) }}</span>@endif</td><td>{{ number_format((float) $item->sisa_vol_rkbu, 3, ',', '.') }} {{ $item->satuan_1 }}</td><td>Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td><td>Rp {{ number_format((float) $item->sisa_anggaran_rkbu, 0, ',', '.') }}</td></tr>
                                    @endforeach
                                    <tr data-no-matches hidden><td colspan="5">Tidak ada item yang cocok dengan pencarian.</td></tr>
                                </tbody></table></div>
                                <div class="ub-item-actions"><button class="rb-save-button ub-button" type="submit"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Tambah item terpilih</button></div>
                            </form>
                        @endif
                    </section>
                @endif

                <section class="rb-form-card ub-panel" style="margin-top:18px">
                    <header class="rb-section-heading"><span>2</span><div><h2>Rincian Item Usulan</h2><p>Volume, harga, dan pajak dibatasi oleh saldo RKBU yang tersedia.</p></div></header>
                    @if ($selectedItems->isEmpty())<div class="ub-notice">Belum ada item. Tambahkan minimal satu item RKBU sebelum mengajukan ke workflow.</div>
                    @else
                        @if($canManageItems)@foreach($selectedItems as $item)<form id="delete-item-{{ $item->link_id }}" method="post" action="{{ route('usulan-belanja.items.destroy', [$usulanBelanja->id, $item->link_id]) }}" data-rkbu-confirm data-confirm-title="Hapus item usulan?" data-confirm-text="Item ini akan dihapus dari rincian usulan.">@csrf @method('DELETE')</form>@endforeach @endif
                        @if($canEditItemValues)<form method="post" action="{{ route('usulan-belanja.items.update', $usulanBelanja->id) }}" id="updateUsulanItemsForm">@csrf @method('PUT')@endif
                        <div class="rb-table-scroll"><table class="rb-table ub-table ub-detail-table"><colgroup><col class="ub-col-item"><col class="ub-col-volume"><col class="ub-col-price"><col class="ub-col-tax"><col class="ub-col-total">@if($canManageItems)<col class="ub-col-actions">@endif</colgroup><thead><tr><th>Item RKBU &amp; Spesifikasi</th><th>Volume</th><th>Harga Satuan</th><th>PPN</th><th>Total</th>@if($canManageItems)<th>Aksi</th>@endif</tr></thead><tbody>
                            @foreach($selectedItems as $item)
                                @php($lineTotal = (float) $item->harga_satuan * (float) $item->volume * (1 + (float) $item->ppn / 100))
                                @php($isPpnChecked = (bool) old('items.' . $item->link_id . '.is_ppn', (float) $item->ppn > 0))
                                <tr data-usulan-item-row>
                                    <td class="rb-detail"><span class="ub-item-title">{{ $item->nama_barang }}</span><span class="ub-item-caption">{{ $item->nomor_rkbu }} / {{ strtoupper(str_replace('_', ' ', $item->detail_type)) }}</span><label class="ub-spec-label" for="spec-{{ $item->link_id }}">Spesifikasi usulan</label><textarea id="spec-{{ $item->link_id }}" name="items[{{ $item->link_id }}][spesifikasi]" @disabled(!$canEditItemValues)>{{ old('items.' . $item->link_id . '.spesifikasi', $item->spesifikasi) }}</textarea></td>
                                    <td><input class="ub-volume-input" type="number" name="items[{{ $item->link_id }}][volume]" value="{{ old('items.' . $item->link_id . '.volume', $item->volume) }}" min="0.001" max="{{ max((float) $item->sisa_vol_rkbu + (float) $item->volume, 0.001) }}" step="0.001" @disabled(!$canEditItemValues)></td>
                                    <td><input class="ub-price-input" type="number" name="items[{{ $item->link_id }}][harga_satuan]" value="{{ old('items.' . $item->link_id . '.harga_satuan', $item->harga_satuan) }}" min="0" step="0.01" @disabled(!$canEditItemValues)></td>
                                    <td><div class="ub-ppn-control"><input type="hidden" name="items[{{ $item->link_id }}][is_ppn]" value="0"><label class="ub-ppn-switch" title="Aktifkan PPN {{ number_format($activePpnRate, 2, ',', '.') }}%"><input class="ub-ppn-toggle" type="checkbox" name="items[{{ $item->link_id }}][is_ppn]" value="1" data-active-rate="{{ $activePpnRate }}" data-rate-label="ppn-rate-{{ $item->link_id }}" @checked($isPpnChecked) @disabled(!$canEditItemValues || $activePpnRate <= 0)><span></span><i class="sr-only">Kenakan PPN</i></label><input type="hidden" class="ub-ppn-value" name="items[{{ $item->link_id }}][ppn]" value="{{ $isPpnChecked ? $activePpnRate : 0 }}"><small class="ub-ppn-rate" id="ppn-rate-{{ $item->link_id }}">{{ $isPpnChecked ? 'PPN aktif / ' . number_format($activePpnRate, 2, ',', '.') . '%' : 'PPN tidak aktif' }}</small></div></td>
                                    <td class="right ub-line-total">Rp {{ number_format($lineTotal, 0, ',', '.') }}</td>
                                    @if($canManageItems)<td class="ub-action-cell"><button class="rb-action rb-action-delete ub-delete-button" type="submit" form="delete-item-{{ $item->link_id }}" title="Hapus item" aria-label="Hapus item"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-1 13H7L6 7m4 4v5m4-5v5"/></svg></button></td>@endif
                                </tr>
                            @endforeach
                        </tbody></table></div>
                        @if($canEditItemValues)<div class="ub-item-actions"><button class="rb-save-button ub-button" type="submit" form="updateUsulanItemsForm"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/></svg>Simpan perubahan item</button></div></form>@endif
                    @endif
                </section>
            </div>

            <aside class="rb-summary">
                <header><div><small>STATUS WORKFLOW</small><span>{{ $usulanBelanja->workflow_instance_id ? 'Workflow berjalan' : 'Draft' }}</span></div><strong>{{ $statusLabels[$usulanBelanja->status_usulan] ?? ucfirst($usulanBelanja->status_usulan) }}</strong><p>{{ $usulanBelanja->catatan ?: 'Tahap validasi mengikuti konfigurasi workflow Usulan Belanja.' }}</p></header>
                <div class="rb-summary-content">
                    <div class="rb-summary-total"><small>TOTAL USULAN</small><strong id="ub-summary-total">Rp {{ number_format($total, 0, ',', '.') }}</strong><span>{{ $selectedItems->count() }} item dipilih</span></div>
                    @if($approvals->isNotEmpty())<b>RIWAYAT VALIDASI</b><ol class="ub-timeline">@foreach($approvals as $approval)<li><b>{{ $approval->jabatan_validator ?: 'Tahap ' . $approval->step_order }}</b><small>{{ $approval->nama_validator ?: 'Validator workflow' }} · {{ ucfirst($approval->status) }}@if($approval->catatan)<br>{{ $approval->catatan }}@endif</small></li>@endforeach</ol>@else<div class="ub-notice">Usulan belum diajukan. Setelah item lengkap, ajukan agar validator workflow dapat memprosesnya.</div>@endif
                    @if(($canManageItems || $canResubmit) && $selectedItems->isNotEmpty())<form method="post" action="{{ route('usulan-belanja.ajukan', $usulanBelanja->id) }}" data-rkbu-confirm data-confirm-title="Ajukan Usulan Belanja?" data-confirm-text="Usulan akan diteruskan ke validator sesuai workflow Usulan Belanja aktif.">@csrf<button class="rb-save-button ub-button" type="submit"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg>{{ $canResubmit ? 'Ajukan Ulang ke Workflow' : 'Ajukan ke Workflow' }}</button></form>@endif
                    @if($canCreateSpj)<a class="rb-save-button ub-button" href="{{ route('usulan-belanja.spj.create', $usulanBelanja->id) }}"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7m-7 4h7"/></svg>Buat SPJ</a>@endif
                    @if($canPrint)<a class="rb-cancel-button ub-button" href="{{ route('usulan-belanja.print', $usulanBelanja->id) }}"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/></svg>Cetak Usulan</a>@endif
                    <a class="rb-cancel-button ub-button" href="{{ $backRoute }}"><svg class="ub-button-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"/></svg>Kembali ke Daftar</a>
                </div>
            </aside>
        </div>
    </main>
@endsection

@push('scripts')<script src="{{ asset('js/usulan-belanja-show.js') }}" defer></script><script src="{{ asset('js/rkbu-management.js') }}" defer></script>@endpush
