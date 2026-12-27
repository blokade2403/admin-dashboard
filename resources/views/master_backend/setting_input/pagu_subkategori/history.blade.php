@extends('layouts.admin')

@section('title', 'Riwayat Pagu Sub Kategori')
@section('breadcrumb', 'Administrator / Konfigurasi / Setting Input / Riwayat Pagu Sub Kategori')

@push('styles')
    <style>
        .psh-page{max-width:1480px;margin:0 auto;padding:8px 0 30px;color:#172b4d}
        .psh-head{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;margin-bottom:22px}
        .psh-heading{display:flex;align-items:flex-start;gap:14px}
        .psh-icon{display:grid;place-items:center;width:48px;height:48px;flex:none;border-radius:15px;background:#edf3ff;color:#365fcb}
        .psh-icon svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .psh-eyebrow{display:block;margin:1px 0 5px;color:#5274c8;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase}
        .psh-head h1{margin:0;color:#172b4d;font-size:clamp(24px,3vw,32px);font-weight:800;line-height:1.2}
        .psh-head p{margin:7px 0 0;color:#718198;font-size:13px;line-height:1.6}
        .psh-actions{display:flex;gap:9px;flex-wrap:wrap}
        .psh-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 15px;border:1px solid #dce4f0;border-radius:11px;background:#fff;color:#344767;text-decoration:none;font-size:12px;font-weight:750;transition:.18s ease}
        .psh-button:hover{border-color:#b9c9e6;background:#f8faff;color:#244caa;transform:translateY(-1px)}
        .psh-button svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .psh-overview{display:grid;grid-template-columns:minmax(0,1.5fr) repeat(2,minmax(170px,.7fr));gap:13px;margin-bottom:17px}
        .psh-card,.psh-panel{border:1px solid #e5eaf2;border-radius:16px;background:#fff;box-shadow:0 8px 24px rgba(35,57,91,.045)}
        .psh-card{padding:17px 19px;min-width:0}
        .psh-card-label{display:block;margin-bottom:9px;color:#77869b;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .psh-category{display:flex;align-items:center;gap:11px;min-width:0}
        .psh-category-mark{display:grid;place-items:center;width:37px;height:37px;flex:none;border-radius:12px;background:#f1f5fb;color:#55719f;font-size:12px;font-weight:850}
        .psh-category-name{overflow:hidden;color:#20334f;font-size:14px;font-weight:750;text-overflow:ellipsis;white-space:nowrap}
        .psh-category-code{margin-top:3px;color:#8592a5;font-size:11px}
        .psh-source{display:inline-flex;align-items:center;gap:7px;color:#20334f;font-size:15px;font-weight:800}
        .psh-source:before{width:8px;height:8px;border-radius:50%;background:{{ $paguSubkategori->jenis_sumber_dana === 'BLUD' ? '#3974d8' : '#d59a18' }};content:''}
        .psh-amount{color:#20334f;font-size:17px;font-weight:850;letter-spacing:-.02em}
        .psh-panel{overflow:hidden}
        .psh-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:18px 21px;border-bottom:1px solid #edf1f6}
        .psh-panel-head h2{margin:0;color:#20334f;font-size:16px;font-weight:800}
        .psh-count{padding:5px 9px;border-radius:999px;background:#f1f5fb;color:#60728d;font-size:11px;font-weight:750;white-space:nowrap}
        .psh-table-wrap{overflow-x:auto}
        .psh-table{width:100%;border-collapse:collapse;min-width:790px}
        .psh-table th{padding:12px 17px;background:#fafbfd;color:#7a899d;font-size:10px;font-weight:800;letter-spacing:.07em;text-align:left;text-transform:uppercase;white-space:nowrap}
        .psh-table td{padding:15px 17px;border-top:1px solid #edf1f6;color:#52647d;font-size:12px;vertical-align:top}
        .psh-table tbody tr:hover{background:#fbfcff}
        .psh-date{color:#334963!important;font-weight:700;white-space:nowrap}
        .psh-time{display:block;margin-top:3px;color:#9aa5b4;font-size:10px;font-weight:500}
        .psh-badge{display:inline-flex;align-items:center;padding:5px 9px;border-radius:999px;background:#edf3ff;color:#365fcb;font-size:10px;font-weight:800;white-space:nowrap}
        .psh-badge.is-create{background:#e9f7ef;color:#258052}
        .psh-badge.is-delete{background:#fff0ed;color:#aa473c}
        .psh-money{color:#263a59;font-weight:750;white-space:nowrap}
        .psh-reason{max-width:250px;color:#718198;line-height:1.55}
        .psh-user{color:#344767;font-weight:700;white-space:nowrap}
        .psh-empty{padding:48px 18px;text-align:center}
        .psh-empty-icon{display:grid;place-items:center;width:46px;height:46px;margin:0 auto 12px;border-radius:15px;background:#f1f5fb;color:#7b8ca4}
        .psh-empty-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .psh-empty strong{display:block;margin-bottom:5px;color:#2c405e;font-size:14px}
        .psh-empty span{color:#8794a6;font-size:12px}
        @media(max-width:900px){.psh-overview{grid-template-columns:1fr 1fr}.psh-card:first-child{grid-column:1/-1}}
        @media(max-width:600px){.psh-page{padding-top:0}.psh-head{display:block}.psh-heading{gap:10px}.psh-icon{width:42px;height:42px}.psh-head h1{font-size:23px}.psh-actions{margin:14px 0 0 52px}.psh-overview{gap:9px}.psh-card{padding:14px}.psh-card:first-child{grid-column:1/-1}.psh-amount{font-size:14px}.psh-panel-head{padding:15px}.psh-table th,.psh-table td{padding-right:13px;padding-left:13px}}
    </style>
@endpush

@section('content')
    @php
        $subKategori = $paguSubkategori->subKategoriRkbu;
    @endphp
    <main class="psh-page">
        <header class="psh-head">
            <div class="psh-heading">
                <span class="psh-icon" aria-hidden="true"><svg><use href="#icon-clock" /></svg></span>
                <div>
                    <span class="psh-eyebrow">SETTING INPUT · AUDIT PERUBAHAN</span>
                    <h1>Riwayat Pagu Sub Kategori</h1>
                    <p>Catatan perubahan alokasi pagu untuk sub kategori ini.</p>
                </div>
            </div>
            <nav class="psh-actions" aria-label="Aksi riwayat">
                <a class="psh-button" href="{{ route('pagu_subkategori.index', ['tahun_anggaran_id' => $paguSubkategori->tahun_anggaran_id]) }}">
                    <svg><use href="#icon-arrow-left" /></svg>Kembali ke daftar
                </a>
            </nav>
        </header>

        <section class="psh-overview" aria-label="Informasi pagu">
            <article class="psh-card">
                <span class="psh-card-label">Sub kategori</span>
                <div class="psh-category">
                    <span class="psh-category-mark">{{ strtoupper(substr((string) ($subKategori?->kode_sub_kategori_rkbu ?? 'SK'), 0, 2)) }}</span>
                    <div style="min-width:0">
                        <div class="psh-category-name">{{ $subKategori?->nama_sub_kategori_rkbu ?? 'Sub kategori tidak tersedia' }}</div>
                        <div class="psh-category-code">{{ $subKategori?->kode_sub_kategori_rkbu ?? 'Kode tidak tersedia' }}</div>
                    </div>
                </div>
            </article>
            <article class="psh-card">
                <span class="psh-card-label">Sumber dana</span>
                <div class="psh-source">{{ $paguSubkategori->jenis_sumber_dana }}</div>
            </article>
            <article class="psh-card">
                <span class="psh-card-label">Pagu saat ini</span>
                <div class="psh-amount">Rp {{ number_format((float) $paguSubkategori->jumlah_pagu, 0, ',', '.') }}</div>
            </article>
        </section>

        <section class="psh-panel" aria-labelledby="pshHistoryTitle">
            <div class="psh-panel-head">
                <h2 id="pshHistoryTitle">Aktivitas perubahan</h2>
                <span class="psh-count">{{ $history->count() }} catatan</span>
            </div>
            @if ($history->isEmpty())
                <div class="psh-empty">
                    <span class="psh-empty-icon" aria-hidden="true"><svg><use href="#icon-clock" /></svg></span>
                    <strong>Belum ada riwayat perubahan</strong>
                    <span>Aktivitas perubahan pagu akan tercatat di halaman ini.</span>
                </div>
            @else
                <div class="psh-table-wrap">
                    <table class="psh-table">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Aktivitas</th>
                                <th>Pagu sebelum</th>
                                <th>Pagu sesudah</th>
                                <th>Fase</th>
                                <th>Alasan</th>
                                <th>Diubah oleh</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $item)
                                <tr>
                                    <td class="psh-date">{{ $item->created_at?->format('d M Y') ?? '-' }}<span class="psh-time">{{ $item->created_at?->format('H:i') ?? '' }}</span></td>
                                    <td><span class="psh-badge {{ $item->aksi === 'dibuat' ? 'is-create' : ($item->aksi === 'dihapus' ? 'is-delete' : '') }}">{{ ucfirst($item->aksi) }}</span></td>
                                    <td class="psh-money">{{ $item->pagu_sebelum === null ? '—' : 'Rp ' . number_format((float) $item->pagu_sebelum, 0, ',', '.') }}</td>
                                    <td class="psh-money">{{ $item->pagu_sesudah === null ? '—' : 'Rp ' . number_format((float) $item->pagu_sesudah, 0, ',', '.') }}</td>
                                    <td>{{ $item->fase ?: '—' }}</td>
                                    <td class="psh-reason">{{ $item->alasan ?: '—' }}</td>
                                    <td class="psh-user">{{ $item->user?->nama ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>
@endsection
