@extends('layouts.admin')
@section('title', 'Permintaan Perubahan RKBU')
@section('breadcrumb', 'Perencanaan / Permintaan Perubahan RKBU')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
    <link rel="stylesheet" href="{{ asset('css/rkbu-change-requests.css') }}?v=20261212-2">
@endpush
@section('content')
<main class="rkbu-management cr-page cr-list-page">
    <header class="cr-list-heading">
        <div>
            <span class="cr-eyebrow">PERENCANAAN RKBU</span>
            <h1>Permintaan Perubahan RKBU</h1>
            <p>TA {{ session('tahun_anggaran', 'Aktif') }} <i>·</i> Surat usulan wajib untuk penambahan atau pergeseran anggaran.</p>
        </div>
        @if($canSubmitTransferPackage ?? false)
            <div class="cr-heading-actions">
                <a class="cr-button cr-button-primary" href="{{ route('rkbu.change-requests.create') }}"><span aria-hidden="true">＋</span> Ajukan Penambahan / Pengurangan</a>
                <a class="cr-button cr-button-secondary" href="{{ route('rkbu.change-requests.package.create') }}">＋ Ajukan Paket Pergeseran</a>
            </div>
        @endif
    </header>

    @if(session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif

    <section class="cr-stat-grid" aria-label="Ringkasan permintaan">
        <article class="cr-stat-card"><div class="cr-stat-top"><span>TOTAL PERMINTAAN</span><i class="cr-stat-icon neutral">▧</i></div><div class="cr-stat-value">{{ $counts->sum() }} <small>usulan</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>MENUNGGU VERIFIKASI</span><i class="cr-stat-icon amber">◷</i></div><div class="cr-stat-value">{{ $counts->get('pending', 0) }} <small class="amber-text">diproses</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>DISETUJUI / DALAM APPROVAL</span><i class="cr-stat-icon green">✓</i></div><div class="cr-stat-value">{{ $counts->get('confirmed', 0) + $counts->get('processed', 0) }} <small class="green-text">terkonfirmasi</small></div></article>
        <article class="cr-stat-card"><div class="cr-stat-top"><span>DITOLAK / REVISI</span><i class="cr-stat-icon red">×</i></div><div class="cr-stat-value">{{ $counts->get('rejected', 0) + $counts->get('revision', 0) }} <small>berkas</small></div></article>
    </section>

    <section class="cr-list-panel">
        <form class="cr-list-filters" method="get" action="{{ route('rkbu.change-requests.index') }}">
            <label class="cr-search"><span aria-hidden="true">⌕</span><input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari no. permintaan atau subkategori" aria-label="Cari permintaan"></label>
            <label class="cr-status-filter"><span class="sr-only">Filter status</span><select name="status"><option value="">Semua Status</option>@foreach(['pending' => 'Menunggu Verifikasi', 'confirmed' => 'Disetujui', 'processed' => 'Diproses', 'rejected' => 'Ditolak'] as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <button class="cr-filter-submit" type="submit">Cari</button>
        </form>
        <div class="cr-table-scroll">
            <table class="cr-table">
                <thead><tr><th>No. Permintaan</th>@if($canReview)<th>Pengusul</th>@endif<th>Jenis &amp; Subkategori Tujuan</th><th>Nilai Diminta</th><th>Surat Usulan</th><th>Status</th><th>Catatan / Keputusan</th><th>Tindak Lanjut</th></tr></thead>
                <tbody>
                    @forelse($requests as $item)
                        <tr>
                            <td><strong>{{ $item->nomor_permintaan ?? ('PR-' . strtoupper(substr((string) $item->id, 0, 8))) }}</strong><small>{{ $item->created_at?->format('d/m/Y H:i') }}</small></td>
                            @if($canReview)<td>{{ $item->requester?->nama ?? '—' }}</td>@endif
                            <td><span class="cr-type-pill">{{ $item->jenis_permintaan === 'paket_pergeseran' ? 'Paket Pergeseran' : ucfirst($item->jenis_permintaan) }}</span><strong>{{ $item->nama_barang ?: ($modules[$item->module]['label'] ?? $item->module) }}</strong><small>{{ $modules[$item->module]['label'] ?? $item->module }} · {{ $item->subKategori?->kode_sub_kategori_rkbu }} — {{ $item->subKategori?->nama_sub_kategori_rkbu }}</small>@if($item->rkbu)<small>RKBU asal: {{ $item->rkbu->nomor_rkbu }}</small>@endif @if($item->jenis_permintaan === 'paket_pergeseran')<small>{{ $item->lines->where('line_type', 'source')->count() }} sumber · {{ $item->lines->where('line_type', 'destination')->count() }} tujuan</small>@endif</td>
                            <td class="cr-amount">Rp {{ number_format((float) $item->nilai_anggaran_diminta, 0, ',', '.') }}@if($item->jenis_permintaan === 'paket_pergeseran')<small>Total tambah</small><small>Pengurangan bersih Rp {{ number_format((float) ($item->detail_payload['selisih_bersih'] ?? 0), 0, ',', '.') }}</small>@elseif($item->jenis_permintaan === 'pergeseran' && $item->nilai_anggaran_sebelum !== null)<small>Sebelumnya Rp {{ number_format((float) $item->nilai_anggaran_sebelum, 0, ',', '.') }}</small>@endif</td>
                            <td><a class="cr-text-link" href="{{ route('rkbu.change-requests.letter', $item->id) }}">Surat usulan ↗</a>@if($item->report_url)<small><a class="cr-text-link" href="{{ $item->report_url }}">Laporan pergeseran ↗</a></small>@endif</td>
                            <td><span class="cr-status-pill status-{{ $item->status }}">{{ match($item->status) {'pending' => 'Menunggu', 'confirmed' => $item->jenis_permintaan === 'paket_pergeseran' ? 'Menunggu Approval' : 'Disetujui', 'processed' => 'Diproses', 'rejected' => 'Ditolak', default => ucfirst($item->status)} }}</span></td>
                            <td>{{ $item->catatan_konfirmasi ?: '—' }}@if($item->confirmer)<small>{{ $item->confirmer->nama }} · {{ $item->confirmed_at?->format('d/m/Y H:i') }}</small>@endif</td>
                            <td class="cr-follow-up">
                                @if($item->status === 'pending' && (($item->jenis_permintaan === 'paket_pergeseran' && ($canConfirmTransfer ?? false)) || ($item->jenis_permintaan !== 'paket_pergeseran' && ($canReviewRegular ?? false))))
                                    <div class="cr-review-actions"><form method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="confirmed"><button type="submit" class="cr-approve">Konfirmasi</button></form><form method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="rejected"><input name="catatan_konfirmasi" placeholder="Alasan penolakan" required><button type="submit" class="cr-reject">Tolak</button></form></div>
                                @elseif(!$canReview && $item->status === 'confirmed' && $item->jenis_permintaan === 'paket_pergeseran')
                                    <small class="cr-muted">Menunggu approval Kabag/Kabid dan Direktur</small>
                                @elseif(!$canReview && $item->status === 'confirmed' && $item->execution_url)
                                    <a class="cr-follow-button" href="{{ $item->execution_url }}">{{ $item->jenis_permintaan === 'penambahan' ? 'Periksa & simpan RKBU' : 'Terapkan pengurangan' }} →</a>
                                @elseif(!$canReview && $item->status === 'processed' && $item->rkbu_url)
                                    <a class="cr-follow-button" href="{{ $item->rkbu_url }}">Buka RKBU hasil pergeseran →</a>
                                @else<small class="cr-muted">—</small>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $canReview ? 8 : 7 }}"><div class="cr-empty"><div class="cr-empty-icon">▱</div><h2>Belum ada permintaan perubahan RKBU</h2><p>Belum ada permintaan yang tercatat untuk Tahun Anggaran {{ session('tahun_anggaran', 'aktif') }}.</p>@if($canSubmitTransferPackage ?? false)<a class="cr-button cr-button-primary" href="{{ route('rkbu.change-requests.create') }}">＋ Ajukan Penambahan / Pengurangan</a><a class="cr-button cr-button-secondary" href="{{ route('rkbu.change-requests.package.create') }}">＋ Ajukan Paket Pergeseran</a>@endif</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($requests->hasPages())<div class="cr-pagination">{{ $requests->links() }}</div>@endif
    </section>
</main>
@endsection
