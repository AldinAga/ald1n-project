@php $formId = $formId ?? null; @endphp
@foreach($filterFields as $field)
    @php
        $typeIds = $field->productTypes->pluck('id')->implode(',');
        $selectedValue = request('spec_filters.'.$field->id, '');
        $selectedDetail = request('spec_details.'.$field->id, '');
    @endphp
    <div class="filter-spec-group" data-filter-spec-wrapper data-filter-field-id="{{ $field->id }}" data-filter-type-ids="{{ $typeIds }}">
        @if($field->filter_type === 'select')
            <label class="a1-field">
                <span class="a1-label">{{ $field->name }}</span>
                <select class="a1-select" name="spec_filters[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif data-filter-spec-field="{{ $field->id }}" data-parent-field-id="{{ $field->parent_field_id }}">
                    <option value="">Sve opcije</option>
                    @foreach($field->options as $option)
                        <option value="{{ $option->value }}" data-option-id="{{ $option->id }}" data-parent-option-ids="{{ $option->parentOptions->pluck('id')->implode(',') }}" @selected((string)$selectedValue === (string)$option->value)>{{ $option->label }}</option>
                    @endforeach
                </select>
                @if($field->parent_field_id)<small class="a1-help" data-filter-dependency-help>Prvo izaberi povezanu roditeljsku opciju.</small>@endif
            </label>
        @elseif($field->filter_type === 'range')
            <label class="a1-field"><span class="a1-label">{{ $field->name }} od @if($field->unit)({{ $field->unit }})@endif</span><input class="a1-input" name="spec_min[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif type="number" step="0.0001" value="{{ request('spec_min.'.$field->id) }}"></label>
            <label class="a1-field"><span class="a1-label">{{ $field->name }} do @if($field->unit)({{ $field->unit }})@endif</span><input class="a1-input" name="spec_max[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif type="number" step="0.0001" value="{{ request('spec_max.'.$field->id) }}"></label>
        @elseif($field->filter_type === 'boolean')
            <label class="a1-field"><span class="a1-label">{{ $field->name }}</span><select class="a1-select" name="spec_filters[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif data-filter-spec-field="{{ $field->id }}"><option value="">Sve</option><option value="1" @selected((string)$selectedValue === '1')>Da</option><option value="0" @selected((string)$selectedValue === '0')>Ne</option></select></label>
        @else
            <label class="a1-field"><span class="a1-label">{{ $field->name }}</span><input class="a1-input" name="spec_filters[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif value="{{ $selectedValue }}" placeholder="Pretraži vrednost"></label>
        @endif
        @if($field->detail_input_enabled)
            <label class="a1-field"><span class="a1-label">{{ $field->detail_label ?: 'Tačan model / detalj' }}</span><input class="a1-input" name="spec_details[{{ $field->id }}]"@if($formId) form="{{ $formId }}"@endif value="{{ $selectedDetail }}" placeholder="{{ $field->detail_placeholder }}"></label>
        @endif
    </div>
@endforeach
