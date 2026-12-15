<div class="workflow-modal-field">
    <label for="workflow-field-{{ $field['name'] }}">{{ $field['label'] }} @if($field['required'] ?? true)<em>*</em>@endif</label>
    @if($field['type'] === 'select')
        <select id="workflow-field-{{ $field['name'] }}" name="{{ $field['name'] }}" aria-label="{{ $field['label'] }}" @if($field['required'] ?? true) required @endif>
            <option value="">Pilih {{ strtolower($field['label']) }}</option>
            @foreach(($optionSets[$field['options']] ?? collect()) as $option)
                <option value="{{ data_get($option, $field['value']) }}" @selected((string)old($field['name']) === (string)data_get($option, $field['value']))>{{ ($field['code'] ?? null) ? data_get($option, $field['code']).' · ' : '' }}{{ data_get($option, $field['text']) }}</option>
            @endforeach
        </select>
    @elseif($field['name'] === 'step_order')
        <div class="workflow-order-control">
            <button type="button" data-step-adjust="-1" aria-label="Kurangi urutan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/></svg></button>
            <input id="workflow-field-{{ $field['name'] }}" type="number" name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif min="{{ $field['min'] ?? 1 }}" max="99" value="{{ old($field['name'], 1) }}" autocomplete="off">
            <button type="button" data-step-adjust="1" aria-label="Tambah urutan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
        </div>
    @else
        <input id="workflow-field-{{ $field['name'] }}" type="{{ $field['type'] }}" name="{{ $field['name'] }}" @if($field['required'] ?? true) required @endif maxlength="255" @if(isset($field['min'])) min="{{ $field['min'] }}" @endif value="{{ old($field['name']) }}" autocomplete="off" @if($field['name'] === 'hierarchy_level') placeholder="Contoh: 2" @endif>
    @endif
    @error($field['name'])<small class="workflow-modal-error">{{ $message }}</small>@enderror
</div>
