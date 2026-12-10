@extends('layouts.admin')
@section('title', 'Pemetaan RBA')
@section('breadcrumb', 'Konfigurasi / Pemetaan RBA')
@section('content')
@php($sectionLabels = ['pendapatan' => 'Pendapatan', 'belanja_operasi' => 'Belanja Operasi', 'belanja_modal' => 'Belanja Modal', 'penerimaan_pembiayaan' => 'Penerimaan Pembiayaan', 'pengeluaran_pembiayaan' => 'Pengeluaran Pembiayaan'])
<div class="rba-page">
    <header class="rba-hero"><div class="rba-hero-main"><span class="rba-hero-icon"><svg><use href="#icon-sliders"/></svg></span><div><span class="rba-eyebrow">KONFIGURASI RBA</span><h1>Pemetaan Ikhtisar</h1><p>Hubungkan baris Ikhtisar RBA dengan subkategori RKBU atau rekening pendapatan.</p></div></div><a class="rba-secondary" href="{{ route('rba-ikhtisar.index') }}">Kembali ke Ikhtisar</a></header>
    @if(session('success'))<div class="rba-alert success">{{ session('success') }}</div>@endif
    <section class="rba-table-card"><header class="rba-table-heading"><div><span class="rba-eyebrow">BARIS DETAIL</span><h2>Pemetaan sumber data</h2><p>Baris tanpa pemetaan akan menampilkan nilai nol pada laporan.</p></div></header><div class="rba-table-wrap"><table class="rba-table"><thead><tr><th>BAGIAN</th><th>KODE</th><th>NAMA IKHTISAR</th><th>SUMBER DATA</th><th>STATUS</th><th>AKSI</th></tr></thead><tbody>
        @forelse($items as $item)
            <tr><td>{{ $sectionLabels[$item->section] ?? $item->section }}</td><td class="rba-code">{{ $item->kode_ikhtisar ?: '—' }}</td><td><strong>{{ $item->nama_ikhtisar }}</strong></td><td>@if($item->section === 'belanja_operasi' || $item->section === 'belanja_modal'){{ $item->mappings->count() }} subkategori RKBU @else{{ $item->mappings->count() }} rekening pendapatan @endif</td><td><span class="rba-map-status {{ $item->mappings->isNotEmpty() ? 'mapped' : 'unmapped' }}">{{ $item->mappings->isNotEmpty() ? 'Terpetakan' : 'Belum dipetakan' }}</span></td><td><a class="rba-primary" href="{{ route('rba-ikhtisar.mapping.edit', $item) }}">Atur pemetaan</a></td></tr>
        @empty<tr><td colspan="6" class="rba-empty">Belum ada baris detail aktif yang dapat dipetakan.</td></tr>@endforelse
    </tbody></table></div></section>
</div>
@endsection
@push('styles')
    @if (is_file(public_path('css/rba-ikhtisar.css')))
        <link rel="stylesheet" href="{{ asset('css/rba-ikhtisar.css') }}?v={{ filemtime(public_path('css/rba-ikhtisar.css')) }}">
    @else
        <style>{!! file_get_contents(resource_path('css/rba-ikhtisar.css')) !!}</style>
    @endif
@endpush
