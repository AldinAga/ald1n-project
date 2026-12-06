{{-- Podešavanja koja utiču na novac: Administrator vidi vrednosti, izmene čuva samo SuperAdministrator. --}}
@unless($canEdit)
<div class="a1-alert" role="note">
    <x-icon name="alert" :size="20" :shell="true" />
    <div class="a1-alert__body"><p>Ovde vidiš trenutne vrednosti. Izmene na ovoj stranici čuva samo SuperAdministrator.</p></div>
</div>
@endunless
