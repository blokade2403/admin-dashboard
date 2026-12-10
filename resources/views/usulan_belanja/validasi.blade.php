@extends('layouts.admin')

@section('title', 'Validasi Usulan Belanja')
@section('breadcrumb', 'Proses / Usulan Belanja / Validasi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-barjas.css') }}">
    <style>
        .ub-validation-page{max-width:1540px;margin:0 auto;color:#172a47}
        .ub-validation-hero{display:flex;align-items:center;gap:15px;margin:0 0 17px;padding:20px 22px;border:1px solid #dfe8f3;border-radius:16px;background:linear-gradient(112deg,#fff,#f8fbff);box-shadow:0 3px 10px #10223d08}
        .ub-validation-hero h1{margin:0;color:#172a47;font-size:22px;letter-spacing:-.03em}
        .ub-validation-hero p{margin:5px 0 0;color:#71839c;font-size:12px;line-height:1.5}
        .ub-validation-count{display:grid;min-width:68px;height:52px;margin-left:auto;place-items:center;border:1px solid #d7e5ff;border-radius:12px;background:#eff6ff;color:#2563eb;font-size:20px;font-weight:800}
        .ub-validation-panel{overflow:hidden;border:1px solid #e0e8f2;border-radius:16px;background:#fff;box-shadow:0 3px 10px #10223d08}
        .ub-validation-filter{display:grid;grid-template-columns:repeat(3,minmax(150px,1fr)) auto auto;align-items:end;gap:10px;padding:13px 17px;border-bottom:1px solid #e8eef5;background:#fbfcfe}
        .ub-validation-filter label{display:grid;gap:5px;min-width:0}
        .ub-validation-filter label span{color:#526781;font-size:10px;font-weight:700}
        .ub-validation-filter select{box-sizing:border-box;width:100%;height:36px;padding:0 10px;border:1px solid #d5dfeb;border-radius:9px;background:#fff;color:#243953;font:11px Inter,system-ui,sans-serif}
        .ub-validation-filter button,.ub-validation-filter a{display:inline-flex;height:36px;align-items:center;justify-content:center;padding:0 13px;border:1px solid #2563eb;border-radius:9px;background:#2563eb;color:#fff;text-decoration:none;font-size:10px;font-weight:700}
        .ub-validation-filter a{border-color:#dbe5f1;background:#fff;color:#526781}
        .ub-validation-table{width:100%;min-width:1050px;border-collapse:collapse}
        .ub-validation-table th{padding:12px 13px;border-bottom:1px solid #e2e8f0;background:#f8fafc;color:#64748b;text-align:left;font-size:9px;font-weight:800;letter-spacing:.07em;text-transform:uppercase;white-space:nowrap}
        .ub-validation-table td{padding:13px;border-bottom:1px solid #edf1f6;color:#475569;font-size:11px;vertical-align:top}
        .ub-validation-table tbody tr:last-child td{border-bottom:0}
        .ub-validation-number{color:#60728b;font-variant-numeric:tabular-nums}
        .ub-validation-proposal strong,.ub-validation-proposal small{display:block}
        .ub-validation-proposal strong{color:#17345f;font-size:11px}
        .ub-validation-proposal small{margin-top:4px;color:#71839c;font-size:10px}
        .ub-validation-actions{display:grid;min-width:230px;gap:7px}
        .ub-validation-actions select,.ub-validation-actions textarea{width:100%;box-sizing:border-box;padding:8px 9px;border:1px solid #d5dfeb;border-radius:8px;background:#fff;color:#243953;font:10px Inter,system-ui,sans-serif}
        .ub-validation-actions textarea{min-height:54px;resize:vertical}
        .ub-validation-actions button{height:32px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-size:10px;font-weight:750;cursor:pointer}
        .ub-validation-actions button:hover{background:#1d4ed8}
        .ub-validation-empty{padding:32px 14px;color:#8392a8;text-align:center}
        .ub-validation-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 16px;border-top:1px solid #edf1f6;background:#fbfcfe;color:#72839b;font-size:10px}
        .ub-validation-footer nav p{margin:0}
        .ub-validation-footer a{color:#526781;text-decoration:none}
        @media(max-width:760px){.ub-validation-filter{grid-template-columns:1fr 1fr}.ub-validation-filter label:first-child{grid-column:1/-1}.ub-validation-footer{align-items:flex-start;flex-direction:column}.ub-validation-count{height:44px;min-width:52px}}
    </style>
@endpush

@section('content')
    <main class="rkbu-management rb-page ub-validation-page">
        <nav class="rb-tabs" aria-label="Navigasi Usulan Belanja">
            <a href="{{ route('usulan-belanja.index') }}">Daftar Usulan</a>
            <a class="is-current" href="{{ route('usulan-belanja.validasi.index') }}">Validasi</a>
        </nav>

        <header class="ub-validation-hero">
            <div>
                <h1>Validasi Usulan Belanja</h1>
                <p>Periksa usulan yang menunggu keputusan Anda. Persetujuan meneruskan usulan ke validator berikutnya.</p>
            </div>
            <span class="ub-validation-count" aria-label="Jumlah usulan menunggu validasi">{{ number_format($usulans->total(), 0, ',', '.') }}</span>
        </header>

        @if (session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="rm-alert error" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif

        <section class="ub-validation-panel" aria-label="Daftar usulan menunggu validasi">
            <form method="get" action="{{ route('usulan-belanja.validasi.index') }}" class="ub-validation-filter">
                <label><span>Jenis Kategori</span><select name="jenis_kategori_rkbu_id">
                    <option value="">Semua jenis kategori</option>
                    @foreach ($jenisKategoriRkbus as $jenis)
                        <option value="{{ $jenis->id_jenis_kategori_rkbu }}" @selected(request('jenis_kategori_rkbu_id') === $jenis->id_jenis_kategori_rkbu)>{{ $jenis->nama_jenis_kategori_rkbu }}</option>
                    @endforeach
                </select></label>
                <label><span>Subkategori</span><select name="sub_kategori_rkbu_id">
                    <option value="">Semua subkategori</option>
                    @foreach ($subKategoriRkbus as $subkategori)
                        <option value="{{ $subkategori->id_sub_kategori_rkbu }}" @selected(request('sub_kategori_rkbu_id') === $subkategori->id_sub_kategori_rkbu)>{{ $subkategori->nama_sub_kategori_rkbu }}</option>
                    @endforeach
                </select></label>
                <label><span>Pengusul</span><select name="pengusul_id">
                    <option value="">Semua pengusul</option>
                    @foreach ($pengusuls as $pengusul)
                        <option value="{{ $pengusul->user_id }}" @selected(request('pengusul_id') === $pengusul->user_id)>{{ $pengusul->nama_pengusul ?: $pengusul->pengusul?->nama ?? 'Pengusul' }}</option>
                    @endforeach
                </select></label>
                <button type="submit">Terapkan Filter</button>
                <a href="{{ route('usulan-belanja.validasi.index') }}">Reset</a>
            </form>

            <div class="rb-table-scroll">
                <table class="ub-validation-table">
                    <thead><tr><th>No.</th><th>Usulan &amp; Subkategori</th><th>Pengusul</th><th>Sumber Dana</th><th class="right">Total</th><th>Keputusan</th></tr></thead>
                    <tbody>
                        @forelse ($usulans as $usulan)
                            @php($subcategory = $usulan->rkbu?->subKategoriRkbu)
                            <tr>
                                <td class="ub-validation-number">{{ $usulans->firstItem() + $loop->index }}</td>
                                <td class="ub-validation-proposal">
                                    <strong><a href="{{ route('usulan-belanja.show', $usulan->id) }}">{{ $usulan->no_usulan_belanja }}</a></strong>
                                    <small>{{ $subcategory?->kode_sub_kategori_rkbu }} {{ $subcategory?->nama_sub_kategori_rkbu ?? 'Subkategori RKBU' }}</small>
                                </td>
                                <td>{{ $usulan->nama_pengusul ?: $usulan->pengusul?->nama ?? 'Pengusul' }}</td>
                                <td>{{ $usulan->sumberDana?->nama_sumber_dana ?? 'Belum ditentukan' }}</td>
                                <td class="right"><strong>Rp {{ number_format((float) $usulan->total_nominal, 0, ',', '.') }}</strong></td>
                                <td>
                                    <form class="ub-validation-actions" method="post" action="{{ route('usulan-belanja.validasi.proses', $usulan->id) }}">
                                        @csrf
                                        <select name="aksi" aria-label="Keputusan untuk {{ $usulan->no_usulan_belanja }}" required>
                                            <option value="approved">Setujui</option>
                                            <option value="revision">Minta revisi</option>
                                            <option value="rejected">Tolak</option>
                                        </select>
                                        <textarea name="catatan" maxlength="5000" placeholder="Catatan (wajib untuk revisi atau penolakan)"></textarea>
                                        <button type="submit">Simpan Keputusan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="ub-validation-empty">Tidak ada usulan yang menunggu validasi Anda.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <footer class="ub-validation-footer">
                <span>Menampilkan {{ $usulans->firstItem() ?? 0 }}–{{ $usulans->lastItem() ?? 0 }} dari {{ number_format($usulans->total(), 0, ',', '.') }} usulan</span>
                {{ $usulans->links() }}
            </footer>
        </section>
    </main>
@endsection
