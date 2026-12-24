(() => {
    'use strict';

    const ready = (callback) => {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback, { once: true });
        } else {
            callback();
        }
    };

    const textOf = (element) => (element?.textContent || '').replace(/\s+/g, ' ').trim();
    const isVisible = (element) => Boolean(element && element.getClientRects().length && getComputedStyle(element).visibility !== 'hidden');

    const improveAlerts = () => {
        const errorAlert = document.querySelector('[data-a1-flash-error]');
        if (errorAlert) {
            window.requestAnimationFrame(() => {
                errorAlert.focus({ preventScroll: true });
                errorAlert.scrollIntoView({ block: 'start', behavior: 'smooth' });
            });
        }
    };

    const improveFields = () => {
        let invalidHandled = false;

        document.querySelectorAll('input, select, textarea').forEach((field, index) => {
            if (field.type === 'hidden') return;
            if (!field.id) field.id = `ux-field-${index + 1}`;

            if (field.type === 'number' && !field.inputMode) {
                field.inputMode = field.step === '1' || field.step === '' ? 'numeric' : 'decimal';
            }
            if (field.hasAttribute('required')) field.setAttribute('aria-required', 'true');

            const label = field.closest('label');
            const fieldError = label?.parentElement?.querySelector(':scope > .a1-error') || label?.querySelector('.a1-error');
            if (fieldError) {
                if (!fieldError.id) fieldError.id = `${field.id}-error`;
                const describedBy = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
                describedBy.add(fieldError.id);
                field.setAttribute('aria-describedby', Array.from(describedBy).join(' '));
                field.setAttribute('aria-invalid', 'true');
            }

            field.addEventListener('input', () => {
                if (field.getAttribute('aria-invalid') === 'true' && field.checkValidity()) {
                    field.removeAttribute('aria-invalid');
                }
            });
        });

        document.addEventListener('invalid', (event) => {
            const field = event.target;
            if (!(field instanceof HTMLElement)) return;
            field.setAttribute('aria-invalid', 'true');
            if (invalidHandled) return;
            invalidHandled = true;
            window.requestAnimationFrame(() => {
                field.scrollIntoView({ block: 'center', behavior: 'smooth' });
                field.focus({ preventScroll: true });
                window.setTimeout(() => { invalidHandled = false; }, 500);
            });
        }, true);
    };

    const protectForms = () => {
        document.querySelectorAll('form').forEach((form) => {
            if (form.dataset.uxSubmitReady === '1') return;
            form.dataset.uxSubmitReady = '1';
            const allowMultipleSubmit = form.hasAttribute('data-ux-allow-multiple-submit');
            let submitting = false;

            form.addEventListener('submit', (event) => {
                if (event.defaultPrevented || allowMultipleSubmit) return;
                if (submitting) {
                    event.preventDefault();
                    return;
                }
                if (!form.checkValidity()) return;

                submitting = true;
                form.setAttribute('aria-busy', 'true');
                form.dataset.uxSubmitted = '1';
                const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
                form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((button) => {
                    if (button !== submitter) button.disabled = true;
                });
                if (submitter) {
                    submitter.dataset.uxOriginalLabel = textOf(submitter);
                    submitter.classList.add('is-loading');
                    submitter.setAttribute('aria-disabled', 'true');
                }
            });
        });
    };

    const protectUnsavedChanges = () => {
        const guardedForms = Array.from(document.querySelectorAll('form[data-ux-sticky-actions], form[data-ux-dirty-guard]'))
            .filter((form) => !form.hasAttribute('data-ux-no-dirty-guard'));
        if (guardedForms.length === 0) return;

        guardedForms.forEach((form) => {
            form.dataset.uxDirty = '0';
            const markDirty = (event) => {
                const field = event.target;
                if (field instanceof HTMLInputElement && field.type === 'hidden') return;
                if (form.dataset.uxSubmitted === '1') return;
                form.dataset.uxDirty = '1';
            };
            form.addEventListener('input', markDirty);
            form.addEventListener('change', markDirty);
            form.addEventListener('submit', () => { form.dataset.uxDirty = '0'; });
        });

        window.addEventListener('beforeunload', (event) => {
            const hasUnsavedChanges = guardedForms.some((form) => form.dataset.uxDirty === '1' && form.dataset.uxSubmitted !== '1');
            if (!hasUnsavedChanges) return;
            event.preventDefault();
            event.returnValue = '';
        });
    };

    const findPrimarySubmit = (form) => {
        const candidates = Array.from(form.querySelectorAll('button[type="submit"], input[type="submit"]'));
        return candidates.find((button) => isVisible(button) && !button.disabled && button.classList.contains('a1-btn--primary'))
            || candidates.find((button) => isVisible(button) && !button.disabled && !button.classList.contains('a1-btn--danger'))
            || null;
    };

    // The first breadcrumb link ("Nazad na ...") is the back target on every Kobalt page.
    const findBackAction = () => {
        const candidates = Array.from(document.querySelectorAll('.a1-crumbs a'));
        return candidates.find(isVisible) || null;
    };

    const createMobileActionDock = () => {
        if (document.querySelector('[data-ux-action-dock]')) return;

        const forms = Array.from(document.querySelectorAll('form')).filter((candidate) => candidate.matches('[data-ux-sticky-actions]'));
        const form = forms.find((candidate) => !candidate.querySelector('[data-product-editor-action-bar]') && candidate.scrollHeight > window.innerHeight * 1.15 && findPrimarySubmit(candidate));
        if (!form) return;

        const submit = findPrimarySubmit(form);
        if (!submit) return;

        const dock = document.createElement('div');
        dock.className = 'a1-dock';
        dock.dataset.uxActionDock = '1';
        dock.setAttribute('role', 'region');
        dock.setAttribute('aria-label', 'Brze akcije formulara');

        const back = findBackAction();
        if (back) {
            const backButton = document.createElement('a');
            backButton.href = back.href;
            backButton.className = 'a1-btn a1-dock__back';
            backButton.textContent = textOf(back) || 'Nazad';
            dock.appendChild(backButton);
        }

        const saveButton = document.createElement('button');
        saveButton.type = 'button';
        saveButton.className = 'a1-btn a1-btn--primary a1-dock__submit';
        saveButton.textContent = textOf(submit) || 'Sačuvaj';
        saveButton.addEventListener('click', () => {
            submit.scrollIntoView({ block: 'center', behavior: 'smooth' });
            window.setTimeout(() => submit.click(), 180);
        });
        dock.appendChild(saveButton);

        document.body.appendChild(dock);
        document.body.classList.add('has-ux-action-dock');

        const sync = () => {
            const disabled = submit.disabled || form.getAttribute('aria-busy') === 'true';
            saveButton.disabled = disabled;
            saveButton.textContent = disabled ? 'Čuvanje…' : (textOf(submit) || 'Sačuvaj');
        };
        new MutationObserver(sync).observe(form, { attributes: true, subtree: true, attributeFilter: ['disabled', 'aria-busy'] });
        sync();
    };

    const addKeyboardSave = () => {
        document.addEventListener('keydown', (event) => {
            if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's') return;
            const target = event.target;
            if (target instanceof HTMLElement && target.closest('[contenteditable="true"]')) return;

            const form = target instanceof HTMLElement ? target.closest('form') : null;
            const candidate = form || Array.from(document.querySelectorAll('form')).find((item) => isVisible(item) && findPrimarySubmit(item));
            const submit = candidate ? findPrimarySubmit(candidate) : null;
            if (!submit) return;

            event.preventDefault();
            submit.click();
        });
    };

    const improveTables = () => {
        document.querySelectorAll('.a1-tablewrap:not([tabindex])').forEach((wrapper) => {
            wrapper.setAttribute('tabindex', '0');
            wrapper.setAttribute('role', 'region');
            wrapper.setAttribute('aria-label', wrapper.getAttribute('aria-label') || 'Tabela sa horizontalnim pomeranjem');
        });
    };

    const improveDetails = () => {
        document.querySelectorAll('details > summary').forEach((summary) => {
            summary.setAttribute('role', 'button');
            summary.setAttribute('aria-expanded', summary.parentElement?.open ? 'true' : 'false');
            summary.parentElement?.addEventListener('toggle', () => {
                summary.setAttribute('aria-expanded', summary.parentElement.open ? 'true' : 'false');
            });
        });
    };

    // DES-17: data-confirm-message (on a submit button, which wins, or on the form) opens the shared dialog
    // layouts/partials/confirm-dialog. data-confirm-tone="danger" or an a1-btn--danger button gives the danger variant,
    // data-confirm-title is optional. Without <dialog> support or the partial, native confirm() is the fallback.
    const askConfirm = (dialog, text, title, danger, opener) => new Promise((resolve) => {
        const ok = dialog.querySelector('[data-a1-confirm-ok]');
        const cancel = dialog.querySelector('[data-a1-confirm-cancel]');
        dialog.querySelector('[data-a1-confirm-title]').textContent = title || (danger ? dialog.dataset.titleDanger : dialog.dataset.titleDefault);
        dialog.querySelector('[data-a1-confirm-message]').textContent = text;
        dialog.dataset.tone = danger ? 'danger' : 'default';
        ok.classList.toggle('a1-btn--danger', danger);
        ok.classList.toggle('a1-btn--primary', !danger);

        const abort = new AbortController();
        const { signal } = abort;
        // The answer is settled synchronously in finish(); the async close event never carries it, so a late close
        // from this session cannot leak into the next one.
        const finish = (accepted) => {
            if (signal.aborted) return;
            abort.abort();
            if (dialog.open) dialog.close();
            if (opener?.isConnected) opener.focus({ preventScroll: true });
            resolve(accepted);
        };
        ok.addEventListener('click', () => finish(true), { signal });
        cancel.addEventListener('click', () => finish(false), { signal });
        // Backdrop click: the dialog box has no padding, so a click whose target is the dialog itself hit the backdrop.
        dialog.addEventListener('click', (event) => { if (event.target === dialog) finish(false); }, { signal });
        // Esc.
        dialog.addEventListener('cancel', (event) => { event.preventDefault(); finish(false); }, { signal });

        dialog.showModal();
        (danger ? cancel : ok).focus();
    });

    // Public helper for confirmations that are not a plain form submit (dynamic message, dialog backdrop, JS-built form):
    // window.a1Confirm(text, { title, danger, opener }) resolves true on confirm, false on cancel, Esc or backdrop.
    window.a1Confirm = (text, options = {}) => {
        const dialog = document.getElementById('a1-confirm');
        if (!dialog || typeof dialog.showModal !== 'function') return Promise.resolve(window.confirm(text));
        if (dialog.open) return Promise.resolve(false);
        return askConfirm(dialog, text, options.title || null, Boolean(options.danger), options.opener || document.activeElement);
    };

    const confirmedForms = new WeakSet();
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !(form instanceof HTMLFormElement) || confirmedForms.has(form)) return;
        const holder = event.submitter?.hasAttribute('data-confirm-message') ? event.submitter : form;
        const message = holder.getAttribute('data-confirm-message');
        if (message === null) return;
        const text = message || 'Potvrdi akciju?';
        const dialog = document.getElementById('a1-confirm');
        if (!dialog || typeof dialog.showModal !== 'function') {
            if (!window.confirm(text)) event.preventDefault();
            return;
        }
        // The question event must not reach other submit listeners (they act on the confirmed re-submit only).
        event.preventDefault();
        event.stopImmediatePropagation();
        if (dialog.open) return;
        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const danger = holder.getAttribute('data-confirm-tone') === 'danger'
            || (!holder.hasAttribute('data-confirm-tone') && holder.classList.contains('a1-btn--danger'));
        askConfirm(dialog, text, holder.getAttribute('data-confirm-title'), danger, submitter || document.activeElement).then((accepted) => {
            if (!accepted) return;
            // requestSubmit keeps the clicked button's name/value; the flag lets this one pass through the handler above.
            confirmedForms.add(form);
            try {
                if (submitter) form.requestSubmit(submitter);
                else form.requestSubmit();
            } finally {
                confirmedForms.delete(form);
            }
        });
    }, true);

    // Switches marked data-autosave save through the form's own route. Every other control is sent with the value the
    // server rendered, so half-typed input is never saved. Without JS the Save button does it all.
    // shortcut: no <select> in such forms yet; handle its defaultSelected option before adding one.
    const savedPayload = (form) => {
        const data = new FormData();
        Array.from(form.elements).forEach((field) => {
            if (!field.name || field.disabled || ['button', 'submit', 'reset', 'file'].includes(field.type)) return;
            if (field.type === 'checkbox' || field.type === 'radio') {
                if (field.hasAttribute('data-autosave') ? field.checked : field.defaultChecked) data.append(field.name, field.value);
            } else {
                data.append(field.name, field.defaultValue);
            }
        });
        return data;
    };

    const saveProblem = (status, body) => {
        if (status === 401 || status === 419) return 'Sesija je istekla. Osveži stranicu.';
        if (status === 429) return 'Previše izmena zaredom. Sačekaj minut.';
        const first = status === 422 ? Object.values(body?.errors || {})[0]?.[0] : null;
        return first || 'Izmena nije sačuvana.';
    };

    const autosaveSwitches = () => {
        // A page re-rendered with validation errors shows unsaved old input: leave it to the Save button.
        if (document.querySelector('[data-a1-flash-error]')) return;
        const forms = Array.from(document.querySelectorAll('form')).filter((form) => form.querySelector('input[data-autosave]'));
        if (forms.length === 0) return;

        const toasts = document.createElement('div');
        toasts.className = 'a1-toasts';
        const toast = document.createElement('div');
        toast.setAttribute('role', 'status');
        toast.dataset.a1Autosave = '';
        toasts.appendChild(toast);
        document.body.appendChild(toasts);
        let timer = 0;
        const say = (text, tone) => {
            window.clearTimeout(timer);
            toast.className = `a1-alert a1-alert--${tone}`;
            toast.textContent = text;
            // The live region stays in the page; only its look goes away.
            if (tone === 'ok') timer = window.setTimeout(() => { toast.className = 'a1-sr'; }, 3000);
        };
        toast.className = 'a1-sr';

        forms.forEach((form) => {
            const action = form.getAttribute('action');
            const switches = Array.from(form.querySelectorAll('input[data-autosave]'));
            let busy = false;
            let again = false;

            // One request at a time per form; clicks made meanwhile go out together in the next one.
            const save = async () => {
                if (busy) { again = true; return; }
                busy = true;
                do {
                    again = false;
                    const sent = switches.map((input) => input.checked);
                    let problem = 'Nema veze sa serverom. Izmena nije potvrđena.';
                    say('Čuvanje…', 'info');
                    try {
                        const response = await fetch(action, { method: 'POST', body: savedPayload(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                        if (!response.ok) {
                            problem = saveProblem(response.status, await response.json().catch(() => null));
                            throw new Error(problem);
                        }
                        // The redirect target shows what is stored now; anything else (login page, rejection) is a failure.
                        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                        const stored = Array.from(page.querySelectorAll('form')).find((item) => item.getAttribute('action') === action && item.querySelector('input[data-autosave]'));
                        const states = stored ? Array.from(stored.querySelectorAll('input[data-autosave]'), (input) => input.defaultChecked) : [];
                        if (states.length !== sent.length || states.some((state, i) => state !== sent[i])) {
                            problem = 'Izmena nije potvrđena. Osveži stranicu.';
                            throw new Error(problem);
                        }
                        switches.forEach((input, i) => { input.defaultChecked = sent[i]; });
                        say('Sačuvano', 'ok');
                    } catch {
                        again = false;
                        switches.forEach((input) => { input.checked = input.defaultChecked; });
                        say(problem, 'danger');
                    }
                } while (again);
                busy = false;
            };

            switches.forEach((input) => input.addEventListener('change', save));
        });
    };

    ready(() => {
        document.documentElement.classList.add('ux-runtime-ready');
        autosaveSwitches();
        improveAlerts();
        improveFields();
        protectForms();
        protectUnsavedChanges();
        improveTables();
        improveDetails();
        addKeyboardSave();
        createMobileActionDock();
    });
})();
