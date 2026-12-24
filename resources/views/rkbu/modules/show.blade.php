@extends('layouts.admin')
@section('title', 'Detail ' . $config['title'])
@section('breadcrumb', 'Perencanaan / Detail RKBU')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">
@endpush
@section('content')
    <main class="rkbu-management rm-detail-page">
        <header class="rm-hero">
            <div><span class="rm-kicker">DETAIL PERENCANAAN</span>
                <h1>{{ $config['title'] }}</h1>
                <p>Nomor RKBU: {{ $record->rkbu->nomor_rkbu ?? '—' }}</p>
            </div>
            <div class="rm-detail-actions"><a class="rm-secondary"
                    href="{{ route('rkbu.' . $config['route'] . '.index') }}">Kembali</a>
                @if ($canManageRecord && in_array($record->rkbu->status ?? '', ['draft', 'revision', 'rejected'], true))
                    <a class="rm-primary" href="{{ route('rkbu.' . $config['route'] . '.edit', $record->id) }}"
                        data-rkbu-modal="{{ route('rkbu.' . $config['route'] . '.edit', $record->id) }}">Edit</a>
                @endif
            </div>
        </header>
        <section class="rm-detail-card">
            <div class="rm-detail-status"><span>Status
                    workflow</span><strong>{{ \App\Support\Rkbu\RkbuListFilters::APPROVAL_STATUSES[$record->rkbu->status ?? 'draft'] ?? ucfirst($record->rkbu->status ?? 'Draft') }}</strong>
            </div>
            <dl>
                @foreach ($config['columns'] as $key => $label)
                    <div>
                        <dt>{{ $label }}</dt>
                        <dd>{{ str_contains($key, 'anggaran') || str_contains($key, 'harga') ? 'Rp ' . number_format((float) ($record->{$key} ?? 0), 0, ',', '.') : $record->{$key} ?? '—' }}
                        </dd>
                    </div>
                @endforeach
                <div>
                    <dt>Sub kategori</dt>
                    <dd>{{ $record->rkbu->subKategoriRkbu->nama_sub_kategori_rkbu ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Unit kerja</dt>
                    <dd>{{ $record->rkbu->unit->nama_unit ?? '—' }}</dd>
                </div>
                <div>
                    <dt>Sumber dana</dt>
                    <dd>{{ $record->rkbu->sumberDana->nama_sumber_dana ?? '—' }}</dd>
                </div>
                @foreach ($record->getAttributes() as $key => $value)
                    @if (
                        !in_array(
                            $key,
                            ['id', 'rkbu_id', 'created_at', 'updated_at', 'deleted_at', 'jumlah_volume', 'total_anggaran', 'harga_satuan'],
                            true) &&
                            is_scalar($value) &&
                            filled($value))
                        <div>
                            <dt>{{ \Illuminate\Support\Str::headline($key) }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
            </dl>
        </section>
    </main>
@endsection
