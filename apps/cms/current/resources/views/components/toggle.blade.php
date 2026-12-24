{{-- On/off switch: a real checkbox with role="switch". Extra attributes (data-autosave, aria-label) go to the input. Author: Ald1n <https://ald1n.com> --}}
@props(['name', 'checked' => false])
<label class="a1-check">
    <input {{ $attributes->class('a1-check__input') }} type="checkbox" role="switch" name="{{ $name }}" value="1" autocomplete="off" @checked($checked)>
    <span class="a1-switch__track" aria-hidden="true"></span>
    {{ $slot }}
    <span class="a1-toggle__state" aria-hidden="true"><span class="a1-toggle__on">Uključen</span><span class="a1-toggle__off">Isključen</span></span>
</label>
