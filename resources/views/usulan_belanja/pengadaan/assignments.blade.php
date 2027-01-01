@extends('layouts.admin')
@section('title', 'Penugasan Pendukung PPK')
@section('breadcrumb', 'Pengadaan / Penugasan Pendukung PPK')
@push('styles')
<style>
.ppk-assignments{max-width:1320px;margin:0 auto;color:#172a47}.ppk-assignments *{box-sizing:border-box}.ppa-head,.ppa-card{border:1px solid #dfe8f3;border-radius:15px;background:#fff;box-shadow:0 3px 12px #10223d08}.ppa-head{display:flex;align-items:center;gap:14px;margin-bottom:14px;padding:18px}.ppa-icon{display:grid;width:44px;height:44px;flex:0 0 44px;place-items:center;border-radius:12px;background:#eff4ff;color:#2563eb;font-size:20px}.ppa-head h1{font-size:18px}.ppa-head p{margin-top:4px;color:#71839a;font-size:11px}.ppa-count{margin-left:auto;padding:8px 11px;border:1px solid #dce5f0;border-radius:9px;background:#f8fafc;color:#526781;font-size:10px}.ppa-alert{margin-bottom:12px;padding:10px 12px;border:1px solid #a7f3d0;border-radius:9px;background:#ecfdf5;color:#047857;font-size:11px}.ppa-card{overflow:hidden}.ppa-card-head{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 17px;border-bottom:1px solid #e6edf5}.ppa-card-head h2{font-size:13px}.ppa-card-head p{margin-top:3px;color:#7889a0;font-size:10px}.ppa-table-wrap{overflow:auto}.ppa-table{width:100%;min-width:780px;border-collapse:collapse}.ppa-table th{padding:10px 13px;border-bottom:1px solid #e3eaf3;background:#f8fafc;color:#6f8096;font-size:9px;text-align:left;text-transform:uppercase;letter-spacing:.04em}.ppa-table td{padding:12px 13px;border-bottom:1px solid #edf1f6;color:#334a68;font-size:10px;vertical-align:middle}.ppa-table tr:last-child td{border-bottom:0}.ppa-code{display:block;margin-top:3px;color:#8391a6;font:9px ui-monospace,Consolas,monospace}.ppa-select{width:100%;min-width:260px;height:38px;padding:0 10px;border:1px solid #d5dfeb;border-radius:8px;background:#fff;color:#334a68;font:10px Inter,system-ui,sans-serif}.ppa-assignee{font-weight:700;color:#203653}.ppa-empty{color:#b45309}.ppa-actions{display:flex;justify-content:flex-end;gap:8px}.ppa-save{min-height:34px;padding:0 11px;border:1px solid #2563eb;border-radius:8px;background:#2563eb;color:#fff;font:700 10px Inter,system-ui,sans-serif;cursor:pointer}.ppa-help{padding:11px 15px;border-top:1px solid #e8edf4;background:#fbfcfe;color:#7889a0;font-size:9px;line-height:1.55}
@media screen and (max-width:1023px){
    .ppk-assignments{width:100%;max-width:100%;overflow-x:clip}
    .ppa-head,.ppa-card,.ppa-head>div,.ppa-card-head>div{min-width:0;max-width:100%;overflow-wrap:anywhere}
    .ppa-head{flex-wrap:wrap;padding:15px}
    .ppa-head>div{flex:1 1 200px}
    .ppa-count{margin-left:0}
    .ppa-table-wrap{overflow-x:visible;padding:12px 14px;background:#f8fafc}
    .ppa-table{display:block;width:100%;min-width:0;border-collapse:separate}
    .ppa-table thead{display:none}
    .ppa-table tbody{display:flex;flex-direction:column;gap:12px}
    .ppa-table tbody tr{display:grid;grid-template-columns:1fr;gap:10px;padding:14px 15px;border:1px solid #e2e8f0;border-radius:14px;background:#fff;box-shadow:0 2px 8px rgba(15,23,42,.04)}
    .ppa-table tbody tr:has(>td[colspan]){display:block;padding:24px 16px;text-align:center}
    .ppa-table tbody tr>td{display:block;width:auto;min-width:0;padding:0;border:0;font-size:12px;line-height:1.45;overflow-wrap:anywhere}
    .ppa-table tbody tr>td::before{content:attr(data-label);display:block;margin-bottom:4px;font-size:10px;font-weight:700;letter-spacing:.04em;color:#94a3b8;text-transform:uppercase}
    .ppa-table tbody tr>td[colspan]::before{content:none}
    .ppa-table tbody tr>td.ppa-num{font-size:11px;font-weight:700;color:#64748b}
    .ppa-table tbody tr>td.ppa-num::before{content:"#";display:inline;margin-bottom:0;letter-spacing:0}
    .ppa-table tbody tr>td.ppa-subcat{padding-bottom:10px;border-bottom:1px solid #f1f5f9}
    .ppa-table tbody tr>td.ppa-subcat strong{display:block;font-size:14px;color:#0f172a;line-height:1.35}
    .ppa-code{font-size:11px;margin-top:4px;overflow-wrap:anywhere}
    .ppa-table tbody tr>td.ppa-action-cell{padding-top:10px;border-top:1px solid #f1f5f9}
    .ppa-actions{display:flex;align-items:stretch;justify-content:stretch;gap:8px;width:100%}
    .ppa-select{flex:1 1 auto;min-width:0;width:100%;height:40px;font-size:12px}
    .ppa-save{flex:0 0 auto;min-height:40px;padding:0 16px;font-size:12px}
    .ppa-help{padding:12px 14px;font-size:10.5px}
}
@media screen and (max-width:600px){
    .ppa-head{align-items:flex-start;gap:11px;padding:14px}
    .ppa-head h1{font-size:16px}
    .ppa-icon{width:38px;height:38px;flex:0 0 38px;font-size:17px}
    .ppa-count{width:100%;text-align:center}
    .ppa-card-head{padding:13px 14px}
    .ppa-table-wrap{padding:10px}
    .ppa-table tbody tr{padding:13px}
    .ppa-actions{flex-direction:column}
    .ppa-save{width:100%}
}
</style>
@endpush
@section('content')
<main class="ppk-assignments">
    <header class="ppa-head"><span class="ppa-icon" aria-hidden="true">♙</span><div><h1>Penugasan Pendukung PPK</h1><p>Tetapkan petugas untuk tahap penerimaan barang pada tiap subkategori RKBU.</p></div><span class="ppa-count">{{ $subKategoris->count() }} subkategori</span></header>
    @if(session('success'))<div class="ppa-alert" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="ppa-alert" role="alert" style="border-color:#fecaca;background:#fef2f2;color:#b91c1c">{{ $errors->first() }}</div>@endif
    <section class="ppa-card">
        <header class="ppa-card-head"><div><h2>Daftar Penugasan</h2><p>Hanya pengguna ber-role Pendukung PPK yang dapat dipilih.</p></div></header>
        <div class="ppa-table-wrap"><table class="ppa-table"><thead><tr><th>No.</th><th>Subkategori RKBU</th><th>Petugas yang diampu</th><th>Aksi</th></tr></thead><tbody>
            @forelse($subKategoris as $index => $subKategori)
                @php($assignedUser = $subKategori->pendukungPpk->first())
                <tr><td class="ppa-num">{{ $index + 1 }}</td><td class="ppa-subcat" data-label="Subkategori RKBU"><strong>{{ $subKategori->nama_sub_kategori_rkbu }}</strong><span class="ppa-code">{{ $subKategori->kode_sub_kategori_rkbu }}</span></td><td data-label="Petugas yang diampu"><span class="ppa-assignee {{ $assignedUser ? '' : 'ppa-empty' }}">{{ $assignedUser?->nama ?? 'Belum ditugaskan' }}</span></td><td class="ppa-action-cell" data-label="Ubah Penugasan"><form class="ppa-actions" method="post" action="{{ route('usulan-belanja.pengadaan.assignments.update', $subKategori->id_sub_kategori_rkbu) }}">@csrf @method('PUT')<select class="ppa-select" name="user_id" aria-label="Petugas Pendukung PPK untuk {{ $subKategori->nama_sub_kategori_rkbu }}"><option value="">Belum ditugaskan</option>@foreach($users as $user)<option value="{{ $user->id }}" @selected((string) $assignedUser?->id === (string) $user->id)>{{ $user->nama }}{{ $user->username ? ' · ' . $user->username : '' }}</option>@endforeach</select><button class="ppa-save" type="submit">Simpan</button></form></td></tr>
            @empty
                <tr><td colspan="4" class="ppa-empty">Belum ada subkategori RKBU.</td></tr>
            @endforelse
        </tbody></table></div>
        <footer class="ppa-help">Petugas yang ditugaskan hanya dapat mengisi dan meneruskan tahap Pendukung PPK pada SPJ dengan subkategori yang menjadi tanggung jawabnya. Super Admin tetap dapat membantu seluruh tahap.</footer>
    </section>
</main>
@endsection
