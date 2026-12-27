@extends('layouts.admin')

@section('title', 'Detail Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja / Detail')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <link rel="stylesheet" href="{{ asset('css/usulan-belanja-show.css') }}{{ is_file(public_path('css/usulan-belanja-show.css')) ? '?v=' . filemtime(public_path('css/usulan-belanja-show.css')) : '' }}">
@endpush

@section('content')
    @php
        $statusLabels = [
            'draft' => 'Draft',
            'proses' => 'Menunggu Validasi',
            'revision' => 'Perlu Revisi',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
        $status = $usulanBelanja->status_usulan;
        $statusText = $statusLabels[$status] ?? ucfirst($status);
        $total = $selectedItems->sum(fn ($item) => (float) $item->harga_satuan * (float) $item->volume * (1 + (float) $item->ppn / 100));
        $backRoute = $fromRekap ? route('usulan-belanja.rekap') : route('usulan-belanja.index');
        $canResubmit = $usulanBelanja->user_id === auth()->id() && $status === 'revision';
        $step1Done = true;
        $step2Active = in_array($status, ['proses', 'revision'], true);
        $step2Done = $status === 'approved';
        $step3Done = $status === 'approved';
    @endphp

    <main class="rkbu-management ub-modern-show">
        {{-- Tab Navigation --}}
        <nav class="ub-tabs" aria-label="Navigasi Usulan Belanja">
            <a href="{{ $backRoute }}">Daftar Usulan</a>
            <a class="is-current" href="{{ route('usulan-belanja.show', $usulanBelanja->id) }}">Detail Usulan</a>
        </nav>

        {{-- Document Header Card --}}
        <header class="ub-hero-card">
            <div class="ub-hero-left">
                <div class="ub-hero-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
                </div>
                <div class="ub-hero-copy">
                    <div class="ub-hero-title-row">
                        <h1>{{ $usulanBelanja->no_usulan_belanja }}</h1>
                        <span class="ub-status-pill is-{{ $status }}">
                            <i aria-hidden="true"></i>
                            {{ $statusText }}
                        </span>
                    </div>
                    <p>Kelola item draft, sesuaikan volume &amp; spesifikasi, lalu ajukan ke alur validasi Usulan Belanja.</p>
                </div>
            </div>
            <a class="ub-back-btn" href="{{ $backRoute }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
                <span>Kembali</span>
            </a>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status" style="margin-bottom:18px">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert" style="margin-bottom:18px">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rm-alert error" role="alert" style="margin-bottom:18px">{{ $errors->first() }}</div>@endif

        {{-- Informasi Usulan Summary Grid --}}
        <section class="ub-card ub-info-card">
            <div class="ub-info-head">
                <div class="ub-info-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4m0-4h.01"/></svg>
                </div>
                <div>
                    <h2>Informasi Usulan</h2>
                    <p>Ringkasan identitas pengajuan dan anggaran saat ini.</p>
                </div>
            </div>

            <div class="ub-meta-grid">
                <div class="ub-meta">
                    <small>Pengusul</small>
                    <div class="ub-meta-val">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>{{ $usulanBelanja->nama_pengusul ?: ($usulanBelanja->pengusul?->nama ?? '—') }}</span>
                    </div>
                </div>
                <div class="ub-meta">
                    <small>Unit</small>
                    <div class="ub-meta-val">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/></svg>
                        <span>{{ $usulanBelanja->unit?->nama_unit ?? '—' }}</span>
                    </div>
                </div>
                <div class="ub-meta">
                    <small>Tahun Anggaran</small>
                    <div class="ub-meta-val">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m-10 4 2 2 4-4"/></svg>
                        <span>{{ $usulanBelanja->tahunAnggaran?->nama_tahun_anggaran ?? '—' }}</span>
                    </div>
                </div>
                <div class="ub-meta">
                    <small>Sumber Dana</small>
                    <div class="ub-meta-val">
                        <span class="ub-fund-badge">{{ $usulanBelanja->sumberDana?->nama_sumber_dana ?? '—' }}</span>
                    </div>
                </div>
                <div class="ub-meta">
                    <small>Subkategori</small>
                    <div class="ub-meta-val">
                        <span>{{ $usulanBelanja->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '—' }}</span>
                    </div>
                </div>
                <div class="ub-meta is-total">
                    <small>Nilai Total</small>
                    <div class="ub-meta-val" id="ub-meta-total">Rp {{ number_format($total, 0, ',', '.') }}</div>
                </div>
            </div>
        </section>

        {{-- 2-Column Layout --}}
        <div class="ub-layout">
            {{-- Left Column: Steps 1 & 2 --}}
            <div class="ub-main-col">
                @if ($canAddItems)
                    <section class="ub-card">
                        @if ($availableItems->isEmpty())
                            <header class="ub-step-head">
                                <div class="ub-step-head-left">
                                    <span class="ub-step-num">1</span>
                                    <div>
                                        <h2>Tambah Item dari RKBU</h2>
                                        <p>Pilih item yang sudah disetujui untuk ditambahkan ke rincian usulan Anda.</p>
                                    </div>
                                </div>
                            </header>
                            <div class="ub-notice">Tidak ada item RKBU dengan sisa volume yang dapat ditambahkan.</div>
                        @else
                            <form method="post" action="{{ route('usulan-belanja.items.store', $usulanBelanja->id) }}" data-rkbu-confirm data-confirm-title="Tambahkan item?" data-confirm-text="Item yang dipilih akan dimasukkan ke draft Usulan Belanja.">
                                @csrf
                                <header class="ub-step-head">
                                    <div class="ub-step-head-left">
                                        <span class="ub-step-num">1</span>
                                        <div>
                                            <h2>Tambah Item dari RKBU</h2>
                                            <p>Pilih item yang sudah disetujui untuk ditambahkan ke rincian usulan Anda.</p>
                                        </div>
                                    </div>
                                    <div class="ub-search-wrap">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                                        <input class="ub-search-input" type="search" data-item-search placeholder="Cari nama atau nomor RKBU..." aria-label="Cari item RKBU">
                                    </div>
                                </header>

                                <div class="ub-table-scroll">
                                    <table class="ub-avail-table">
                                        <thead>
                                            <tr>
                                                <th><span class="sr-only">Pilih</span></th>
                                                <th>Item RKBU</th>
                                                <th>Sisa Volume</th>
                                                <th class="is-right">Harga Satuan</th>
                                                <th class="is-right">Sisa Anggaran</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($availableItems as $item)
                                                @php($searchText = mb_strtolower($item->nama_barang . ' ' . $item->nomor_rkbu . ' ' . $item->detail_type . ' ' . ($item->spesifikasi ?? '')))
                                                <tr data-available-item data-search="{{ $searchText }}">
                                                    <td>
                                                        <input class="ub-select-item" type="checkbox" name="items[]" value="{{ $item->detail_type }}:{{ $item->detail_id }}" aria-label="Pilih {{ $item->nama_barang }}">
                                                    </td>
                                                    <td>
                                                        <span class="ub-available-name">{{ $item->nama_barang }}</span>
                                                        <span class="ub-available-meta">
                                                            {{ strtoupper(str_replace('_', ' ', $item->detail_type)) }} / {{ $item->nomor_rkbu }}
                                                            @if($item->spesifikasi)
                                                                &bull; <span>{{ \Illuminate\Support\Str::limit($item->spesifikasi, 90) }}</span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="ub-vol-badge">{{ rtrim(rtrim(number_format((float) $item->sisa_vol_rkbu, 3, ',', '.'), '0'), ',') }} {{ $item->satuan_1 }}</span>
                                                    </td>
                                                    <td class="is-right is-price ub-money">Rp {{ number_format((float) $item->harga_satuan, 0, ',', '.') }}</td>
                                                    <td class="is-right is-budget ub-money">Rp {{ number_format((float) $item->sisa_anggaran_rkbu, 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                            <tr data-no-matches hidden>
                                                <td colspan="5" style="text-align:center;padding:34px 16px;color:#94a3b8;">Tidak ada item yang cocok dengan pencarian.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>

                                <div class="ub-table-footer">
                                    <div class="ub-pagination-row">
                                        <div class="ub-page-info-group">
                                            <label class="ub-page-size-label">
                                                <span>Tampilkan</span>
                                                <select data-page-size aria-label="Baris per halaman">
                                                    <option value="5" selected>5</option>
                                                    <option value="10">10</option>
                                                    <option value="25">25</option>
                                                    <option value="50">50</option>
                                                    <option value="100">100</option>
                                                    <option value="all">All</option>
                                                </select>
                                                <span>baris</span>
                                            </label>
                                            <span class="ub-page-sep">|</span>
                                            <span data-available-count>Menampilkan 1–{{ min(5, $availableItems->count()) }} dari {{ $availableItems->count() }} item</span>
                                        </div>
                                        <div class="ub-page-buttons" data-page-buttons></div>
                                    </div>
                                    <div class="ub-add-row">
                                        <button class="ub-btn-primary" type="submit" data-add-selected disabled>
                                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                            <span data-add-selected-label>Tambah item terpilih</span>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        @endif
                    </section>
                @endif

                {{-- Step 2: Rincian Item Usulan --}}
                <section class="ub-card">
                    <header class="ub-step-head">
                        <div class="ub-step-head-left">
                            <span class="ub-step-num">2</span>
                            <div>
                                <h2>Rincian Item Usulan</h2>
                                <p>Atur volume, harga satuan, PPN {{ rtrim(rtrim(number_format($activePpnRate, 2, ',', '.'), '0'), ',') }}%, dan spesifikasi dengan nyaman tanpa perlu geser tabel.</p>
                            </div>
                        </div>
                        <span class="ub-count-pill">{{ $selectedItems->count() }} Item</span>
                    </header>

                    @if ($selectedItems->isEmpty())
                        <div class="ub-notice">Belum ada item dalam usulan. Pilih item dari tabel RKBU di atas lalu klik "Tambah item terpilih".</div>
                    @else
                        @if($canManageItems)
                            @foreach($selectedItems as $item)
                                <form id="delete-item-{{ $item->link_id }}" method="post" action="{{ route('usulan-belanja.items.destroy', [$usulanBelanja->id, $item->link_id]) }}" data-rkbu-confirm data-confirm-title="Hapus item usulan?" data-confirm-text="Item ini akan dihapus dari rincian usulan.">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endforeach
                        @endif

                        @if($canEditItemValues)
                            <form method="post" action="{{ route('usulan-belanja.items.update', $usulanBelanja->id) }}" id="updateUsulanItemsForm">
                                @csrf
                                @method('PUT')
                        @endif

                        <div class="ub-draft-list">
                            @foreach($selectedItems as $item)
                                @php($lineTotal = (float) $item->harga_satuan * (float) $item->volume * (1 + (float) $item->ppn / 100))
                                @php($isPpnChecked = (bool) old('items.' . $item->link_id . '.is_ppn', (float) $item->ppn > 0))
                                @php($maxVolume = max((float) $item->sisa_vol_rkbu + (float) $item->volume, 0.001))
                                <article class="ub-item-card" data-usulan-item-row>
                                    <div class="ub-item-card-head">
                                        <div>
                                            <h3>{{ $item->nama_barang }}</h3>
                                            <div class="ub-item-badges">
                                                <span class="ub-item-code">{{ $item->nomor_rkbu }} / {{ strtoupper(str_replace('_', ' ', $item->detail_type)) }}</span>
                                                <span class="ub-item-max">Maks: {{ rtrim(rtrim(number_format($maxVolume, 3, ',', '.'), '0'), ',') }} {{ $item->satuan_1 ?? 'unit' }}</span>
                                            </div>
                                        </div>
                                        @if($canManageItems)
                                            <button class="ub-delete-btn" type="submit" form="delete-item-{{ $item->link_id }}" title="Hapus item" aria-label="Hapus {{ $item->nama_barang }}">
                                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 5v6m4-6v6"/></svg>
                                            </button>
                                        @endif
                                    </div>

                                    <div class="ub-item-controls">
                                        <div class="ub-ctrl-vol">
                                            <label class="ub-field-lbl" for="volume-{{ $item->link_id }}">Volume ({{ $item->satuan_1 ?? 'unit' }})</label>
                                            <div class="ub-stepper">
                                                <button type="button" data-stepper-btn="-1" aria-label="Kurangi volume" @disabled(!$canEditItemValues)>−</button>
                                                <input id="volume-{{ $item->link_id }}" class="ub-volume-input" type="number" name="items[{{ $item->link_id }}][volume]" value="{{ old('items.' . $item->link_id . '.volume', $item->volume) }}" min="0.001" max="{{ $maxVolume }}" step="0.001" @disabled(!$canEditItemValues)>
                                                <button type="button" data-stepper-btn="1" aria-label="Tambah volume" @disabled(!$canEditItemValues)>+</button>
                                            </div>
                                        </div>

                                        <div class="ub-ctrl-price">
                                            <label class="ub-field-lbl" for="price-{{ $item->link_id }}">Harga Satuan (Rp)</label>
                                            <input id="price-{{ $item->link_id }}" class="ub-price-input" type="number" name="items[{{ $item->link_id }}][harga_satuan]" value="{{ old('items.' . $item->link_id . '.harga_satuan', $item->harga_satuan) }}" min="0" step="0.01" @disabled(!$canEditItemValues)>
                                        </div>

                                        <div class="ub-ctrl-ppn">
                                            <div class="ub-ppn-control">
                                                <input type="hidden" name="items[{{ $item->link_id }}][is_ppn]" value="0">
                                                <label class="ub-ppn-switch" title="Aktifkan PPN {{ number_format($activePpnRate, 2, ',', '.') }}%">
                                                    <input class="ub-ppn-toggle" type="checkbox" name="items[{{ $item->link_id }}][is_ppn]" value="1" data-active-rate="{{ $activePpnRate }}" data-rate-label="ppn-rate-{{ $item->link_id }}" @checked($isPpnChecked) @disabled(!$canEditItemValues || $activePpnRate <= 0)>
                                                    <span></span>
                                                    <i class="sr-only">Kenakan PPN</i>
                                                </label>
                                                <input type="hidden" class="ub-ppn-value" name="items[{{ $item->link_id }}][ppn]" value="{{ $isPpnChecked ? $activePpnRate : 0 }}">
                                                <span class="ub-ppn-rate {{ $isPpnChecked ? 'is-active' : '' }}" id="ppn-rate-{{ $item->link_id }}">
                                                    {{ $isPpnChecked ? 'PPN ' . rtrim(rtrim(number_format($activePpnRate, 2, ',', '.'), '0'), ',') . '% Aktif' : 'PPN ' . rtrim(rtrim(number_format($activePpnRate, 2, ',', '.'), '0'), ',') . '% Nonaktif' }}
                                                </span>
                                            </div>
                                        </div>

                                        <div class="ub-ctrl-total">
                                            <span class="ub-field-lbl">Subtotal</span>
                                            <div class="ub-subtotal-val ub-line-total">Rp {{ number_format($lineTotal, 0, ',', '.') }}</div>
                                        </div>
                                    </div>

                                    <div class="ub-spec-box">
                                        <label class="ub-field-lbl" for="spec-{{ $item->link_id }}">Spesifikasi Usulan</label>
                                        <textarea id="spec-{{ $item->link_id }}" name="items[{{ $item->link_id }}][spesifikasi]" rows="2" placeholder="Tuliskan merk, ukuran, atau detail spesifikasi..." @disabled(!$canEditItemValues)>{{ old('items.' . $item->link_id . '.spesifikasi', $item->spesifikasi) }}</textarea>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        @if($canEditItemValues)
                            <div class="ub-step2-footer">
                                <p class="ub-step2-note">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                                    <span>Pastikan total tidak melebihi sisa anggaran RKBU.</span>
                                </p>
                                <button class="ub-btn-primary" type="submit" form="updateUsulanItemsForm">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>
                                    <span>Simpan perubahan item</span>
                                </button>
                            </div>
                            </form>
                        @endif
                    @endif
                </section>
            </div>

            {{-- Right Column: Sticky Workflow Status --}}
            <aside class="ub-summary-card">
                <div class="ub-summary-head">
                    <div class="ub-summary-head-top">
                        <small>Status Workflow</small>
                        <span class="ub-wf-pill is-{{ $status }}">{{ $usulanBelanja->workflow_instance_id ? $statusText : 'Draft' }}</span>
                    </div>
                    <h3>{{ $statusText }}</h3>
                    <p>{{ $usulanBelanja->catatan ?: 'Tahap pengisian rincian usulan sebelum validasi.' }}</p>

                    <div class="ub-stepper-track" aria-label="Tahapan workflow">
                        <div class="ub-step-item is-done">
                            <span class="dot">1</span>
                            <span>Draft</span>
                        </div>
                        <div class="ub-step-line {{ $step2Done ? 'is-done' : '' }}"></div>
                        <div class="ub-step-item {{ $step2Done ? 'is-done' : ($step2Active ? 'is-active' : '') }}">
                            <span class="dot">2</span>
                            <span>Validasi</span>
                        </div>
                        <div class="ub-step-line {{ $step3Done ? 'is-done' : '' }}"></div>
                        <div class="ub-step-item {{ $step3Done ? 'is-done' : '' }}">
                            <span class="dot">3</span>
                            <span>Disetujui</span>
                        </div>
                    </div>
                </div>

                <div class="ub-summary-body">
                    <div class="ub-total-box">
                        <small>Total Usulan</small>
                        <strong id="ub-summary-total">Rp {{ number_format($total, 0, ',', '.') }}</strong>
                        <span>{{ $selectedItems->count() }} item dipilih (termasuk PPN jika aktif)</span>
                    </div>

                    @if($approvals->isNotEmpty())
                        <b class="ub-timeline-title">Riwayat Validasi</b>
                        <ol class="ub-timeline">
                            @foreach($approvals as $approval)
                                <li>
                                    <b>{{ $approval->jabatan_validator ?: 'Tahap ' . $approval->step_order }}</b>
                                    <small>{{ $approval->nama_validator ?: 'Validator workflow' }} · {{ ucfirst($approval->status) }}@if($approval->catatan)<br>{{ $approval->catatan }}@endif</small>
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <div class="ub-hint-box">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6M10 22h4"/></svg>
                            <p>Usulan belum diajukan. Setelah seluruh item dan spesifikasi lengkap, klik tombol di bawah agar validator dapat segera memprosesnya.</p>
                        </div>
                    @endif

                    <div class="ub-summary-actions">
                        @if(($canManageItems || $canResubmit) && $selectedItems->isNotEmpty())
                            <form method="post" action="{{ route('usulan-belanja.ajukan', $usulanBelanja->id) }}" data-rkbu-confirm data-confirm-title="Ajukan Usulan Belanja?" data-confirm-text="Usulan akan diteruskan ke validator sesuai workflow Usulan Belanja aktif.">
                                @csrf
                                <button class="ub-btn-primary ub-btn-block" type="submit">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4Z"/></svg>
                                    <span>{{ $canResubmit ? 'Ajukan Ulang ke Workflow' : 'Ajukan ke Workflow' }}</span>
                                </button>
                            </form>
                        @endif
                        @if($canCreateSpj)
                            <a class="ub-btn-primary ub-btn-block" href="{{ route('usulan-belanja.spj.create', $usulanBelanja->id) }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7m-7 4h7"/></svg>
                                <span>Buat SPJ</span>
                            </a>
                        @endif
                        @if($canPrint)
                            <a class="ub-btn-secondary" href="{{ route('usulan-belanja.print', $usulanBelanja->id) }}">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/></svg>
                                <span>Cetak Usulan</span>
                            </a>
                        @endif
                        <a class="ub-btn-secondary" href="{{ $backRoute }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg>
                            <span>Kembali ke Daftar</span>
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </main>
@endsection

@push('scripts')
    <script src="{{ asset('js/usulan-belanja-show.js') }}{{ is_file(public_path('js/usulan-belanja-show.js')) ? '?v=' . filemtime(public_path('js/usulan-belanja-show.js')) : '' }}" defer></script>
    <script src="{{ asset('js/rkbu-management.js') }}" defer></script>
@endpush
