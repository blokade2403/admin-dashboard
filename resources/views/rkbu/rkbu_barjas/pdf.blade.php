<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 34px 30px; }
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 7px; }
        .letterhead { text-align: center; margin: 0 0 18px; line-height: 1.15; font-size: 9px; }
        .letterhead strong { display: block; font-size: 9px; font-weight: normal; }
        .meta { width: 100%; margin: 0 0 12px; border-collapse: collapse; font-size: 8px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { width: 105px; }
        .meta .colon { width: 10px; }
        .total { margin: 7px 0 12px; font-weight: bold; font-size: 8px; }
        table.items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th, .items td { border: .6px solid #555; padding: 3px 2px; vertical-align: top; word-wrap: break-word; overflow-wrap: break-word; }
        .items th { text-align: center; font-weight: normal; }
        .items .columns th { font-weight: bold; }
        .items .group td { background: #eee; font-weight: bold; }
        .items .hierarchy td { padding-top: 3px; padding-bottom: 3px; font-weight: bold; }
        .items .hierarchy.category td { padding-left: 12px; }
        .items .hierarchy.subcategory td { padding-left: 24px; }
        .items .center { text-align: center; }
        .items .right { text-align: right; white-space: nowrap; }
        .small { font-size: 7px; }
        .signatures { width: 100%; margin-top: 28px; border-collapse: collapse; page-break-inside: avoid; }
        .signatures td { width: 33%; text-align: center; vertical-align: top; padding: 4px 12px; }
        .sign-space { height: 54px; }
    </style>
</head>
<body>
    @php
        $first = $records->first();
        $rkbu = $first?->rkbu;
        $subKegiatan = $rkbu?->subKegiatan;
        $kegiatan = $subKegiatan?->kegiatan;
        $program = $kegiatan?->program;
    @endphp
    <div class="letterhead">
        <strong>{{ $judulHeader?->header1 }}</strong>
        <strong>{{ $judulHeader?->nama_rs }}</strong>
        <strong>{{ $judulHeader?->header6 }}</strong>
        <strong>TAHUN ANGGARAN {{ $tahunAnggaran ?? '—' }}</strong>
    </div>

    <!-- <table class="meta">
        <tr><td class="label">Program</td><td class="colon">:</td><td>{{ $program ? trim(($program->kode_program ?? '') . ' ' . ($program->nama_program ?? '')) : '—' }}</td></tr>
        <tr><td class="label">Kegiatan</td><td class="colon">:</td><td>{{ $kegiatan ? trim(($kegiatan->kode_kegiatan ?? '') . ' ' . ($kegiatan->nama_kegiatan ?? '')) : '—' }}</td></tr>
        <tr><td class="label">Sub Kegiatan</td><td class="colon">:</td><td>{{ $subKegiatan ? trim(($subKegiatan->kode_sub_kegiatan ?? '') . ' ' . ($subKegiatan->nama_sub_kegiatan ?? '')) : '—' }}</td></tr>
    </table> -->
    <div class="total">Total Anggaran &nbsp;&nbsp;&nbsp;: Rp {{ number_format((float) $totalAnggaran, 0, ',', '.') }}</div>

    <table class="items">
        <colgroup><col style="width:3%"><col style="width:18%"><col style="width:20%"><col style="width:7%"><col style="width:7%"><col style="width:7%"><col style="width:7%"><col style="width:7%"><col style="width:9%"><col style="width:7%"><col style="width:8%"></colgroup>
        <thead>
            <tr><th rowspan="2" style="width:3%">No</th><th rowspan="2" style="width:18%">Nama / Jenis Barang</th><th rowspan="2" style="width:20%">Spesifikasi Merek/Ukuran</th><th rowspan="2" style="width:7%">Jumlah</th><th colspan="4" style="width:28%">Uraian Koefisien</th><th rowspan="2" style="width:9%">Harga Satuan</th><th rowspan="2" style="width:7%">PPN</th><th rowspan="2" style="width:8%">Jumlah Biaya</th></tr>
            <tr><th style="width:7%">Vol. 1</th><th style="width:7%">Uraian</th><th style="width:7%">Vol. 2</th><th style="width:7%">Uraian</th></tr>
            <tr class="columns"><th style="width:3%">1</th><th style="width:18%">2</th><th style="width:20%">3</th><th style="width:7%">4=5×7</th><th style="width:7%">5</th><th style="width:7%">6</th><th style="width:7%">7</th><th style="width:7%">8</th><th style="width:9%">9</th><th style="width:7%">10</th><th style="width:8%">11=9×4+10</th></tr>
        </thead>
        <tbody>
            @php($activeSubcategoryId = null)
            @forelse($records as $record)
                @php($recordSubcategory = $record->rkbu?->subKategoriRkbu)
                @if($recordSubcategory && $recordSubcategory->id_sub_kategori_rkbu !== $activeSubcategoryId)
                    @php($recordCategory = $recordSubcategory->kategori)
                    @php($recordType = $recordCategory?->jenis_kategori_rkbu)
                    @if($recordType)<tr class="group hierarchy"><td colspan="11">{{ trim(($recordType->kode_jenis_kategori_rkbu ?? '') . ' ' . ($recordType->nama_jenis_kategori_rkbu ?? '')) }}</td></tr>@endif
                    @if($recordCategory)<tr class="group hierarchy category"><td colspan="11">{{ trim(($recordCategory->kode_kategori_rkbu ?? '') . ' ' . ($recordCategory->nama_kategori_rkbu ?? '')) }}</td></tr>@endif
                    <tr class="group hierarchy subcategory"><td colspan="11">{{ trim(($recordSubcategory->kode_sub_kategori_rkbu ?? '') . ' ' . ($recordSubcategory->nama_sub_kategori_rkbu ?? '')) }}</td></tr>
                    @php($activeSubcategoryId = $recordSubcategory->id_sub_kategori_rkbu)
                @endif
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td><strong>{{ $record->nama_barang }}</strong>@if($record->penempatan)<div class="small">Penempatan: {{ $record->penempatan }}</div>@endif</td>
                    <td><i>Spesifikasi:</i><br>{{ $record->spesifikasi ?: '—' }}</td>
                    <td class="center">{{ number_format((float) $record->jumlah_volume, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->volume_1, 0, ',', '.') }}</td>
                    <td class="center">{{ $record->satuan_1 ?: '—' }}</td>
                    <td class="center">{{ number_format((float) $record->volume_2, 0, ',', '.') }}</td>
                    <td class="center">{{ $record->satuan_2 ?: '—' }}</td>
                    <td class="right">{{ number_format((float) $record->harga_satuan, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) $record->total_anggaran - ((float) $record->jumlah_volume * (float) $record->harga_satuan), 0, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) $record->total_anggaran, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="11" class="center">Tidak ada data sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if(!empty($signatures))
        <table class="signatures"><tr>
            @foreach($signatures as $signature)
                <td>{{ $signature['role'] }}<div class="sign-space"></div><strong><u>{{ $signature['name'] }}</u></strong></td>
            @endforeach
        </tr></table>
    @endif
</body>
</html>
