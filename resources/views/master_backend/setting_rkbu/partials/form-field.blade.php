@php
    $placeholders = [
        'kode_sub_kegiatan' => 'Contoh: 1.02.02.2.01.0014',
        'nama_sub_kegiatan' => 'Masukkan uraian lengkap nama sub kegiatan...',
        'tujuan_sub_kegiatan' => 'Tuliskan tujuan pelaksanaan sub kegiatan...',
        'indikator_sub_kegiatan' => 'Tuliskan indikator output / capaian...',
        'kode_aktivitas' => 'Contoh: AKT-001',
        'nama_aktivitas' => 'Masukkan nama aktivitas...',
        'kode_sub_kategori_rkbu' => 'Contoh: RKBU-01.02',
        'nama_sub_kategori_rkbu' => 'Masukkan nama sub kategori RKBU...',
        'kode_rekening_belanja' => 'Contoh: 5.1.02.01.01.0037',
        'nama_rekening_belanja' => 'Masukkan uraian nama rekening belanja...',
        'kode_jenis_belanja' => 'Contoh: 5.1',
        'nama_jenis_belanja' => 'Contoh: Belanja Operasi',
        'kode_jenis_kategori_rkbu' => 'Contoh: 5.1.02',
        'nama_jenis_kategori_rkbu' => 'Masukkan nama jenis kategori RKBU...',
        'kode_program' => 'Contoh: 1.02.02',
        'nama_program' => 'Masukkan nama program...',
        'kode_kegiatan' => 'Contoh: 1.02.02.2.01',
        'nama_kegiatan' => 'Masukkan nama kegiatan...',
        'kode_kategori_rekening' => 'Contoh: 5.1.02',
        'nama_kategori_rekening' => 'Masukkan nama kategori rekening...',
        'kode_obyek_belanja' => 'Contoh: 5.1.02.01',
        'nama_obyek_belanja' => 'Masukkan nama obyek belanja...',
        'kode_kategori_rkbu' => 'Contoh: 5.1.02.01.01',
        'nama_kategori_rkbu' => 'Masukkan nama kategori RKBU...',
        'kode_sub_kategori_rekening' => 'Contoh: 5.1.02.01.01.01',
        'nama_sub_kategori_rekening' => 'Masukkan nama sub kategori rekening...',
        'nama_sumber_dana' => 'Contoh: BLUD, APBD, atau Pendapatan Lainnya',
    ];
    $placeholder = $placeholders[$field['name']] ?? 'Pilih ' . strtolower($field['label']);
@endphp
<label class="admin-field rkbu-modal-field {{ $field['type'] === 'textarea' ? 'rkbu-modal-field--textarea' : '' }}">
    <span class="admin-field-label">{{ $field['label'] }}
        @if ($field['required'] ?? true)
            <em>*</em>
        @endif
    </span>
    @if ($field['type'] === 'select')
        <select name="{{ $field['name'] }}" required>
            <option value="">Pilih {{ strtolower($field['label']) }}</option>
            @foreach ($optionSets[$field['options']] ?? collect() as $option)
                <option value="{{ data_get($option, $field['value']) }}"
                    @selected((string) old($field['name']) === (string) data_get($option, $field['value']))>
                    {{ $field['code'] ?? null ? data_get($option, $field['code']) . ' · ' : '' }}{{ data_get($option, $field['text']) }}
                </option>
            @endforeach
        </select>
    @elseif ($field['type'] === 'choice')
        <select name="{{ $field['name'] }}" @if ($field['required'] ?? true) required @endif>
            <option value="">Pilih {{ strtolower($field['label']) }}</option>
            @foreach ($field['choices'] as $value => $label)
                <option value="{{ $value }}" @selected((string) old($field['name']) === (string) $value)>
                    {{ $label }}</option>
            @endforeach
        </select>
    @elseif ($field['type'] === 'textarea')
        <textarea name="{{ $field['name'] }}" rows="3" required maxlength="5000" placeholder="{{ $placeholder }}">{{ old($field['name']) }}</textarea>
    @else
        <input type="text" name="{{ $field['name'] }}" required maxlength="255"
            value="{{ old($field['name']) }}" autocomplete="off" placeholder="{{ $placeholder }}">
    @endif
    @error($field['name'])
        <small role="alert">{{ $message }}</small>
    @enderror
</label>
