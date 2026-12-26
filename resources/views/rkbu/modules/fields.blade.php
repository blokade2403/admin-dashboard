@foreach ($formFields as $field)
    @php
        $name = $field['name'];
        $label = $field['label'];
        $analysisFields = $analysisFields ?? false;
        $requestValue = $changeRequest?->detail_payload[$name] ?? $record?->{$name};
        $analysisLabels = [
            'latar_belakang' => 'Latar Belakang',
            'pembahasan_analisis' => 'Pembahasan / Analisis',
            'maksud_tujuan' => 'Maksud dan Tujuan',
            'target_sasaran' => 'Target dan Sasaran',
            'standar_kebutuhan' => 'Standar Kebutuhan (unit)',
            'eksisting' => 'Eksisting (unit)',
            'user_pengguna' => 'User / Pengguna',
            'kondisi_baik' => 'Kondisi Alat Baik (unit)',
            'kondisi_rusak_berat' => 'Kondisi Alat Rusak Berat (unit)',
        ];
        $analysisPlaceholders = [
            'latar_belakang' => 'Contoh: Peralatan yang tersedia sudah tidak memadai untuk mendukung pelayanan.',
            'pembahasan_analisis' => 'Contoh: Kebutuhan 2 unit, sementara saat ini hanya tersedia 1 unit dalam kondisi baik.',
            'maksud_tujuan' => 'Contoh: Menjaga kelancaran dan mutu pelayanan kepada masyarakat.',
            'target_sasaran' => 'Contoh: Tersedianya 2 unit alat yang laik pakai pada tahun anggaran berjalan.',
            'standar_kebutuhan' => 'Contoh: 2',
            'eksisting' => 'Contoh: 1',
            'user_pengguna' => 'Contoh: Ruang IGD / Poli',
            'kondisi_baik' => 'Contoh: 1',
            'kondisi_rusak_berat' => 'Contoh: 0',
        ];
        if ($analysisFields) $label = $analysisLabels[$name] ?? $label;
        $isWide = $field['type'] === 'textarea' || ($analysisFields && in_array($name, ['latar_belakang', 'pembahasan_analisis', 'maksud_tujuan', 'target_sasaran'], true));
        $placeholder = $analysisFields ? ($analysisPlaceholders[$name] ?? '') : match ($name) {
            'nama_barang' => 'Masukkan nama barang atau komponen',
            'nama_pegawai' => 'Masukkan nama pegawai',
            'spesifikasi' => 'Tuliskan spesifikasi teknis dan keterangan kebutuhan...',
            'harga_satuan' => 'Masukkan harga satuan',
            'link_ekatalog' => 'https://e-katalog.lkpp.go.id/...',
            default => '',
        };
    @endphp
    <label class="rb-field {{ $isWide ? 'rb-wide' : '' }} {{ $field['type'] === 'file' ? 'rb-upload-card' : '' }} {{ $analysisFields ? 'rb-analysis-field' : '' }}">
        <span>{{ $label }} @if (!$analysisFields && !empty($field['required']))<b>*</b>@endif</span>
        @if ($field['type'] === 'textarea')
            <textarea name="{{ $name }}" rows="{{ $analysisFields ? 3 : 4 }}" maxlength="2000" placeholder="{{ $placeholder }}" @required(!$analysisFields && !empty($field['required']))>{{ old($name, $requestValue) }}</textarea>
        @elseif (in_array($name, ['satuan_1', 'satuan_2'], true) && isset($uraian_satu))
            <select name="{{ $name }}" data-searchable><option value="">Pilih Satuan</option>@foreach ($uraian_satu as $unit)<option value="{{ $unit->nama_uraian_1 }}" @selected(old($name, $requestValue ?? ($name === 'satuan_2' ? 'Tahun' : null)) === $unit->nama_uraian_1)>{{ $unit->nama_uraian_1 }}</option>@endforeach<option value="{{ $name === 'satuan_1' ? 'Unit' : 'Tahun' }}" @selected(old($name, $requestValue ?? ($name === 'satuan_2' ? 'Tahun' : null)) === ($name === 'satuan_1' ? 'Unit' : 'Tahun'))>{{ $name === 'satuan_1' ? 'Unit' : 'Tahun' }}</option></select>
        @elseif ($name === 'ppn' && isset($ppn))
            <select name="ppn" data-searchable><option value="0" @selected((string) old('ppn', $requestValue ?? 0) === '0')>Tanpa PPN</option><option value="{{ $ppn->ppn }}" @selected((string) old('ppn', $requestValue ?? $ppn->ppn) === (string) $ppn->ppn)>{{ $ppn->ppn }}% PPN</option></select>
        @elseif ($field['type'] === 'checkbox')
            <span class="rb-tax-switch"><input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $requestValue))><span>Dikenakan pajak sesuai konfigurasi</span></span>
        @else
            <input type="{{ $field['type'] === 'file' ? 'file' : $field['type'] }}" class="{{ match ($name) {'volume_1' => 'calc-volume', 'volume_2' => 'calc-coefficient', 'harga_satuan' => 'calc-price', default => ''} }}" name="{{ $name }}" value="{{ $field['type'] === 'file' ? '' : old($name, $requestValue ?? (in_array($name, ['volume_1', 'volume_2'], true) ? 1 : null)) }}" placeholder="{{ $placeholder }}" @if ($field['type'] === 'file') accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @endif @if ($field['type'] === 'number') step="{{ in_array($name, ['volume_1', 'volume_2'], true) ? '1' : 'any' }}" min="{{ $field['min'] ?? 0 }}" inputmode="decimal" @endif @if (in_array($name, ['bulan_tmt', 'tahun_tmt'], true) && ($config['route'] ?? null) === 'pegawai') readonly @endif @if (in_array($name, ['proyeksi_sisa_stok', 'kebutuhan_plus_buffer', 'kebutuhan_tahun_x1', 'rencana_pengadaan_tahun_x1'], true) && ($config['route'] ?? null) === 'persediaan') readonly @endif @if ($field['type'] !== 'file') maxlength="{{ $analysisFields ? 2000 : 255 }}" @endif @required(!$analysisFields && !empty($field['required']))>
        @endif
        @if ($field['type'] === 'file')
            <small>PDF, JPG, PNG, DOC, XLS; maksimum 5 MB per berkas.@if (!empty($changeRequest?->detail_payload[$name])) Dokumen dari permohonan sudah terlampir otomatis; unggah file baru hanya jika ingin menggantinya.@elseif ($record?->{$name}) Lampiran lama tetap digunakan bila file baru tidak dipilih.@endif</small>
        @endif
        @error($name)<small class="rm-error">{{ $message }}</small>@enderror
    </label>
@endforeach
