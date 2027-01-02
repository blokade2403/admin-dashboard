@extends('layouts.admin')

@section('title', 'Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/usulan-belanja-index.css') }}{{ is_file(public_path('css/usulan-belanja-index.css')) ? '?v=' . filemtime(public_path('css/usulan-belanja-index.css')) : '' }}">
@endpush

@section('content')
    @php
        $yearLabel = $tahunAnggarans->first()->nama_tahun_anggaran ?? session('tahun_anggaran', 'Aktif');
        $statusLabels = [
            'draft' => 'Draft',
            'proses' => 'Perlu Validasi',
            'revision' => 'Revisi',
            'approved' => 'Selesai',
            'rejected' => 'Ditolak',
        ];
        $pendingOrProcess = max(0, (int) $summary->total_usulan - (int) $summary->approved_usulan);
    @endphp

    <main class="rkbu-management ub-modern-index">
        {{-- Top Tab Strip & Integration Note --}}
        <div class="ubi-topline">
            <nav class="ubi-tabs" aria-label="Navigasi Usulan Belanja">
                <a class="is-current" href="{{ route('usulan-belanja.index') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><path d="M14 15h6m-6 4h6"/></svg>
                    <span>Daftar Usulan</span>
                </a>
                <a href="{{ route('usulan-belanja.create') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    <span>Buat Usulan</span>
                </a>
            </nav>
            <span class="ubi-integrated">
                <i aria-hidden="true"></i>
                Terintegrasi dengan Pagu RKBU Approved {{ $yearLabel }}
            </span>
        </div>

        {{-- Hero Header Card --}}
        <header class="ubi-hero">
            <div class="ubi-hero-left">
                <div class="ubi-hero-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
                <div>
                    <div class="ubi-hero-title">
                        <h1>Usulan Belanja</h1>
                        <span class="ubi-wf-tag">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="6" y1="3" x2="6" y2="15"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/></svg>
                            Workflow Aktif
                        </span>
                    </div>
                    <p>Kelola draft, item belanja, dan pantau status validasi berjenjang berdasarkan RKBU approved {{ $yearLabel }}.</p>
                </div>
            </div>
            <a class="ubi-btn-create" href="{{ route('usulan-belanja.create') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Buat Usulan</span>
            </a>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status" style="margin-bottom:18px">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert" style="margin-bottom:18px">{{ session('error') }}</div>@endif

        {{-- KPI Summary Cards --}}
        <section class="ubi-kpis" aria-label="Ringkasan Usulan Belanja">
            <article class="ubi-kpi">
                <div class="ubi-kpi-copy">
                    <small>Total Usulan</small>
                    <strong>{{ number_format((int) $summary->total_usulan) }}</strong>
                    <span>Dokumen usulan tahun ini</span>
                </div>
                <span class="ubi-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
                </span>
            </article>
            <article class="ubi-kpi is-amount">
                <div class="ubi-kpi-copy">
                    <small>Total Anggaran Diusulkan</small>
                    <strong>Rp {{ number_format((float) $summary->total_nominal, 0, ',', '.') }}</strong>
                    <span>Sesuai nilai item usulan</span>
                </div>
                <span class="ubi-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                </span>
            </article>
            <article class="ubi-kpi is-approved">
                <div class="ubi-kpi-copy">
                    <small>Disetujui Lengkap</small>
                    <strong>{{ number_format((int) $summary->approved_usulan) }}</strong>
                    <span>Siap proses pengadaan</span>
                </div>
                <span class="ubi-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
            </article>
            <article class="ubi-kpi is-pending">
                <div class="ubi-kpi-copy">
                    <small>Perlu Validasi / Proses</small>
                    <strong>{{ number_format($pendingOrProcess) }}</strong>
                    <span>Dalam antrean approval / draft</span>
                </div>
                <span class="ubi-kpi-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
            </article>
        </section>

        {{-- Daftar Usulan Belanja Card --}}
        <section class="ubi-panel">
            <header class="ubi-panel-head">
                <div class="ubi-panel-title">
                    <h2>Daftar Usulan Belanja</h2>
                    <span class="ubi-year-pill">Tahun anggaran {{ $yearLabel }}</span>
                </div>
                <label class="ubi-sort">
                    <span>Urutkan:</span>
                    <select form="ubIndexFilterForm" name="sort" onchange="this.form.submit()">
                        <option value="newest" @selected(request('sort', 'newest') === 'newest')>Terbaru</option>
                        <option value="highest" @selected(request('sort') === 'highest')>Nilai Tertinggi</option>
                    </select>
                </label>
            </header>

            <form id="ubIndexFilterForm" method="get" action="{{ route('usulan-belanja.index') }}" class="ubi-filter">
                <div class="ubi-filter-grid">
                    <label class="ubi-field ubi-f-search">
                        <span>Pencarian</span>
                        <div class="ubi-search-wrap">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                            <input type="search" name="search" value="{{ request('search') }}" placeholder="Nomor usulan atau pengusul...">
                        </div>
                    </label>
                    <label class="ubi-field ubi-f-jenis">
                        <span>Jenis Kategori</span>
                        <select name="jenis_kategori_rkbu_id">
                            <option value="">Semua jenis</option>
                            @foreach($jenisKategoriRkbus as $jenis)
                                <option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') === $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="ubi-field ubi-f-sub">
                        <span>Subkategori</span>
                        <select name="sub_kategori_rkbu_id">
                            <option value="">Semua subkategori</option>
                            @foreach($subKategoriRkbus as $subkategori)
                                <option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>
                            @endforeach
                        </select>
                    </label>
                    <div class="ubi-f-status">
                        <label class="ubi-field">
                            <span>Status</span>
                            <select name="status">
                                <option value="">Semua status</option>
                                @foreach($statusLabels as $value => $label)
                                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="ubi-btn-filter">Tampilkan</button>
                        <a class="ubi-btn-reset" href="{{ route('usulan-belanja.index') }}">Reset</a>
                    </div>
                </div>
            </form>

            <div class="ubi-list">
                @forelse($usulans as $usulan)
                    @php
                        $subcategory = $usulan->rkbu?->subKategoriRkbu;
                        $approvals = $usulan->workflowInstance?->approvals ?? collect();
                        $doneCount = $approvals->where('status', 'approved')->count();
                        $lastApprovalStep = $approvals->sortBy('sequence')->last();
                        $directorStep = $approvals->first(function ($step) {
                            $roleName = mb_strtolower((string) (
                                $step->position?->nama_jabatan
                                ?? $step->workflowStep?->position?->nama_jabatan
                                ?? ''
                            ));
                            return str_contains($roleName, 'direktur');
                        });
                        $canPrintSuratPerintah = $usulan->status_usulan === 'approved'
                            && ($directorStep ? $directorStep->status === 'approved' : ($lastApprovalStep?->status === 'approved'));
                    @endphp
                    <article class="ubi-card">
                        <div class="ubi-card-grid">
                            {{-- Left Document Info --}}
                            <div class="ubi-card-left">
                                <div class="ubi-card-top">
                                    <div class="ubi-card-title-wrap">
                                        <span class="ubi-index">{{ $usulans->firstItem() + $loop->index }}</span>
                                        <div style="min-width:0">
                                            <div class="ubi-card-id-row">
                                                <a href="{{ route('usulan-belanja.show', $usulan->id) }}">{{ $usulan->no_usulan_belanja }}</a>
                                                @if($subcategory?->kode_sub_kategori_rkbu)
                                                    <span class="ubi-code">{{ $subcategory->kode_sub_kategori_rkbu }}</span>
                                                @endif
                                            </div>
                                            <p class="ubi-subcat">{{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori RKBU' }}</p>
                                        </div>
                                    </div>
                                    <span class="ubi-status is-{{ $usulan->status_usulan }}">
                                        <i aria-hidden="true"></i>
                                        {{ $statusLabels[$usulan->status_usulan] ?? ucfirst($usulan->status_usulan) }}
                                    </span>
                                </div>

                                <div class="ubi-meta-grid">
                                    <div class="ubi-meta">
                                        <small>Pengusul / Unit</small>
                                        <strong>{{ $usulan->nama_pengusul ?: ($usulan->pengusul?->nama ?? 'Pengusul') }}</strong>
                                        <span class="sub">{{ $usulan->unit?->nama_unit ?? 'Unit' }}</span>
                                    </div>
                                    <div class="ubi-meta">
                                        <small>Sumber Dana</small>
                                        <span class="ubi-fund-badge">{{ $usulan->sumberDana?->nama_sumber_dana ?? 'Belum ditentukan' }}</span>
                                    </div>
                                    <div class="ubi-meta is-total">
                                        <small>Total Usulan</small>
                                        <strong>Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</strong>
                                    </div>
                                </div>

                                <div class="ubi-card-actions">
                                    <a class="ubi-btn-open" href="{{ route('usulan-belanja.show', $usulan->id) }}">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M8 7h9v9"/></svg>
                                        <span>Buka Detail</span>
                                    </a>
                                    @if($canPrintSuratPerintah)
                                        <a class="ubi-btn-print" href="{{ route('usulan-belanja.print-surat-perintah', $usulan->id) }}" target="_blank" rel="noopener">
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/></svg>
                                            <span>Cetak Surat Perintah</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            {{-- Right Modern Approval Timeline --}}
                            <div class="ubi-card-right">
                                <div class="ubi-tl-head">
                                    <span>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 2 2 4-4M3 12l2 2 4-4M3 18l2 2 4-4m4-9h8m-8 6h8m-8 6h8"/></svg>
                                        Status Validasi Berjenjang
                                    </span>
                                    <span>
                                        @if($approvals->isNotEmpty())
                                            {{ $doneCount }}/{{ $approvals->count() }} Selesai
                                        @else
                                            Belum Diajukan
                                        @endif
                                    </span>
                                </div>

                                @if($approvals->isNotEmpty())
                                    <div class="ubi-timeline">
                                        @foreach($approvals as $step)
                                            @php
                                                $stepState = match ($step->status) {
                                                    'approved' => 'is-done',
                                                    'pending' => 'is-action',
                                                    'rejected', 'revision' => 'is-rejected',
                                                    default => '',
                                                };
                                                $roleLabel = $step->position?->nama_jabatan
                                                    ?? $step->workflowStep?->position?->nama_jabatan
                                                    ?? $step->workflowStep?->validatorRole?->nama_validator
                                                    ?? 'Tahap ' . ($step->sequence ?? $loop->iteration);
                                                $prefix = $step->status === 'pending' ? 'Perlu Validasi ' : ($step->status === 'revision' ? 'Revisi ' : ($step->status === 'rejected' ? 'Ditolak ' : ''));
                                                $picName = $step->validatorUser?->nama ?? 'Menunggu penugasan';
                                                $stepDate = $step->approved_at
                                                    ? \Carbon\Carbon::parse($step->approved_at)->locale('id')->translatedFormat('d F Y')
                                                    : ($step->status === 'pending' ? 'Menunggu' : '—');
                                            @endphp
                                            <div class="ubi-tl-item {{ $stepState }}">
                                                <span class="ubi-tl-dot" aria-hidden="true">
                                                    @if($step->status === 'approved')
                                                        <svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>
                                                    @elseif($step->status === 'pending')
                                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                                                    @elseif(in_array($step->status, ['rejected', 'revision'], true))
                                                        <svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                                    @else
                                                        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                                    @endif
                                                </span>
                                                <div class="ubi-tl-box">
                                                    <div class="ubi-tl-copy">
                                                        <strong>{{ $prefix }}{{ $roleLabel }}</strong>
                                                        <small>PIC: {{ $picName }}</small>
                                                    </div>
                                                    <span class="ubi-tl-date">{{ $stepDate }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="ubi-tl-empty">
                                        Usulan masih berstatus <strong>Draft</strong>. Klik <strong>Buka Detail</strong> untuk melengkapi item dan mengajukan ke alur validasi.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="ubi-empty">Belum ada usulan untuk filter ini. Buat usulan dari RKBU approved yang tersedia.</div>
                @endforelse
            </div>

            <footer class="ubi-footer">
                <span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>
                {{ $usulans->links() }}
            </footer>
        </section>
    </main>
@endsection
