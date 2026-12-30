<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 34px 38px; }
        body { font-family: DejaVu Sans, sans-serif; color: #111; font-size: 7px; }
        .letterhead { text-align: center; margin: 0 0 18px; line-height: 1.15; font-size: 9px; }
        .letterhead strong { display: block; font-size: 9px; font-weight: normal; }
        .meta { width: 100%; margin: 0 0 15px; border-collapse: collapse; font-size: 9px; }
        .meta td { padding: 2px 0; vertical-align: top; }
        .meta .label { width: 125px; }
        .meta .colon { width: 10px; }
        .total { margin: 8px 0 15px; font-weight: bold; font-size: 9px; }
        table.items { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .items th, .items td { border: .6px solid #555; padding: 3px 2px; vertical-align: middle; }
        .items th { text-align: center; font-weight: normal; }
        .items .columns th { font-weight: bold; }
        .items .group td { background: #eee; font-weight: bold; }
        .items .center { text-align: center; }
        .items .right { text-align: right; }
        .items .name { font-weight: bold; }
        .small { font-size: 5.5px; }
        .signatures { width: 100%; margin-top: 26px; border-collapse: collapse; page-break-inside: avoid; }
        .signatures td { width: 33%; text-align: center; vertical-align: top; padding: 4px 12px; }
        .sign-space { height: 50px; }
    </style>
</head>
<body>
    @php
        $first = $records->first();
        $rkbu = $first?->rkbu;
        $subKategori = $rkbu?->subKategoriRkbu;
        $kategori = $subKategori?->kategori;
        $jenisKategori = $kategori?->jenis_kategori_rkbu;
        $subKegiatan = $rkbu?->subKegiatan;
        $kegiatan = $subKegiatan?->kegiatan;
        $program = $kegiatan?->program;
        $yearLabel = $rkbu?->tahunAnggaran?->nama_tahun_anggaran ?? $tahunAnggaran;
        $year = (int) preg_replace('/[^0-9]/', '', (string) $yearLabel);
        $year = $year ?: (int) date('Y');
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
    <div class="total">Total Anggaran &nbsp;&nbsp;&nbsp;: Rp. {{ number_format((float) $totalAnggaran, 0, ',', '.') }}</div>

    <table class="items">
        <colgroup>
            <col style="width:4%"><col style="width:23%"><col style="width:5%"><col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:6%"><col style="width:4%"><col style="width:6%"><col style="width:7%"><col style="width:4%"><col style="width:11%">
        </colgroup>
        <thead>
            <tr>
                <th rowspan="2" style="width:3%">No</th><th rowspan="2" style="width:15%">Nama / Jenis Barang</th><th rowspan="2" style="width:5%">Satuan</th>
                <th rowspan="2">Sisa Stok<br>Desember {{ $year - 2 }}</th><th rowspan="2">Rata-rata<br>Pemakaian<br>per Bulan {{ $year - 1 }}</th>
                <th rowspan="2">Pengadaan<br>Tahun {{ $year - 1 }}</th><th colspan="3">Uraian Koefisien</th>
                <th rowspan="2" style="width:6%">Buffer</th><th rowspan="2" style="width:6%">Rencana<br>Pengadaan<br>{{ $year }}</th><th rowspan="2" style="width:6%">Harga Satuan</th><th rowspan="2" style="width:6%">PPN</th><th rowspan="2" style="width:6%">Jumlah</th>
            </tr>
            <tr><th>Prediksi Sisa Stok {{ $year }}</th><th>Kebutuhan Tahun {{ $year }}</th><th>Perkiraan Kebutuhan {{ $year }}</th></tr>
            <tr class="columns"><th>1</th><th>2</th><th>3</th><th>4</th><th>5</th><th>6</th><th>7=(4+6)-(5×12 bln)</th><th>8=(5×12 bln)</th><th>9=(8+(5×10))</th><th>10</th><th>11=(9-7)</th><th>12</th><th>13</ th><th>14=(11×12)+(13)</ th></tr>
        </thead>
        <tbody>
            @php($activeSubcategoryId = null)
            @forelse($records as $record)
                @php($recordSubcategory = $record->rkbu?->subKategoriRkbu)
                @if($recordSubcategory && $recordSubcategory->id_sub_kategori_rkbu !== $activeSubcategoryId)
                    @php($recordCategory = $recordSubcategory->kategori)
                    @php($recordType = $recordCategory?->jenis_kategori_rkbu)
                    @if($recordType)<tr class="group hierarchy"><td colspan="14">{{ trim(($recordType->kode_jenis_kategori_rkbu ?? '') . ' ' . ($recordType->nama_jenis_kategori_rkbu ?? '')) }}</td></tr>@endif
                    @if($recordCategory)<tr class="group hierarchy category"><td colspan="14">{{ trim(($recordCategory->kode_kategori_rkbu ?? '') . ' ' . ($recordCategory->nama_kategori_rkbu ?? '')) }}</td></tr>@endif
                    <tr class="group hierarchy subcategory"><td colspan="14">{{ trim(($recordSubcategory->kode_sub_kategori_rkbu ?? '') . ' ' . ($recordSubcategory->nama_sub_kategori_rkbu ?? '')) }}</td></tr>
                    @php($activeSubcategoryId = $recordSubcategory->id_sub_kategori_rkbu)
                @endif
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td><span class="name">{{ $record->nama_barang }}</span><div class="small">Spesifikasi: {{ $record->spesifikasi ?: '—' }}</div></td>
                    <td class="center">{{ $record->satuan_1 ?: '—' }}</td>
                    <td class="center">{{ number_format((float) $record->stok, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->rata_rata_pemakaian, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->pengadaan_sebelumnya, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->proyeksi_sisa_stok, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->kebutuhan_tahun_x1, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->kebutuhan_plus_buffer, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->buffer, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->rencana_pengadaan_tahun_x1, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format((float) $record->harga_satuan, 0, ',', '.') }}</td>
                    <td class="center">{{ number_format((float) $record->ppn, 2, ',', '.') }}</td>
                    <td class="right">Rp. {{ number_format((float) $record->total_anggaran, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="14" class="center">Tidak ada data sesuai filter.</td></tr>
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
