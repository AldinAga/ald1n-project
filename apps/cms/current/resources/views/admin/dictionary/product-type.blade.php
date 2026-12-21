@extends('layouts.app')
@section('title','Specifikacije: '.$item->name)
@section('content')
@include('admin.products.partials.styles')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/ald1n-admin-type-settings.css') }}?v={{ @filemtime(public_path('assets/css/ald1n-admin-type-settings.css')) ?: config('app.version') }}">
@endpush
@include('admin.settings.partials.context-nav', ['settingsSection' => 'Pravila i šifarnici'])
@php
    // Polja se dele na uključena (gore, prevlačiva) i dostupna (sklopiva grupa); redosled i sort_order ostaju kao u zajedničkom prikazu.
    $allFields = collect($orderedFields ?? $fields ?? [])->values();
    $assignedById = $item->fields->keyBy('id');
    $rowsOn = collect();
    $rowsOff = collect();
    foreach ($allFields as $index => $field) {
        $assigned = $assignedById->get($field->id);
        $row = ['field' => $field, 'pivot' => $assigned?->pivot, 'index' => $index];
        if ((bool) old('field_config.'.$field->id.'.enabled', (bool) $assigned)) {
            $rowsOn->push($row);
        } else {
            $rowsOff->push($row);
        }
    }
    $requiredCore = (array) old('required_core_fields', $item->required_core_fields_json ?? []);
@endphp
<div class="a1-ops a1-ts">
<header class="a1-pagehead">
    <div class="a1-pagehead__text">
        <span class="a1-eyebrow">Tip artikla</span>
        <h1 class="a1-title">Podešavanje tipa: {{ $item->name }}</h1>
{{-- legacy-v2.1.3-smoke: <h1>Specifikacije: {{ $item->name }}</h1> --}}
        <p class="a1-lead">Uključi polja koja pripadaju ovom tipu, označi šta je obavezno i šta je filter. Veze između opcija uređuju se u <a href="{{ route('admin.dictionary.index','specification-fields') }}">Biblioteci specifikacija</a>.</p>
    </div>
    <div class="a1-pagehead__actions">
        <a class="a1-btn" href="{{ route('admin.dictionary.index','product-types') }}"><x-icon name="chevron-left" size="17" /> Svi tipovi</a>
        <button class="a1-btn" type="button" data-sort-edit-start><x-icon name="grip" size="17" /> Uredi raspored</button>
    </div>
</header>

<nav aria-label="Šifarnici"><ul class="a1-tabs">@foreach($definitions as $key=>$def)<li><a class="a1-tabs__link" href="{{ route('admin.dictionary.index',$key) }}" @if($key==='product-types') aria-current="page" @endif>{{ $def['label'] }}</a></li>@endforeach</ul></nav>

<form class="a1-form" data-product-type-settings-form id="product-type-basic" method="post" action="{{ route('admin.dictionary.update',['product-types',$item->id]) }}">
    @csrf @method('PUT')

    <section class="a1-card a1-ts-basic" aria-label="Osnovno">
        <div class="a1-pc-facts">
            <div><span class="{{ $item->status === 'active' ? 'a1-pill a1-pill--ok' : 'a1-pill a1-pill--off' }}" data-status="{{ $item->status }}">{{ $item->status === 'active' ? 'Aktivno' : 'Neaktivno' }}</span><strong>{{ $item->products_count }} artikala koristi ovaj tip</strong></div>
            <div><span>Automatska kategorija</span><strong>{{ $item->category?->name ?? 'Nije povezana' }}</strong></div>
            <div><span>Aktivne specifikacije</span><strong>{{ $item->fields->count() }}</strong></div>
        </div>
        <div class="a1-pc-grid">
            <label class="a1-field"><span class="a1-label">Naziv *</span><input class="a1-input" name="name" required maxlength="120" value="{{ old('name',$item->name) }}"></label>
            <label class="a1-field"><span class="a1-label">Status</span><select class="a1-select" name="status"><option value="active" @selected(old('status',$item->status??'active')==='active')>Aktivno</option><option value="inactive" @selected(old('status',$item->status)==='inactive')>Neaktivno</option></select></label>
        </div>
        <details class="a1-ts-details">
            <summary class="a1-ts-sum">Napredna pravila tipa</summary>
            <div class="a1-pc-grid a1-ts-details__body">
                <label class="a1-field"><span class="a1-label">Slug</span><input class="a1-input" name="slug" maxlength="140" value="{{ old('slug',$item->slug) }}" placeholder="automatski"></label>
                <label class="a1-field"><span class="a1-label">Redosled</span><input class="a1-input" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order',$item->sort_order??0) }}" data-sort-order-input></label>
                <p class="a1-help a1-pc-span2">Kategorija se ne bira ručno. Sistem je automatski pronalazi ili kreira iz naziva tipa i dodeljuje svim artiklima tog tipa.</p>
                <label class="a1-field a1-pc-span2"><span class="a1-label">Opis</span><textarea class="a1-textarea" name="description">{{ old('description',$item->description) }}</textarea></label>
                <label class="a1-field"><span class="a1-label">Podrazumevani status novog artikla</span><select class="a1-select" name="default_product_status">@foreach(['draft'=>'Nacrt','active'=>'Aktivan','inactive'=>'Neaktivan'] as $value=>$label)<option value="{{ $value }}" @selected(old('default_product_status',$item->default_product_status??'draft')===$value)>{{ $label }}</option>@endforeach</select></label>
                <label class="a1-field"><span class="a1-label">Minimum kompletnosti za aktivaciju</span><input class="a1-input" type="number" name="minimum_completeness_percent" min="0" max="100" step="1" value="{{ old('minimum_completeness_percent',$item->minimum_completeness_percent??0) }}"><small class="a1-help">Artikal ispod ovog procenta ne može postati aktivan.</small></label>
                <label class="a1-check"><input class="a1-check__input" type="checkbox" name="auto_name_enabled" value="1" @checked(old('auto_name_enabled',$item->auto_name_enabled))><span class="a1-check__box" aria-hidden="true"></span><span>Automatski formiraj naziv kada je polje prazno</span></label>
                <label class="a1-field a1-pc-span2"><span class="a1-label">Šablon naziva</span><input class="a1-input" name="name_template" maxlength="500" value="{{ old('name_template',$item->name_template) }}" placeholder="{brand} {line} {model} {cpu_family} {cpu_detail} {ram} {storage}"><small class="a1-help">Koristi osnovne promenljive {brand}, {line}, {model}, {type}, {sku} i slug svakog dodeljenog polja.</small></label>
                <fieldset class="a1-fieldset a1-pc-span2">
                    <legend class="a1-label">Obavezni osnovni podaci</legend>
                    <div class="a1-pc-grid">
                        @foreach(['brand'=>'Brend','line'=>'Linija artikla','model'=>'Model artikla','description'=>'Opis','price'=>'Cena'] as $value=>$label)
                            <label class="a1-check"><input class="a1-check__input" type="checkbox" name="required_core_fields[]" value="{{ $value }}" @checked(in_array($value,$requiredCore,true))><span class="a1-check__box" aria-hidden="true"></span><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                    <small class="a1-help">Kategorija se ne bira ručno i zato nije zaseban uslov kompletnosti.</small>
                </fieldset>
            </div>
        </details>
    </section>

    {{-- product-type-workspace-batch2 --}}
    <section class="a1-card a1-ts-fields" data-product-type-workspace id="product-type-fields" aria-labelledby="pt-work">
        <div class="a1-pc-fieldhead">
            <h2 class="a1-h3" id="pt-work">Specifikacije za {{ $item->name }}</h2>
            <p class="a1-pc-status" id="product-type-field-status" aria-live="polite">
                <strong data-product-type-enabled-count>0</strong> <span>uključenih polja</span> <span aria-hidden="true">·</span> <span data-product-type-visible-count>0</span> <span>prikazano</span>
            </p>
        </div>

        <div class="a1-pc-tools">
            <label class="a1-field">
                <span class="a1-label">Pronađi polje</span>
                <input class="a1-input" type="search" data-product-type-field-search placeholder="Npr. procesor, RAM, boja..." autocomplete="off" aria-describedby="product-type-field-status">
            </label>
            <div class="a1-pc-seg" role="group" aria-label="Prikaži polja">
                <button class="a1-btn a1-btn--sm is-active" type="button" data-product-type-field-filter="all" aria-pressed="true">Sva</button>
                <button class="a1-btn a1-btn--sm" type="button" data-product-type-field-filter="enabled" aria-pressed="false">Uključena</button>
                <button class="a1-btn a1-btn--sm" type="button" data-product-type-field-filter="disabled" aria-pressed="false">Isključena</button>
            </div>
        </div>

        <details class="a1-ts-details" id="product-type-preview">
            <summary class="a1-ts-sum">Pregled forme (<span data-product-type-preview-count>0 polja</span>)</summary>
            <div class="a1-ts-details__body">
                <div class="a1-pc-preview" data-product-type-preview-list></div>
                <p class="a1-muted" data-product-type-preview-empty hidden>Uključi bar jedno specifikaciono polje da bi se prikazao pregled.</p>
            </div>
        </details>

        @foreach(['on','off'] as $group)
            @php($groupRows = $group === 'on' ? $rowsOn : $rowsOff)
            @if($group === 'off' && $groupRows->isNotEmpty())
                <details class="a1-ts-details a1-ts-avail" data-ts-available>
                    <summary class="a1-ts-sum">Dostupna polja (<span data-ts-available-count>{{ $groupRows->count() }}</span>)</summary>
            @endif
            <div class="a1-ts-list {{ $group === 'off' ? 'a1-ts-list--off' : '' }}" @if($group === 'on') data-template-field-table data-dictionary-sortable data-reorder-url="{{ route('admin.dictionary.product-type.fields.reorder',$item) }}" data-sort-scope="product-type-fields" @else data-ts-available-list @endif>
                @foreach($groupRows as $row)
                    @php($field = $row['field'])
                    @php($pivot = $row['pivot'])
                    @php($fid = $field->id)
                    @php($isOn = $group === 'on')
                    <article class="a1-ts-row {{ $isOn ? '' : 'is-disabled' }}" data-template-field-row data-sort-id="{{ $fid }}" @if($isOn) data-sort-item @endif>
                        @if($isOn)
                            <button class="a1-pc-handle a1-ts-handle" type="button" data-sort-handle aria-label="Prevuci polje {{ $field->name }}"><x-icon name="grip" size="18" /><span>Prevuci</span></button>
                        @endif
                        <label class="a1-check a1-ts-on"><input class="a1-check__input" type="checkbox" name="field_config[{{ $fid }}][enabled]" value="1" @checked(old('field_config.'.$fid.'.enabled',$isOn))><span class="a1-check__box" aria-hidden="true"></span><span class="a1-ts-name"><strong data-field-name>{{ $field->name }}</strong><small class="a1-help">{{ $field->slug }} · {{ $field->data_type }}@if($field->unit) · {{ $field->unit }}@endif</small></span></label>
                        <label class="a1-check a1-ts-flag"><input class="a1-check__input" type="checkbox" name="field_config[{{ $fid }}][is_required]" value="1" aria-label="Obavezno: {{ $field->name }}" @checked(old('field_config.'.$fid.'.is_required',$pivot?->is_required))><span class="a1-check__box" aria-hidden="true"></span><span>Obavezno</span></label>
                        <label class="a1-check a1-ts-flag"><input class="a1-check__input" type="checkbox" name="field_config[{{ $fid }}][is_filterable]" value="1" aria-label="Filter: {{ $field->name }}" @checked(old('field_config.'.$fid.'.is_filterable',$pivot?->is_filterable))><span class="a1-check__box" aria-hidden="true"></span><span>Filter</span></label>
                        <details class="a1-ts-more">
                            <summary class="a1-btn a1-btn--sm" aria-label="Više opcija: {{ $field->name }}">Više</summary>
                            <div class="a1-pc-grid a1-ts-more__body">
                                <label class="a1-field"><span class="a1-label">Redosled</span><input class="a1-input" type="number" min="0" step="1" name="field_config[{{ $fid }}][sort_order]" value="{{ old('field_config.'.$fid.'.sort_order',$pivot?->sort_order??(($row['index']+1)*10)) }}" data-sort-order-input></label>
                                <label class="a1-field"><span class="a1-label">Težina</span><input class="a1-input" type="number" min="1" max="100" step="1" name="field_config[{{ $fid }}][completeness_weight]" value="{{ old('field_config.'.$fid.'.completeness_weight',$pivot?->completeness_weight??1) }}"></label>
                                <label class="a1-field"><span class="a1-label">Podrazumevana vrednost</span><input class="a1-input" name="field_config[{{ $fid }}][default_value]" value="{{ old('field_config.'.$fid.'.default_value',$pivot?->default_value) }}"></label>
                                @if($field->detail_input_enabled)<label class="a1-field"><span class="a1-label">Podrazumevani detalj</span><input class="a1-input" name="field_config[{{ $fid }}][default_detail]" value="{{ old('field_config.'.$fid.'.default_detail',$pivot?->default_detail) }}"></label>@endif
                                <div class="a1-pc-flags a1-pc-span2"><label class="a1-check"><input class="a1-check__input" type="checkbox" name="field_config[{{ $fid }}][show_in_summary]" value="1" @checked(old('field_config.'.$fid.'.show_in_summary',$pivot?->show_in_summary))><span class="a1-check__box" aria-hidden="true"></span><span>Sažetak</span></label><label class="a1-check"><input class="a1-check__input" type="checkbox" name="field_config[{{ $fid }}][include_in_name]" value="1" @checked(old('field_config.'.$fid.'.include_in_name',$pivot?->include_in_name))><span class="a1-check__box" aria-hidden="true"></span><span>Naziv</span></label></div>
                            </div>
                        </details>
                    </article>
                @endforeach
            </div>
            @if($group === 'off' && $groupRows->isNotEmpty())
                </details>
            @endif
        @endforeach
    </section>

    <div class="a1-actionbar">
        <p class="a1-actionbar__status"><strong>Sačuvaj podešavanja tipa.</strong> Promene polja mogu pokrenuti ponovni obračun kompletnosti artikala.</p>
        <div class="a1-actionbar__buttons"><button class="a1-btn a1-btn--primary"><x-icon name="check-circle" size="17" /> Sačuvaj sve izmene</button></div>
    </div>
</form>

<div class="a1-actionbar" data-sort-finish-bar hidden>
    <p class="a1-actionbar__status" data-sort-status>Prevuci kartice specifikacija u željeni redosled.</p>
    <div class="a1-actionbar__buttons"><button class="a1-btn a1-btn--primary" type="button" data-sort-edit-finish><x-icon name="check-circle" size="17" /> Završi uređivanje</button></div>
</div>
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('_csp_nonce') }}" src="{{ asset('assets/js/type-settings.js') }}?v={{ @filemtime(public_path('assets/js/type-settings.js')) ?: config('app.version') }}" defer></script>
@endpush
@endsection

@push('scripts')
<script nonce="{{ request()->attributes->get('_csp_nonce') }}" src="{{ asset('assets/js/dictionary-sort-manager.js') }}?v={{ config('app.version') }}" defer></script>
@endpush
