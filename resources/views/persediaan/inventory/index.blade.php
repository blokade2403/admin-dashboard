@extends('layouts.admin')

@section('title', $title)
@section('breadcrumb', 'Persediaan / ' . $title)

@push('styles')
<style>
    .inv-page {
        max-width: 1400px;
        margin: 0 auto;
        display: grid;
        gap: 20px;
        padding-bottom: 28px;
    }
    .inv-alert {
        padding: 12px 16px;
        border-radius: 12px;
        font-size: 13.5px;
        font-weight: 600;
        border: 1px solid;
    }
    .inv-alert.success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
    .inv-alert.error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

    .inv-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        padding: 6px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }
    .inv-tab {
        padding: 8px 14px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        transition: all 0.15s ease;
    }
    .inv-tab:hover { background: #f1f5f9; color: #0f172a; }
    .inv-tab.is-active { background: #2563eb; color: #ffffff; box-shadow: 0 2px 8px rgba(37, 99, 235, 0.25); }

    .inv-hero {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 20px 24px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
    }
    .inv-hero h1 { margin: 2px 0 0; font-size: 22px; font-weight: 800; color: #0f172a; }
    .inv-eyebrow { margin: 0; font-size: 11px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #2563eb; }
    .inv-subtitle { margin: 4px 0 0; font-size: 13px; color: #64748b; }

    .inv-kpis {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }
    .inv-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 18px 20px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .inv-kpi-label { font-size: 12px; font-weight: 600; color: #64748b; }
    .inv-kpi-value { margin-top: 6px; font-size: 24px; font-weight: 800; color: #0f172a; line-height: 1.2; }
    .inv-kpi-value.blue { color: #1d4ed8; }
    .inv-kpi-value.amber { color: #b45309; }
    .inv-kpi-value.emerald { color: #047857; }
    .inv-kpi-foot { margin-top: 4px; font-size: 11.5px; color: #94a3b8; }

    .inv-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .inv-card-head {
        padding: 16px 20px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .inv-card-head h2 { margin: 0; font-size: 16px; font-weight: 800; color: #0f172a; }
    .inv-card-head p { margin: 2px 0 0; font-size: 12.5px; color: #64748b; }
    .inv-card-body { padding: 18px 20px; }

    .inv-filters {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: end;
    }
    .inv-field {
        display: grid;
        gap: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
    }
    .inv-input, .inv-select, .inv-textarea {
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
        min-width: 160px;
    }
    .inv-textarea {
        height: auto;
        padding: 8px 12px;
        min-height: 68px;
        resize: vertical;
    }
    .inv-input:focus, .inv-select:focus, .inv-textarea:focus {
        outline: none;
        border-color: #2563eb;
        box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
    }

    .inv-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 38px;
        padding: 0 14px;
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .inv-btn:hover { background: #f8fafc; border-color: #cbd5e1; }
    .inv-btn.primary { background: #2563eb; border-color: #2563eb; color: #ffffff; }
    .inv-btn.primary:hover { background: #1d4ed8; }
    .inv-btn.success { background: #059669; border-color: #059669; color: #ffffff; }
    .inv-btn.success:hover { background: #047857; }
    .inv-btn.danger { background: #dc2626; border-color: #dc2626; color: #ffffff; }
    .inv-btn.danger:hover { background: #b91c1c; }
    .inv-btn.sm { height: 32px; padding: 0 10px; font-size: 12px; border-radius: 8px; }

    .inv-table-wrap { width: 100%; overflow-x: auto; }
    .inv-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .inv-table th {
        padding: 11px 14px;
        text-align: left;
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #475569;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .inv-table td {
        padding: 11px 14px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: top;
    }
    .inv-table tbody tr:hover { background: #f8fafc; }
    .inv-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .inv-muted { font-size: 11.5px; color: #64748b; }

    .inv-badge {
        display: inline-flex;
        align-items: center;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 700;
        white-space: nowrap;
    }
    .inv-badge.masuk { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
    .inv-badge.keluar { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .inv-badge.opname { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
    .inv-badge.menunggu { background: #fef3c7; color: #92400e; }
    .inv-badge.disetujui { background: #d1fae5; color: #065f46; }
    .inv-badge.ditolak { background: #fee2e2; color: #991b1b; }

    .inv-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 12px;
        align-items: end;
    }
    .inv-inline-form {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        align-items: center;
    }
    .inv-inline-form .inv-input { height: 32px; min-width: 90px; width: 100px; font-size: 12px; padding: 0 8px; }

    .inv-pagination { padding: 14px 20px; border-top: 1px solid #f1f5f9; }
    .inv-empty { padding: 28px; text-align: center; color: #94a3b8; font-size: 13px; }

    @media (max-width: 1024px) {
        .inv-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 600px) {
        .inv-kpis { grid-template-columns: 1fr; }
    }
</style>
@endpush

@section('content')
<main class="inv-page">
    @if (session('success'))
        <div class="inv-alert success" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="inv-alert error" role="alert">
            <ul style="margin:0;padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <nav class="inv-tabs" aria-label="Navigasi Inventaris Persediaan">
        <a class="inv-tab {{ $page === 'overview' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.index') }}">Ringkasan</a>
        @if ($canManage)
            <a class="inv-tab {{ $page === 'barang_masuk' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.barang-masuk') }}">Barang Masuk</a>
        @endif
        <a class="inv-tab {{ $page === 'stok' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.stok') }}">Stok Barang</a>
        <a class="inv-tab {{ $page === 'permintaan' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.permintaan') }}">Permintaan Barang</a>
        @if ($canManage)
            <a class="inv-tab {{ $page === 'opname' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.opname') }}">Stok Opname</a>
        @endif
        <a class="inv-tab {{ $page === 'laporan' ? 'is-active' : '' }}" href="{{ route('persediaan.inventory.laporan') }}">Laporan Mutasi</a>
    </nav>

    <header class="inv-hero">
        <div>
            <p class="inv-eyebrow">Manajemen Persediaan</p>
            <h1>{{ $title }}</h1>
            <p class="inv-subtitle">Pantau stok barang, penerimaan dari SPJ/usulan belanja, permintaan unit, opname, dan kartu stok.</p>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <a class="inv-btn" href="{{ route('persediaan.inventory.stok-pdf', request()->only(['sub_kategori_rkbu_id', 'search'])) }}">Cetak PDF Stok</a>
            <a class="inv-btn" target="_blank" rel="noopener noreferrer" href="{{ route('persediaan.inventory.stok-kartu-filter', request()->only(['jenis', 'barang', 'dari', 'sampai', 'unit_id', 'unit_peminta_id'])) }}">Cetak Kartu Stok</a>
        </div>
    </header>

    <section class="inv-kpis">
        <article class="inv-kpi">
            <div class="inv-kpi-label">Total Item Persediaan</div>
            <div class="inv-kpi-value blue">{{ number_format($totalItems, 0, ',', '.') }}</div>
            <div class="inv-kpi-foot">Item aktif terdata</div>
        </article>
        <article class="inv-kpi">
            <div class="inv-kpi-label">Nilai Persediaan</div>
            <div class="inv-kpi-value emerald">Rp {{ number_format((float) $inventoryValue, 0, ',', '.') }}</div>
            <div class="inv-kpi-foot">Termasuk PPN</div>
        </article>
        <article class="inv-kpi">
            <div class="inv-kpi-label">Menunggu Penerimaan</div>
            <div class="inv-kpi-value amber">{{ number_format($incomingPending, 0, ',', '.') }}</div>
            <div class="inv-kpi-foot">Item SPJ belum diterima penuh</div>
        </article>
        <article class="inv-kpi">
            <div class="inv-kpi-label">Permintaan Menunggu</div>
            <div class="inv-kpi-value">{{ number_format($pendingRequests, 0, ',', '.') }}</div>
            <div class="inv-kpi-foot">{{ number_format($transactionCount, 0, ',', '.') }} total transaksi</div>
        </article>
    </section>

    @if ($page === 'overview')
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Mutasi Terbaru</h2>
                    <p>8 transaksi persediaan terakhir.</p>
                </div>
                <a class="inv-btn sm" href="{{ route('persediaan.inventory.laporan') }}">Lihat Semua Mutasi</a>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="inv-num">Jumlah</th>
                            <th class="inv-num">Stok Sebelum</th>
                            <th class="inv-num">Stok Sesudah</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trx)
                            <tr>
                                <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($trx->tanggal)->format('d/m/Y') }}</td>
                                <td>
                                    <strong>{{ $trx->item?->nama_barang ?? '-' }}</strong>
                                    <div class="inv-muted">{{ $trx->item?->kode_barang ?? '' }}</div>
                                </td>
                                <td><span class="inv-badge {{ $trx->jenis }}">{{ ucfirst($trx->jenis) }}</span></td>
                                <td class="inv-num">{{ number_format((float) $trx->jumlah, 2, ',', '.') }}</td>
                                <td class="inv-num">{{ number_format((float) $trx->stok_sebelum, 2, ',', '.') }}</td>
                                <td class="inv-num"><strong>{{ number_format((float) $trx->stok_sesudah, 2, ',', '.') }}</strong></td>
                                <td>{{ $trx->keterangan ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="inv-empty">Belum ada transaksi persediaan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($page === 'barang_masuk' && $canManage)
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Penerimaan Barang dari SPJ / Usulan Belanja</h2>
                    <p>Catat barang masuk berdasarkan SPJ persediaan yang sudah diverifikasi pengurus barang.</p>
                </div>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>No. Surat Pesanan</th>
                            <th>Nama Barang</th>
                            <th class="inv-num">Volume</th>
                            <th class="inv-num">Diterima</th>
                            <th class="inv-num">Sisa</th>
                            <th>Catat Penerimaan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sources as $source)
                            <tr>
                                <td>
                                    <strong>{{ $source->no_surat_pesanan ?? '-' }}</strong>
                                    <div class="inv-muted">{{ $source->tgl_verif_pengurus_barang ?? '' }}</div>
                                </td>
                                <td>
                                    <strong>{{ $source->nama_barang }}</strong>
                                    <div class="inv-muted">{{ $source->spesifikasi ?? '' }}</div>
                                </td>
                                <td class="inv-num">{{ number_format((float) $source->volume, 2, ',', '.') }} {{ $source->satuan }}</td>
                                <td class="inv-num">{{ number_format((float) $source->received_quantity, 2, ',', '.') }}</td>
                                <td class="inv-num"><strong>{{ number_format((float) $source->remaining_quantity, 2, ',', '.') }}</strong></td>
                                <td>
                                    @if ($source->remaining_quantity > 0)
                                        <form method="POST" action="{{ route('persediaan.inventory.receive') }}" class="inv-inline-form">
                                            @csrf
                                            <input type="hidden" name="spj_detail_id" value="{{ $source->spj_detail_id }}">
                                            <input class="inv-input" type="number" name="jumlah" step="0.01" min="0.01" max="{{ $source->remaining_quantity }}" value="{{ $source->remaining_quantity }}" required>
                                            <input class="inv-input" type="date" name="tanggal" value="{{ now()->toDateString() }}" style="width:130px;" required>
                                            <button class="inv-btn primary sm" type="submit">Terima</button>
                                        </form>
                                    @else
                                        <span class="inv-badge masuk">Lengkap</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="inv-empty">Belum ada sumber belanja persediaan yang siap diterima.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Barang Masuk Non-Usulan</h2>
                    <p>Tambahkan stok barang persediaan di luar SPJ/usulan belanja.</p>
                </div>
            </div>
            <div class="inv-card-body">
                <form method="POST" action="{{ route('persediaan.inventory.receive-external') }}" class="inv-form-grid">
                    @csrf
                    <label class="inv-field">
                        Nama Barang *
                        <input class="inv-input" type="text" name="nama_barang" required placeholder="Contoh: Kertas A4 80gr">
                    </label>
                    <label class="inv-field">
                        Sub Kategori RKBU
                        <select class="inv-select" name="sub_kategori_rkbu_id">
                            <option value="">-- Pilih --</option>
                            @foreach ($subcategories as $sub)
                                <option value="{{ $sub->id_sub_kategori_rkbu }}">{{ $sub->kode_sub_kategori_rkbu }} - {{ $sub->nama_sub_kategori_rkbu }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="inv-field">
                        Satuan *
                        <input class="inv-input" type="text" name="satuan" required placeholder="Rim / Box / Pcs">
                    </label>
                    <label class="inv-field">
                        Jumlah *
                        <input class="inv-input" type="number" name="jumlah" step="0.01" min="0.01" required>
                    </label>
                    <label class="inv-field">
                        Harga Satuan
                        <input class="inv-input" type="number" name="harga_satuan" step="0.01" min="0" value="0">
                    </label>
                    <label class="inv-field">
                        Tanggal *
                        <input class="inv-input" type="date" name="tanggal" value="{{ now()->toDateString() }}" required>
                    </label>
                    <label class="inv-field">
                        Keterangan
                        <input class="inv-input" type="text" name="keterangan" placeholder="Opsional">
                    </label>
                    <div>
                        <button class="inv-btn primary" type="submit">Simpan Barang Masuk</button>
                    </div>
                </form>
            </div>
        </section>
    @endif

    @if ($page === 'stok')
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Daftar Stok Barang</h2>
                    <p>Filter berdasarkan sub kategori atau cari nama/kode barang.</p>
                </div>
                <form method="GET" action="{{ route('persediaan.inventory.stok') }}" class="inv-filters">
                    <select class="inv-select" name="sub_kategori_rkbu_id">
                        <option value="">Semua Sub Kategori</option>
                        @foreach ($subcategories as $sub)
                            <option value="{{ $sub->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $sub->id_sub_kategori_rkbu)>
                                {{ $sub->kode_sub_kategori_rkbu }} - {{ $sub->nama_sub_kategori_rkbu }}
                            </option>
                        @endforeach
                    </select>
                    <input class="inv-input" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama / kode barang...">
                    <button class="inv-btn primary" type="submit">Filter</button>
                </form>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th>Sub Kategori</th>
                            <th>Unit</th>
                            <th class="inv-num">Stok</th>
                            <th class="inv-num">Harga Satuan</th>
                            <th class="inv-num">Nilai (incl. PPN)</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            @php($nilai = (float) $item->stok * (float) ($item->harga_satuan ?? 0) * (1 + (float) ($item->ppn ?? 0) / 100))
                            <tr>
                                <td style="white-space:nowrap;"><code>{{ $item->kode_barang }}</code></td>
                                <td>
                                    <strong>{{ $item->nama_barang }}</strong>
                                    @if ($item->spesifikasi)<div class="inv-muted">{{ $item->spesifikasi }}</div>@endif
                                </td>
                                <td>{{ $item->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '—' }}</td>
                                <td>{{ $item->unit?->nama_unit ?? '—' }}</td>
                                <td class="inv-num"><strong>{{ number_format((float) $item->stok, 2, ',', '.') }}</strong> {{ $item->satuan }}</td>
                                <td class="inv-num">Rp {{ number_format((float) ($item->harga_satuan ?? 0), 0, ',', '.') }}</td>
                                <td class="inv-num">Rp {{ number_format($nilai, 0, ',', '.') }}</td>
                                <td>
                                    <a class="inv-btn sm" target="_blank" rel="noopener noreferrer" href="{{ route('persediaan.inventory.stok-kartu', $item->id) }}">Kartu Stok</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="inv-empty">Data stok barang tidak ditemukan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="inv-pagination">{{ $items->links() }}</div>
        </section>
    @endif

    @if ($page === 'permintaan')
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Ajukan Permintaan Barang</h2>
                    <p>Pilih barang yang tersedia dan jumlah yang dibutuhkan unit Anda.</p>
                </div>
            </div>
            <div class="inv-card-body">
                <form method="POST" action="{{ route('persediaan.inventory.request') }}" class="inv-form-grid">
                    @csrf
                    <label class="inv-field">
                        Barang *
                        <select class="inv-select" name="persediaan_item_id" required>
                            <option value="">-- Pilih Barang --</option>
                            @foreach ($requestableItems as $reqItem)
                                <option value="{{ $reqItem->id }}">{{ $reqItem->nama_barang }} (Stok: {{ number_format((float) $reqItem->stok, 2, ',', '.') }} {{ $reqItem->satuan }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="inv-field">
                        Jumlah *
                        <input class="inv-input" type="number" name="jumlah" step="0.01" min="0.01" required>
                    </label>
                    <label class="inv-field">
                        Keperluan / Keterangan
                        <input class="inv-input" type="text" name="keterangan" placeholder="Keperluan unit...">
                    </label>
                    <div>
                        <button class="inv-btn primary" type="submit">Kirim Permintaan</button>
                    </div>
                </form>
            </div>
        </section>

        <section class="inv-card">
            <div class="inv-card-head">
                <div><h2>Daftar Permintaan Barang</h2></div>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Pemohon</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($requests as $req)
                            @php($stClass = match(strtolower((string) $req->status)) { 'disetujui' => 'disetujui', 'ditolak' => 'ditolak', default => 'menunggu' })
                            <tr>
                                <td style="white-space:nowrap;">{{ $req->created_at?->format('d/m/Y H:i') }}</td>
                                <td>{{ $req->requester?->nama ?? '—' }}</td>
                                <td class="inv-num">{{ number_format((float) ($req->jumlah ?? 0), 2, ',', '.') }}</td>
                                <td><span class="inv-badge {{ $stClass }}">{{ $req->status }}</span></td>
                                <td>{{ $req->keterangan ?: '—' }}</td>
                                <td>
                                    @if ($canManage && $req->status === 'Menunggu')
                                        <div class="inv-inline-form">
                                            <form method="POST" action="{{ route('persediaan.inventory.approve', $req->id) }}">
                                                @csrf
                                                <button class="inv-btn success sm" type="submit">Setujui</button>
                                            </form>
                                            <form method="POST" action="{{ route('persediaan.inventory.reject', $req->id) }}">
                                                @csrf
                                                <button class="inv-btn danger sm" type="submit">Tolak</button>
                                            </form>
                                        </div>
                                    @elseif ($req->status === 'Disetujui' && ! $req->pickup_confirmed_at)
                                        <form method="POST" action="{{ route('persediaan.inventory.pickup', $req->id) }}">
                                            @csrf
                                            <button class="inv-btn primary sm" type="submit">Konfirmasi Terima</button>
                                        </form>
                                    @else
                                        <span class="inv-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="inv-empty">Belum ada permintaan barang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($requests, 'links'))
                <div class="inv-pagination">{{ $requests->links() }}</div>
            @endif
        </section>
    @endif

    @if ($page === 'opname' && $canManage)
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Stok Opname</h2>
                    <p>Sesuaikan stok tercatat dengan hasil perhitungan fisik di gudang.</p>
                </div>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Barang</th>
                            <th class="inv-num">Stok Sistem</th>
                            <th>Stok Fisik Baru &amp; Simpan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            <tr>
                                <td><code>{{ $item->kode_barang }}</code></td>
                                <td><strong>{{ $item->nama_barang }}</strong></td>
                                <td class="inv-num">{{ number_format((float) $item->stok, 2, ',', '.') }} {{ $item->satuan }}</td>
                                <td>
                                    <form method="POST" action="{{ route('persediaan.inventory.stocktake', $item->id) }}" class="inv-inline-form">
                                        @csrf
                                        <input class="inv-input" type="number" name="stok_fisik" step="0.01" min="0" value="{{ (float) $item->stok }}" required>
                                        <input class="inv-input" type="date" name="tanggal" value="{{ now()->toDateString() }}" style="width:130px;" required>
                                        <input class="inv-input" type="text" name="keterangan" placeholder="Catatan opname" style="width:160px;">
                                        <button class="inv-btn primary sm" type="submit">Simpan Opname</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="inv-empty">Belum ada data barang untuk opname.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="inv-pagination">{{ $items->links() }}</div>
        </section>
    @endif

    @if ($page === 'laporan')
        <section class="inv-card">
            <div class="inv-card-head">
                <div>
                    <h2>Laporan Mutasi Persediaan</h2>
                    <p>Filter berdasarkan jenis transaksi, barang, dan rentang tanggal.</p>
                </div>
                <form method="GET" action="{{ route('persediaan.inventory.laporan') }}" class="inv-filters">
                    <select class="inv-select" name="jenis" style="min-width:130px;">
                        <option value="">Semua Jenis</option>
                        <option value="masuk" @selected(request('jenis') === 'masuk')>Masuk</option>
                        <option value="keluar" @selected(request('jenis') === 'keluar')>Keluar</option>
                        <option value="opname" @selected(request('jenis') === 'opname')>Opname</option>
                    </select>
                    <input class="inv-input" type="search" name="barang" value="{{ request('barang') }}" placeholder="Nama / kode barang">
                    <input class="inv-input" type="date" name="dari" value="{{ request('dari') }}" style="min-width:140px;">
                    <input class="inv-input" type="date" name="sampai" value="{{ request('sampai') }}" style="min-width:140px;">
                    <button class="inv-btn primary" type="submit">Filter</button>
                </form>
            </div>
            <div class="inv-table-wrap">
                <table class="inv-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jenis</th>
                            <th class="inv-num">Jumlah</th>
                            <th class="inv-num">Sebelum</th>
                            <th class="inv-num">Sesudah</th>
                            <th>Keterangan</th>
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $trx)
                            <tr>
                                <td style="white-space:nowrap;">{{ \Carbon\Carbon::parse($trx->tanggal)->format('d/m/Y') }}</td>
                                <td>
                                    <strong>{{ $trx->item?->nama_barang ?? '-' }}</strong>
                                    <div class="inv-muted">{{ $trx->item?->kode_barang ?? '' }}</div>
                                </td>
                                <td><span class="inv-badge {{ $trx->jenis }}">{{ ucfirst($trx->jenis) }}</span></td>
                                <td class="inv-num">{{ number_format((float) $trx->jumlah, 2, ',', '.') }}</td>
                                <td class="inv-num">{{ number_format((float) $trx->stok_sebelum, 2, ',', '.') }}</td>
                                <td class="inv-num"><strong>{{ number_format((float) $trx->stok_sesudah, 2, ',', '.') }}</strong></td>
                                <td>{{ $trx->keterangan ?: '—' }}</td>
                                <td>{{ $trx->actor?->nama ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="inv-empty">Tidak ada data mutasi sesuai filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if (method_exists($transactions, 'links'))
                <div class="inv-pagination">{{ $transactions->links() }}</div>
            @endif
        </section>
    @endif
</main>
@endsection
