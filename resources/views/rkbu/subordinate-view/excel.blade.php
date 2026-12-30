<table>
    <thead>
        <tr><th colspan="9">{{ $config['title'] }} — Tahun Anggaran {{ $tahunAnggaran }}</th></tr>
        <tr><th colspan="9">Total Anggaran: Rp {{ number_format((float) $totalAnggaran, 0, ',', '.') }}</th></tr>
        <tr><th>No</th><th>Nomor RKBU</th><th>Sub Kategori</th><th>Nama</th><th>Spesifikasi</th><th>Pengusul</th><th>Unit</th><th>Status</th><th>Total Anggaran</th></tr>
    </thead>
    <tbody>
        @forelse($records as $record)
            <tr>
                <td>{{ $loop->iteration }}</td><td>{{ $record->rkbu?->nomor_rkbu }}</td>
                <td>{{ trim(($record->rkbu?->subKategoriRkbu?->kode_sub_kategori_rkbu ?? '') . ' ' . ($record->rkbu?->subKategoriRkbu?->nama_sub_kategori_rkbu ?? '')) }}</td>
                <td>{{ $record->{$config['name']} }}</td><td>{{ $record->spesifikasi ?? '' }}</td>
                <td>{{ $record->rkbu?->creator?->nama }}</td><td>{{ $record->rkbu?->unit?->nama_unit }}</td>
                <td>{{ ucfirst((string) $record->rkbu?->status) }}</td><td>{{ $record->total_anggaran }}</td>
            </tr>
        @empty
            <tr><td colspan="9">Tidak ada data sesuai filter.</td></tr>
        @endforelse
    </tbody>
</table>
