@php
    $name = $field['name'];
    $metaName = $prefix.'.'.$name;
    $inputName = $prefix.'['.$name.']';
    $value = old($metaName, \App\Services\Admin\ContentSchema::formValue($content, $field));
    $type = $field['type'];
    $id = 'field-'.str_replace(['_', '.', '[', ']'], '-', $prefix.'-'.$name);
    $wide = ! empty($field['wide']);
    $inputClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    $labelClass = 'mb-1.5 block font-ui text-[11px] font-semibold uppercase tracking-wider text-slate-500';
@endphp

<div id="{{ $id }}-field" class="{{ $wide ? 'sm:col-span-2' : '' }}">
    @if($type === 'checkbox')
        <input type="hidden" name="{{ $inputName }}" value="0">
        <label for="{{ $id }}" class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-700 transition hover:border-brand-300">
            <input id="{{ $id }}" type="checkbox" name="{{ $inputName }}" value="1" @checked((string) $value === '1') class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
            {{ $field['label'] }}
        </label>
    @else
        <label for="{{ $id }}" class="{{ $labelClass }}">{{ $field['label'] }}</label>

        @if($type === 'select' || $type === 'tristate')
            <select id="{{ $id }}" name="{{ $inputName }}" class="{{ $inputClass }}">
                @foreach($field['options'] ?? [] as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @elseif($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $inputName }}" rows="{{ $field['rows'] ?? 4 }}" class="{{ $inputClass }}">{{ $value }}</textarea>
        @elseif($type === 'html')
            @include('admin.partials.code-editor', [
                'inputName' => $inputName,
                'id' => $id,
                'value' => $value,
                'rows' => $field['rows'] ?? 8,
                'toolbar' => true,
            ])
        @elseif($type === 'multicheck')
            <div class="grid grid-cols-2 gap-1.5 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-3">
                @foreach($field['options'] ?? [] as $optionValue => $optionLabel)
                    <label class="flex items-center gap-2 rounded-lg px-1.5 py-1 text-sm text-slate-700 transition hover:bg-brand-50">
                        <input type="checkbox" name="{{ $inputName }}[]" value="{{ $optionValue }}" @checked(in_array((string) $optionValue, array_map('strval', (array) $value), true)) class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        <span>{{ $optionLabel }}</span>
                    </label>
                @endforeach
            </div>
        @elseif($type === 'list')
            <input id="{{ $id }}" type="text" name="{{ $inputName }}" value="{{ implode(', ', array_map('strval', (array) $value)) }}" placeholder="{{ $field['placeholder'] ?? 'Comma separated values' }}" class="{{ $inputClass }}">
        @elseif($type === 'media')
            @include('admin.partials.media-field', ['inputName' => $inputName, 'value' => $value])
        @elseif($type === 'gallery')
            @include('admin.partials.gallery-field', ['inputName' => $inputName, 'value' => (array) $value, 'id' => $id])
        @elseif($type === 'relation')
            @php $options = \App\Services\Admin\ContentSchema::relationOptions($field['relation']); @endphp
            @if(! empty($field['multiple']))
                <input type="search" data-option-filter="{{ $id }}" placeholder="Filter options&hellip;" class="mb-2 w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15" autocomplete="off">
                <select id="{{ $id }}" name="{{ $inputName }}[]" multiple size="8" class="{{ $inputClass }}">
                    @foreach($options as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, array_map('strval', (array) $value), true))>{{ $optionLabel }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Hold Ctrl / Cmd to select more than one.</p>
            @else
                <select id="{{ $id }}" name="{{ $inputName }}" class="{{ $inputClass }}">
                    <option value="">&mdash; None &mdash;</option>
                    @foreach($options as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            @endif
        @else
            <input id="{{ $id }}" type="{{ in_array($type, ['url', 'number'], true) ? $type : 'text' }}" name="{{ $inputName }}" value="{{ $value }}" placeholder="{{ $field['placeholder'] ?? '' }}" @if(isset($field['min'])) min="{{ $field['min'] }}" @endif class="{{ $inputClass }}">
        @endif
    @endif

    @if(! empty($field['help']))
        <p class="mt-1.5 text-xs leading-relaxed text-slate-500">{{ $field['help'] }}</p>
    @endif

    @error($metaName)
        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
    @enderror
</div>
