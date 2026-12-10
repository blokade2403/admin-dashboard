@extends('layouts.admin')
@section('title', 'Daftar Pengadaan')
@section('breadcrumb', 'Pengadaan / Daftar Pengadaan')
@push('styles')
<style>
.pengadaan-list{max-width:1440px;margin:0 auto;color:#172a47}.pengadaan-card{overflow:hidden;border:1px solid #dfe8f3;border-radius:15px;background:#fff;box-shadow:0 3px 12px #10223d08}.pengadaan-heading{padding:20px 22px;border-bottom:1px solid #e6edf5}.pengadaan-heading h1{font-size:20px}.pengadaan-heading p{margin:5px 0 0;color:#71839a;font-size:13px}.pengadaan-table-wrap{overflow:auto}.pengadaan-table{width:100%;border-collapse:collapse;min-width:850px}.pengadaan-table th{padding:12px 16px;background:#f8fafc;color:#71839a;text-align:left;font-size:10px;text-transform:uppercase;letter-spacing:.04em}.pengadaan-table td{padding:14px 16px;border-top:1px solid #edf1f6;color:#334a68;font-size:12px;vertical-align:middle}.pengadaan-table strong{color:#172a47}.pengadaan-muted{display:block;margin-top:4px;color:#8190a5;font-size:11px}.pengadaan-status{display:inline-flex;padding:6px 9px;border-radius:999px;background:#eff6ff;color:#2563eb;font-size:10px;font-weight:700}.pengadaan-open{display:inline-flex;padding:8px 12px;border-radius:8px;background:#2563eb;color:#fff;text-decoration:none;font-size:11px;font-weight:700}.pengadaan-empty{padding:34px!important;text-align:center;color:#8190a5!important}
</style>
@endpush
@section('content')
<main class="pengadaan-list">
    <section class="pengadaan-card">
        <header class="pengadaan-heading"><h1>Daftar Pengadaan</h1><p>SPJ yang menunggu atau sedang diproses pada tahap pengadaan yang menjadi tanggung jawab Anda.</p></header>
        <div class="pengadaan-table-wrap"><table class="pengadaan-table">
            <thead><tr><th>No. SPJ</th><th>Subkategori</th><th>Pengusul</th><th>Tahap</th><th>Item</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($spjs as $spj)
                    @php($usulan = $spj->usulanBelanja)
                    @php($rkbu = $usulan?->rkbu)
                    @php($subKategori = $rkbu?->subKategoriRkbu)
                    <tr>
                        <td><strong>{{ $spj->nomor_urut ?? $spj->id }}</strong><span class="pengadaan-muted">{{ $usulan?->no_usulan_belanja ?? $spj->no_usulan_belanja ?? '' }}</span></td>
                        <td>{{ $subKategori?->nama_sub_kategori_rkbu ?? '—' }}</td>
                        <td>{{ $usulan?->pengusul?->nama ?? '—' }}</td>
                        <td><span class="pengadaan-status">{{ $steps[$spj->pengadaan_step] ?? $spj->pengadaan_step ?? 'Menunggu' }}</span></td>
                        <td>{{ $spj->details?->count() ?? 0 }}</td>
                        <td><a class="pengadaan-open" href="{{ route('usulan-belanja.pengadaan.show', $spj->id) }}">Buka SPJ</a></td>
                    </tr>
                @empty
                    <tr><td class="pengadaan-empty" colspan="6">Tidak ada data pengadaan yang menunggu tindakan Anda.</td></tr>
                @endforelse
            </tbody>
        </table></div>
        @if(method_exists($spjs, 'links'))<div style="padding:14px 16px">{{ $spjs->links() }}</div>@endif
    </section>
</main>
@endsection
