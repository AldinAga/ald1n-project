/* Brza izmena cijene i lagera na kartici kataloga (ADM-06). Samo ovlasceni dobijaju [data-inline-field] dugmad. */
(() => {
    'use strict';

    const grid = document.querySelector('[data-catalog-grid]');
    if (!grid) return;

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const money = new Intl.NumberFormat('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const labels = { price: 'Cena', stock: 'Lager' };

    const format = (field, value, card) => (field === 'price'
        ? `${money.format(Number(value))} ${card.dataset.inlineCurrency || ''}`.trim()
        : String(value));

    const firstError = (payload, fallback) => {
        const errors = payload && payload.errors;
        const first = errors ? Object.values(errors)[0] : null;
        return (Array.isArray(first) && first[0]) || (payload && payload.message) || fallback;
    };

    const errorText = (status, payload) => {
        if (status === 409) return firstError(payload, 'Artikal je u međuvremenu izmenjen. Osveži stranicu i pokušaj ponovo.');
        if (status === 403) return firstError(payload, 'Nemaš pravo da menjaš ovaj podatak.');
        if (status === 422) return firstError(payload, 'Unesena vrednost nije ispravna.');
        return firstError(payload, 'Čuvanje nije uspelo. Pokušaj ponovo.');
    };

    const showValue = (card, field, value) => {
        const button = card.querySelector(`[data-inline-field="${field}"]`);
        if (!button) return;
        button.dataset.inlineValue = field === 'price' ? Number(value).toFixed(2) : String(value);
        const display = button.querySelector('[data-inline-display]');
        if (display) {
            display.textContent = format(field, value, card);
            if (field === 'price') display.dataset.moneyAmount = Number(value).toFixed(2);
        }
    };

    const open = (button) => {
        const card = button.closest('[data-catalog-card]');
        const slot = button.parentElement;
        if (!card || !card.dataset.inlineUrl || slot.querySelector('[data-inline-form]')) return;

        const field = button.dataset.inlineField;
        const original = button.dataset.inlineValue || '';
        const name = card.dataset.inlineName || '';

        const form = document.createElement('form');
        form.className = 'a1-cat-inline-form';
        form.setAttribute('data-inline-form', '');
        form.noValidate = true;

        const label = document.createElement('label');
        label.className = 'a1-sr';
        label.textContent = `${labels[field]} za ${name}`;
        const input = document.createElement('input');
        input.className = 'a1-input a1-cat-inline-input';
        input.type = 'text';
        input.inputMode = field === 'price' ? 'decimal' : 'numeric';
        input.autocomplete = 'off';
        input.value = original;
        input.id = `inline-${field}-${card.dataset.inlineUrl.split('/').slice(-2, -1)[0]}`;
        label.htmlFor = input.id;
        const error = document.createElement('span');
        error.className = 'a1-cat-inline-error';
        error.setAttribute('role', 'alert');
        error.hidden = true;

        form.append(label, input);
        if (field === 'price') {
            const currency = document.createElement('span');
            currency.className = 'a1-muted';
            currency.textContent = card.dataset.inlineCurrency || '';
            form.append(currency);
        }
        form.append(error);

        button.hidden = true;
        slot.append(form);
        input.focus();
        input.select();

        let state = 'editing'; // editing | saving | closed

        const close = () => {
            state = 'closed';
            form.remove();
            button.hidden = false;
            button.focus();
        };

        const fail = (message, refocus) => {
            state = 'editing';
            input.removeAttribute('aria-busy');
            input.readOnly = false;
            input.setAttribute('aria-invalid', 'true');
            error.textContent = message;
            error.hidden = false;
            if (refocus) input.focus(); // after a blur the user moved on on purpose: keep the message, do not steal focus
        };

        const save = async (refocus = true) => {
            if (state !== 'editing') return;
            const next = input.value.trim().replace(',', '.');
            if (next === original || (field === 'price' && Number(next) === Number(original) && next !== '')) { close(); return; }
            if (next === '') { fail('Unesi vrednost.', refocus); return; }

            state = 'saving';
            input.readOnly = true; // readOnly (not disabled) keeps focus
            input.setAttribute('aria-busy', 'true');
            input.removeAttribute('aria-invalid');
            error.hidden = true;

            const body = { version: Number(card.dataset.inlineVersion) };
            body[field === 'price' ? 'price_amount' : 'stock_quantity'] = next;

            try {
                const response = await window.fetch(card.dataset.inlineUrl, {
                    method: 'PATCH',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(body),
                });
                const payload = await response.json().catch(() => null);

                if (response.ok && payload && payload.version) {
                    card.dataset.inlineVersion = String(payload.version);
                    if (payload.price_currency) card.dataset.inlineCurrency = String(payload.price_currency).toUpperCase();
                    showValue(card, 'price', payload.price_amount);
                    showValue(card, 'stock', payload.stock_quantity);
                    close();
                    return;
                }
                fail(errorText(response.status, payload), refocus);
            } catch (e) {
                fail('Veza nije uspela. Pokušaj ponovo.', refocus);
            }
        };

        form.addEventListener('submit', (event) => { event.preventDefault(); save(); });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') { event.preventDefault(); if (state === 'editing') close(); }
        });
        input.addEventListener('blur', () => { if (state === 'editing') save(false); });
    };

    grid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-inline-field]');
        if (button && grid.contains(button)) open(button);
    });
})();
