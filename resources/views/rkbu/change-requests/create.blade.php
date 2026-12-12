@extends('layouts.admin')
@section('title', 'Ajukan Permintaan Perubahan RKBU')
@section('breadcrumb', 'Perencanaan / Permintaan Perubahan RKBU')
@push('styles')<link rel="stylesheet" href="{{ asset('css/rkbu-management.css') }}">@endpush
@section('content')
<main class="rkbu-management rb-page">
    <nav class="rb-tabs"><a href="{{ route('rkbu.change-requests.index') }}">Permintaan Perubahan</a><a class="is-current" href="{{ route('rkbu.change-requests.create') }}">Ajukan Permintaan</a></nav>
    <header class="rb-hero"><div class="rb-hero-copy"><h1>Ajukan Permintaan Perubahan RKBU</h1><p>Fase: {{ $phaseName }}. Permintaan memerlukan surat usulan resmi PDF dan konfirmasi Perencana atau Super Admin.</p></div></header>
    @if($errors->any())<div class="rm-alert error" role="alert">{{ $errors->first() }}</div>@endif
    <form class="rb-form-card" method="post" action="{{ route('rkbu.change-requests.store') }}" enctype="multipart/form-data" id="rkbuChangeRequestForm">
        @csrf
        <div class="rb-form-grid">
            <label class="rb-field"><span>Jenis Permintaan <b>*</b></span><select name="jenis_permintaan" required id="changeType"><option value="penambahan" @selected(old('jenis_permintaan', 'penambahan') === 'penambahan')>Penambahan</option><option value="pergeseran" @selected(old('jenis_permintaan') === 'pergeseran')>Pergeseran / Pengurangan RKBU</option></select></label>
            <label class="rb-field"><span>Modul RKBU <b>*</b></span><select name="module" required id="changeModule">@foreach($modules as $key => $item)<option value="{{ $key }}" @selected(old('module', $module) === $key)>{{ $item['label'] }}</option>@endforeach</select></label>
            <label class="rb-field rb-wide" id="sourceRecordField"><span>RKBU asal <b>* untuk pergeseran</b></span><select name="rkbu_id" id="sourceRecord"><option value="">Pilih RKBU asal</option>@foreach($records as $record)<option value="{{ $record->rkbu_id }}" data-module="{{ $record->request_module }}" @selected(old('rkbu_id') === $record->rkbu_id)>{{ $record->nama_barang ?? $record->nama_pegawai ?? 'Item RKBU' }} · {{ $record->rkbu?->nomor_rkbu }} · Rp {{ number_format((float) $record->total_anggaran, 0, ',', '.') }}</option>@endforeach</select><small>Daftar hanya menampilkan RKBU milik Anda pada tahun anggaran aktif.</small></label>
            <label class="rb-field rb-wide"><span>Subkategori tujuan <b>*</b></span><select name="sub_kategori_rkbu_id" required data-searchable id="targetSubcategory"><option value="">Pilih subkategori tujuan</option>@foreach($subcategories as $item)<option value="{{ $item->id_sub_kategori_rkbu }}" data-modules="{{ $item->request_modules }}" @selected(old('sub_kategori_rkbu_id') === $item->id_sub_kategori_rkbu)>{{ $item->kode_sub_kategori_rkbu }} — {{ $item->nama_sub_kategori_rkbu }}</option>@endforeach</select></label>
            <label class="rb-field"><span>Sumber Dana <b>*</b></span><select name="jenis_sumber_dana" required><option value="BLUD" @selected(old('jenis_sumber_dana', 'BLUD') === 'BLUD')>BLUD</option><option value="Non BLUD" @selected(old('jenis_sumber_dana') === 'Non BLUD')>Non BLUD</option></select></label>
            <label class="rb-field" id="shiftAmountField" hidden><span>Total anggaran setelah pengurangan <b>*</b></span><input name="nilai_anggaran_diminta" id="shiftAmount" type="number" step="0.01" min="0" value="{{ old('nilai_anggaran_diminta') }}"><small>Isi total RKBU asal setelah dikurangi.</small></label>
            <label class="rb-field" id="additionAmountField"><span>Total anggaran usulan (otomatis)</span><input id="additionAmountPreview" type="text" readonly value="Rp 0"><small>Nilai dihitung dari rincian di bawah dan dipakai untuk pemeriksaan sisa pagu rekening.</small></label>
            <input type="hidden" name="nilai_anggaran_diminta" id="additionAmount" value="{{ old('nilai_anggaran_diminta', 0) }}">
            <div id="additionDetails" class="rb-wide">
                <div class="rb-section-heading"><span>1</span><div><h2>Rincian RKBU Baru</h2><p>Isi data item satu kali. Setelah permintaan disetujui, rincian ini akan terisi otomatis pada form RKBU.</p></div></div>
                @foreach($detailFields as $moduleKey => $fields)
                    <section class="rb-form-grid" data-detail-module="{{ $moduleKey }}" @if($moduleKey !== old('module', $module)) hidden @endif>
                        @foreach($fields as $field)
                            @php($fieldName = $field['name'])
                            @php($inputName = 'detail[' . $fieldName . ']')
                            <label class="rb-field {{ $field['type'] === 'textarea' || $field['type'] === 'file' ? 'rb-wide' : '' }}" data-detail-field>
                                <span>{{ $field['label'] }} @if(!empty($field['required']))<b>*</b>@endif</span>
                                @if($field['type'] === 'textarea')
                                    <textarea name="{{ $inputName }}" rows="3" maxlength="5000" @required(!empty($field['required']))>{{ old('detail.' . $fieldName) }}</textarea>
                                @elseif($field['type'] === 'checkbox')
                                    <input type="checkbox" name="{{ $inputName }}" value="1" @checked(old('detail.' . $fieldName))>
                                @elseif($field['type'] === 'select')
                                    <select name="{{ $inputName }}"><option value="">Pilih</option>@foreach($field['options'] as $value => $label)<option value="{{ $value }}" @selected(old('detail.' . $fieldName) === $value)>{{ $label }}</option>@endforeach</select>
                                @else
                                    <input type="{{ $field['type'] }}" name="{{ $inputName }}" value="{{ $field['type'] === 'file' ? '' : old('detail.' . $fieldName) }}" @if($field['type'] === 'file') accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" @endif @if($field['type'] === 'number') min="{{ $field['min'] ?? 0 }}" step="any" data-calc-field="{{ $fieldName }}" @endif @required(!empty($field['required']))>
                                @endif
                                @if($field['type'] === 'file')<small>Lampiran ini ikut tersimpan sebagai dokumen KAP, maksimum 5 MB.</small>@endif
                                @error('detail.' . $fieldName)<small class="rm-error">{{ $message }}</small>@enderror
                            </label>
                        @endforeach
                    </section>
                @endforeach
            </div>
            <label class="rb-field rb-wide" data-shift-field><span>Nama barang / kebutuhan <b>*</b></span><input name="nama_barang" maxlength="255" value="{{ old('nama_barang') }}"></label>
            <label class="rb-field rb-wide" data-shift-field><span>Spesifikasi / rincian</span><textarea name="spesifikasi" rows="3" maxlength="5000">{{ old('spesifikasi') }}</textarea></label>
            <label class="rb-field rb-wide"><span>Alasan permintaan <b>*</b></span><textarea name="alasan" rows="4" maxlength="5000" required>{{ old('alasan') }}</textarea></label>
            <label class="rb-field rb-wide"><span>Surat usulan pergeseran / penambahan (PDF) <b>*</b></span><input type="file" name="surat_usulan" accept="application/pdf,.pdf" required><small>PDF maksimum 10 MB. Surat ini menjadi dokumen pendukung permintaan/KAP.</small></label>
        </div>
        <footer class="rb-form-footer"><a class="rb-cancel-button" href="{{ route('rkbu.change-requests.index') }}">Batal</a><button class="rb-save-button" type="submit">Kirim Permintaan</button></footer>
    </form>
</main>
@endsection
@push('scripts')
<script>
(() => {
    const form = document.getElementById('rkbuChangeRequestForm');
    const moduleSelect = document.getElementById('changeModule');
    const typeSelect = document.getElementById('changeType');
    const recordField = document.getElementById('sourceRecordField');
    const recordSelect = document.getElementById('sourceRecord');
    const targetSubcategory = document.getElementById('targetSubcategory');
    const additionAmount = document.getElementById('additionAmount');
    const amountPreview = document.getElementById('additionAmountPreview');
    const money = new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0});
    const val = (name, fallback = 0) => Number(form.querySelector(`[name="detail[${name}]"]`)?.value || fallback);
    const checked = (name) => Boolean(form.querySelector(`[name="detail[${name}]"]`)?.checked);
    const calculate = () => {
        const module = moduleSelect.value;
        let total = 0;
        if (module === 'pegawai') {
            const months = val('bulan');
            const salary = val('gaji_pokok') * months * val('koefisien_gaji') * (1 + (val('bpjs_kesehatan') + val('bpjs_tk') + val('bpjs_jht')) / 100);
            total = salary + val('remunerasi') * months * val('koefisien_remunerasi');
        } else {
            const quantity = module === 'persediaan' ? val('rencana_pengadaan_tahun_x1') : val('volume_1') * (val('volume_2', 1) || 1);
            const subtotal = quantity * val('harga_satuan');
            total = subtotal + (checked('is_ppn') ? subtotal * val('ppn') / 100 : 0);
        }
        additionAmount.value = Number.isFinite(total) ? total.toFixed(2) : '0';
        amountPreview.value = money.format(Number.isFinite(total) ? total : 0);
    };
    const refresh = () => {
        const shifting = typeSelect.value === 'pergeseran';
        const activeModule = moduleSelect.value;
        recordField.hidden = !shifting;
        recordSelect.required = shifting;
        recordSelect.disabled = !shifting;
        document.getElementById('shiftAmountField').hidden = !shifting;
        document.getElementById('additionAmountField').hidden = shifting;
        document.getElementById('additionDetails').hidden = shifting;
        document.getElementById('shiftAmount').disabled = !shifting;
        document.getElementById('shiftAmount').required = shifting;
        additionAmount.disabled = shifting;
        form.querySelectorAll('[data-shift-field]').forEach((field) => {
            field.hidden = !shifting;
            const input = field.querySelector('input,textarea');
            input.required = shifting && field.querySelector('span')?.textContent.includes('*');
            input.disabled = !shifting;
        });
        form.querySelectorAll('[data-detail-module]').forEach((section) => {
            const active = !shifting && section.dataset.detailModule === activeModule;
            section.hidden = !active;
            section.querySelectorAll('input,textarea,select').forEach((input) => {
                input.disabled = !active;
            });
        });
        [...recordSelect.options].forEach((option) => {
            if (!option.dataset.module) return;
            option.hidden = option.dataset.module !== activeModule;
            if (option.hidden && option.selected) recordSelect.value = '';
        });
        [...targetSubcategory.options].forEach((option) => {
            if (!option.dataset.modules) return;
            option.hidden = !option.dataset.modules.split(',').includes(activeModule);
            if (option.hidden && option.selected) targetSubcategory.value = '';
        });
        calculate();
    };
    form.addEventListener('input', calculate);
    form.addEventListener('change', calculate);
    typeSelect.addEventListener('change', refresh);
    moduleSelect.addEventListener('change', refresh);
    refresh();
})();
</script>
@endpush
