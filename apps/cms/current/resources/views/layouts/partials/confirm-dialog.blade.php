{{-- DES-17: the one confirm dialog for every data-confirm-message (handler: public/assets/js/ux-runtime.js). Author: Ald1n <https://ald1n.com> --}}
<dialog class="a1-dialog a1-confirm" id="a1-confirm" data-a1-confirm role="alertdialog" aria-labelledby="a1-confirm-title" aria-describedby="a1-confirm-message" data-title-default="Potvrda radnje" data-title-danger="Potvrda opasne radnje">
    <div class="a1-dialog__head">
        <h2 class="a1-h2" id="a1-confirm-title" data-a1-confirm-title>Potvrda radnje</h2>
    </div>
    <div class="a1-dialog__body">
        <p class="a1-confirm__msg" id="a1-confirm-message" data-a1-confirm-message></p>
    </div>
    <div class="a1-dialog__foot">
        <button class="a1-btn" type="button" data-a1-confirm-cancel>{{ config('action_vocabulary.standard.cancel') }}</button>
        <button class="a1-btn a1-btn--primary" type="button" data-a1-confirm-ok>{{ config('action_vocabulary.standard.confirm') }}</button>
    </div>
</dialog>
