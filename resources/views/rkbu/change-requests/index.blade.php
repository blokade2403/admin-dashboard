@extends('layouts.admin')
@section('title', 'Permintaan Perubahan RKBU')
@section('breadcrumb', 'Perencanaan / Permintaan Perubahan RKBU')
@push('styles')<link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">@endpush
@section('content')
<main class="rkbu-management rb-page">
    <nav class="rb-tabs"><a class="is-current" href="{{ route('rkbu.change-requests.index') }}">Permintaan Perubahan</a>@if(!$canReview)<a href="{{ route('rkbu.change-requests.create') }}">+ Ajukan Permintaan</a>@endif</nav>
    <header class="rb-hero"><div class="rb-hero-copy"><h1>Permintaan Perubahan RKBU</h1><p>TA {{ session('tahun_anggaran', 'Aktif') }} · Surat usulan wajib untuk penambahan atau pergeseran.</p></div>@if(!$canReview)<a class="rm-primary" href="{{ route('rkbu.change-requests.create') }}">+ Ajukan Permintaan</a>@endif</header>
    @if(session('success'))<div class="rm-alert success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif
    <section class="rb-table-panel"><div class="rb-table-scroll"><table class="rb-table">
        <thead><tr><th>No.</th>@if($canReview)<th>Pengusul</th>@endif<th>Permintaan</th><th>Subkategori tujuan</th><th>Nilai diminta</th><th>Surat</th><th>Status</th><th>Catatan / keputusan</th>@if($canReview)<th>Aksi</th>@else<th>Tindak lanjut</th>@endif</tr></thead>
        <tbody>@forelse($requests as $item)
            <tr><td>{{ $requests->firstItem() + $loop->index }}</td>@if($canReview)<td>{{ $item->requester?->nama ?? '—' }}<small>{{ $item->created_at?->format('d/m/Y H:i') }}</small></td>@endif
                <td><b>{{ ucfirst($item->jenis_permintaan) }}</b><small>{{ $item->nama_barang }} · {{ $modules[$item->module]['label'] ?? $item->module }}</small>@if($item->jenis_permintaan === 'penambahan' && !empty($item->detail_payload['harga_satuan']))<small>Harga satuan Rp {{ number_format((float) $item->detail_payload['harga_satuan'], 0, ',', '.') }} · Volume {{ $item->detail_payload['volume_1'] ?? $item->detail_payload['rencana_pengadaan_tahun_x1'] ?? $item->detail_payload['bulan'] ?? '—' }}</small>@endif @if($item->rkbu)<small>RKBU: {{ $item->rkbu->nomor_rkbu }}</small>@endif</td>
                <td>{{ $item->subKategori?->kode_sub_kategori_rkbu }} — {{ $item->subKategori?->nama_sub_kategori_rkbu }}<small>{{ $item->jenis_sumber_dana }}</small></td>
                <td>Rp {{ number_format((float) $item->nilai_anggaran_diminta, 0, ',', '.') }}@if($item->jenis_permintaan === 'pergeseran' && $item->nilai_anggaran_sebelum !== null && (float) $item->nilai_anggaran_diminta < (float) $item->nilai_anggaran_sebelum)<small>Pengurangan dari Rp {{ number_format((float) $item->nilai_anggaran_sebelum, 0, ',', '.') }}</small>@endif</td>
                <td><a href="{{ route('rkbu.change-requests.letter', $item->id) }}">Unduh surat</a></td>
                <td><span class="rb-stage {{ $item->status === 'confirmed' || $item->status === 'processed' ? 'done' : ($item->status === 'pending' ? 'waiting' : 'draft') }}">{{ ucfirst($item->status) }}</span></td>
                <td>{{ $item->catatan_konfirmasi ?: '—' }}@if($item->confirmer)<small>Dikonfirmasi {{ $item->confirmer->nama }} · {{ $item->confirmed_at?->format('d/m/Y H:i') }}</small>@endif</td>
                @if($canReview)<td>@if($item->status === 'pending')
                    <form method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="confirmed"><button class="rb-save-button" type="submit">Konfirmasi</button></form>
                    <form method="post" action="{{ route('rkbu.change-requests.decision', $item->id) }}">@csrf<input type="hidden" name="decision" value="rejected"><input name="catatan_konfirmasi" placeholder="Alasan penolakan" required><button type="submit">Tolak</button></form>
                @else—@endif</td>
                @else<td>@if($item->status === 'confirmed' && $item->execution_url)<a class="rb-save-button" href="{{ $item->execution_url }}">{{ $item->jenis_permintaan === 'penambahan' ? 'Periksa & simpan RKBU' : 'Terapkan pengurangan' }}</a>@elseif($item->status === 'processed' && $item->rkbu_url)<a href="{{ $item->rkbu_url }}">Buka draft RKBU</a>@else—@endif</td>@endif
            </tr>
        @empty<tr><td colspan="{{ $canReview ? 9 : 8 }}"><div class="rm-empty">Belum ada permintaan perubahan RKBU.</div></td></tr>@endforelse</tbody>
    </table></div>{{ $requests->links() }}</section>
</main>
@endsection
