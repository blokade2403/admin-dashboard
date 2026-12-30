@php
    $isPersediaan = $module === 'persediaan';
    $isPegawai = $module === 'pegawai';
    $columnCount = $isPersediaan ? 14 : 11;
    $signatureLeftColumns = (int) floor($columnCount / 2);
    $signatureRightColumns = $columnCount - $signatureLeftColumns;
    $activeSubcategoryId = null;
    $firstRecord = $records->first();
    $yearLabel = $firstRecord?->rkbu?->tahunAnggaran?->nama_tahun_anggaran ?? $tahunAnggaran;
    $reportYear = (int) preg_replace('/[^0-9]/', '', (string) $yearLabel);
    $reportYear = $reportYear ?: (int) date('Y');
    $kspSignature = collect($signatures ?? [])->first();
    $leaderSignature = collect($signatures ?? [])->first(fn ($signature) => preg_match('/kabag|kabid|kepala\s+bagian|kepala\s+bidang/i', (string) ($signature['role'] ?? '')));
@endphp
<table>
    <tbody>
        <tr><th colspan="{{ $columnCount }}" style="text-align:center;font-size:14px;font-weight:normal">{{ $judulHeader?->header1 }}</th></tr>
        <tr><th colspan="{{ $columnCount }}" style="text-align:center;font-size:14px;font-weight:normal">{{ $judulHeader?->nama_rs }}</th></tr>
        <tr><th colspan="{{ $columnCount }}" style="text-align:center;font-size:14px;font-weight:normal">{{ $judulHeader?->header6 }}</th></tr>
        <tr><th colspan="{{ $columnCount }}" style="text-align:center;font-size:14px;font-weight:normal">TAHUN ANGGARAN {{ $tahunAnggaran ?? '' }}</th></tr>
        <tr><td colspan="{{ $columnCount }}"></td></tr>
        <tr><td>Program</td><td>:</td><td colspan="{{ $columnCount - 2 }}">{{ $program ? trim(($program->kode_program ?? '') . ' ' . ($program->nama_program ?? '')) : '' }}</td></tr>
        <tr><td>Kegiatan</td><td>:</td><td colspan="{{ $columnCount - 2 }}">{{ $kegiatan ? trim(($kegiatan->kode_kegiatan ?? '') . ' ' . ($kegiatan->nama_kegiatan ?? '')) : '' }}</td></tr>
        <tr><td>Sub Kegiatan</td><td>:</td><td colspan="{{ $columnCount - 2 }}">{{ $subKegiatan ? trim(($subKegiatan->kode_sub_kegiatan ?? '') . ' ' . ($subKegiatan->nama_sub_kegiatan ?? '')) : '' }}</td></tr>
        <tr><th colspan="{{ $columnCount }}" style="text-align:left">Total Anggaran: Rp {{ number_format((float) $totalAnggaran, 0, ',', '.') }}</th></tr>
        @if($isPersediaan)
            <tr>
                @foreach(['No','Nama / Jenis Barang','Satuan','Sisa Stok Desember ' . ($reportYear - 2),'Rata-rata Pemakaian per Bulan ' . ($reportYear - 1),'Pengadaan Tahun ' . ($reportYear - 1),'Prediksi Sisa Stok ' . $reportYear,'Kebutuhan Tahun ' . $reportYear,'Perkiraan Kebutuhan ' . $reportYear,'Buffer','Rencana Pengadaan ' . $reportYear,'Harga Satuan','PPN','Jumlah'] as $heading)<th style="font-weight:bold;text-align:center">{{ $heading }}</th>@endforeach
            </tr>
            <tr>
                @foreach(['1','2','3','4','5','6','7','8','9','10','11','12','13','14'] as $heading)<th style="font-weight:bold;text-align:center">{{ $heading }}</th>@endforeach
            </tr>
        @elseif($isPegawai)
            <tr>
                @foreach(['No','Nama Pegawai','NIP','Jabatan','Pendidikan','Bulan','Gaji Pokok','Remunerasi','BPJS Kesehatan','BPJS TK','Total Anggaran'] as $heading)<th style="font-weight:bold;text-align:center">{{ $heading }}</th>@endforeach
            </tr>
        @else
            <tr>
                <th rowspan="2" style="font-weight:bold;text-align:center">No</th><th rowspan="2" style="font-weight:bold;text-align:center">Nama / Jenis Barang</th><th rowspan="2" style="font-weight:bold;text-align:center">Spesifikasi Merek/Ukuran</th><th rowspan="2" style="font-weight:bold;text-align:center">Jumlah</th><th colspan="4" style="font-weight:bold;text-align:center">Uraian Koefisien</th><th rowspan="2" style="font-weight:bold;text-align:center">Harga Satuan</th><th rowspan="2" style="font-weight:bold;text-align:center">PPN</th><th rowspan="2" style="font-weight:bold;text-align:center">Jumlah Biaya</th>
            </tr>
            <tr><th>Vol. 1</th><th>Uraian</th><th>Vol. 2</th><th>Uraian</th></tr>
            <tr>@foreach(['1','2','3','4=5×7','5','6','7','8','9','10','11=9×4+10'] as $heading)<th style="font-weight:bold;text-align:center">{{ $heading }}</th>@endforeach</tr>
        @endif
        @forelse($records as $record)
            @php($subcategory = $record->rkbu?->subKategoriRkbu)
            @if($subcategory && $subcategory->id_sub_kategori_rkbu !== $activeSubcategoryId)
                @php($category = $subcategory->kategori)
                @php($type = $category?->jenis_kategori_rkbu)
                <tr><th colspan="{{ $columnCount }}" style="font-weight:bold;background:#eeeeee">{{ trim(($type?->kode_jenis_kategori_rkbu ?? '') . ' ' . ($type?->nama_jenis_kategori_rkbu ?? '')) }}</th></tr>
                <tr><th colspan="{{ $columnCount }}" style="font-weight:bold;background:#eeeeee;padding-left:12px">{{ trim(($category?->kode_kategori_rkbu ?? '') . ' ' . ($category?->nama_kategori_rkbu ?? '')) }}</th></tr>
                <tr><th colspan="{{ $columnCount }}" style="font-weight:bold;background:#eeeeee;padding-left:24px">{{ trim(($subcategory->kode_sub_kategori_rkbu ?? '') . ' ' . ($subcategory->nama_sub_kategori_rkbu ?? '')) }}</th></tr>
                @php($activeSubcategoryId = $subcategory->id_sub_kategori_rkbu)
            @endif
            @if($isPersediaan)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $record->nama_barang }}</td><td>{{ $record->satuan_1 }}</td>
                    <td>{{ $record->stok }}</td><td>{{ $record->rata_rata_pemakaian }}</td><td>{{ $record->pengadaan_sebelumnya }}</td><td>{{ $record->proyeksi_sisa_stok }}</td><td>{{ $record->kebutuhan_tahun_x1 }}</td><td>{{ $record->kebutuhan_plus_buffer }}</td><td>{{ $record->buffer }}</td><td>{{ $record->rencana_pengadaan_tahun_x1 }}</td><td>{{ $record->harga_satuan }}</td><td>{{ $record->ppn }}</td><td>{{ $record->total_anggaran }}</td>
                </tr>
            @elseif($isPegawai)
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $record->nama_pegawai }}</td><td>{{ $record->nip }}</td><td>{{ $record->jabatan }}</td><td>{{ $record->pendidikan }}</td><td>{{ $record->bulan }}</td><td>{{ $record->gaji_pokok }}</td><td>{{ $record->remunerasi }}</td><td>{{ $record->bpjs_kesehatan }}</td><td>{{ (float) $record->bpjs_tk + (float) $record->bpjs_jht }}</td><td>{{ $record->total_anggaran }}</td>
                </tr>
            @else
                <tr>
                    <td>{{ $loop->iteration }}</td><td>{{ $record->nama_barang }}{{ $record->penempatan ? ' — Penempatan: ' . $record->penempatan : '' }}</td><td>{{ $record->spesifikasi }}</td><td>{{ $record->jumlah_volume }}</td>
                    <td>{{ $record->volume_1 }}</td><td>{{ $record->satuan_1 }}</td><td>{{ $record->volume_2 }}</td><td>{{ $record->satuan_2 }}</td><td>{{ $record->harga_satuan }}</td>
                    <td>{{ (float) $record->total_anggaran - ((float) $record->jumlah_volume * (float) $record->harga_satuan) }}</td><td>{{ $record->total_anggaran }}</td>
                </tr>
            @endif
        @empty
            <tr><td colspan="{{ $columnCount }}">Tidak ada data sesuai filter.</td></tr>
        @endforelse
        <tr><td colspan="{{ $columnCount }}"></td></tr>
        <tr><td colspan="{{ $signatureLeftColumns }}" style="text-align:center">KSP / Ka. Ins.</td><td colspan="{{ $signatureRightColumns }}" style="text-align:center">{{ $leaderSignature['role'] ?? 'Kabag / Kabid' }}</td></tr>
        <tr><td colspan="{{ $signatureLeftColumns }}"></td><td colspan="{{ $signatureRightColumns }}"></td></tr>
        <tr><td colspan="{{ $signatureLeftColumns }}"></td><td colspan="{{ $signatureRightColumns }}"></td></tr>
        <tr><td colspan="{{ $signatureLeftColumns }}"></td><td colspan="{{ $signatureRightColumns }}"></td></tr>
        <tr><th colspan="{{ $signatureLeftColumns }}" style="text-align:center;text-decoration:underline">{{ $kspSignature['name'] ?? '' }}</th><th colspan="{{ $signatureRightColumns }}" style="text-align:center;text-decoration:underline">{{ $leaderSignature['name'] ?? '' }}</th></tr>
        <tr><td colspan="{{ $signatureLeftColumns }}" style="text-align:center">NIP. {{ $kspSignature['nip'] ?? '-' }}</td><td colspan="{{ $signatureRightColumns }}" style="text-align:center">NIP. {{ $leaderSignature['nip'] ?? '-' }}</td></tr>
    </tbody>
</table>
