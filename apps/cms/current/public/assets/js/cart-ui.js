(() => {
    const clampQuantity = (input, nextValue) => {
        if (!(input instanceof HTMLInputElement)) return;
        const minimum = Math.max(1, Number(input.min || 1));
        const maximum = Math.max(minimum, Number(input.max || 1000));
        const normalized = Math.min(maximum, Math.max(minimum, Number(nextValue) || minimum));
        input.value = String(Math.trunc(normalized));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    };

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) return;

        const toggle = target.closest('[data-cart-quantity-toggle]');
        if (toggle) {
            const root = toggle.closest('[data-cart-add-control]');
            const form = root?.querySelector('[data-cart-quantity-form]');
            if (form instanceof HTMLFormElement) {
                const open = form.hidden;
                form.hidden = !open;
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                if (open) {
                    window.requestAnimationFrame(() => form.querySelector('[data-cart-quantity-input]')?.focus());
                }
            }
            return;
        }

        const minus = target.closest('[data-cart-quantity-minus]');
        const plus = target.closest('[data-cart-quantity-plus]');
        if (!minus && !plus) return;

        const form = target.closest('form');
        const input = form?.querySelector('[data-cart-quantity-input]');
        if (!(input instanceof HTMLInputElement)) return;

        event.preventDefault();
        const current = Number(input.value || 1);
        clampQuantity(input, current + (plus ? 1 : -1));
    });

    document.addEventListener('change', (event) => {
        const input = event.target instanceof HTMLInputElement
            ? event.target.closest('[data-cart-quantity-input]')
            : null;
        if (input instanceof HTMLInputElement) {
            clampQuantity(input, input.value);
        }
    });

    // Restarts a one-shot CSS animation; the CSS decides about reduced motion.
    const replay = (node, className) => {
        node.classList.remove(className);
        void node.offsetWidth;
        node.classList.add(className);
    };
    // Real label and restore timer per button, so a second add never saves "Dodato" as the label.
    const addedButtons = new WeakMap();

    // Progressive enhancement: without JS the form is a plain POST with a redirect.
    const showFeedback = (form, text, isError) => {
        const node = form.closest('[data-cart-add-control]')?.querySelector('[data-cart-feedback]');
        if (!node) return;
        window.clearTimeout(Number(node.dataset.timer || 0));
        node.textContent = text;
        node.classList.toggle('is-error', isError);
        node.classList.remove('is-leaving');
        node.hidden = false;
        if (!isError) {
            node.dataset.timer = String(window.setTimeout(() => {
                node.classList.add('is-leaving');
                // Matches --a1-motion-duration-fast; a timer also works when motion is off.
                node.dataset.timer = String(window.setTimeout(() => { node.hidden = true; }, 180));
            }, 4000));
        }
    };

    const updateHeaderCount = (count) => {
        const link = document.querySelector('[data-cart-header-link]');
        if (!link) return;
        link.setAttribute('aria-label', 'Korpa · ' + count + ' komada');
        let badge = link.querySelector('.a1-count');
        if (count <= 0) {
            badge?.remove();
            return;
        }
        if (!badge) {
            badge = document.createElement('span');
            badge.className = 'a1-count a1-count--float';
            badge.setAttribute('aria-hidden', 'true');
            link.appendChild(badge);
        }
        const next = String(Math.min(99, count));
        if (badge.textContent !== next) {
            badge.textContent = next;
            replay(badge, 'is-bump');
        }
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-cart-add-form')) return;
        if (event.defaultPrevented || typeof window.fetch !== 'function') return;
        event.preventDefault();

        const button = event.submitter instanceof HTMLButtonElement
            ? event.submitter
            : form.querySelector('button[type="submit"]');
        // Only this button is busy; aria-busy keeps focus (a disabled button would drop it).
        if (!button || button.getAttribute('aria-busy') === 'true') return;
        const added = addedButtons.get(button);
        const original = added ? added.label : button.innerHTML;
        button.setAttribute('aria-busy', 'true');

        try {
            const response = await window.fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            const payload = await response.json().catch(() => null);

            if (response.ok && payload && payload.ok === true) {
                updateHeaderCount(Number(payload.cart_count) || 0);
                showFeedback(form, payload.message || 'Dodato u korpu.', false);
                button.removeAttribute('aria-busy');
                button.textContent = 'Dodato';
                replay(button, 'is-swapped');
                window.clearTimeout(added?.timer);
                addedButtons.set(button, {
                    label: original,
                    timer: window.setTimeout(() => {
                        button.innerHTML = original;
                        addedButtons.delete(button);
                        replay(button, 'is-swapped');
                    }, 2000),
                });
                return;
            }

            const message = payload?.errors?.quantity?.[0] || payload?.message;
            if (message && [403, 404, 422, 429].includes(response.status)) {
                showFeedback(form, message, true);
                button.removeAttribute('aria-busy');
                return;
            }
        } catch (error) {
            // Network failure: fall through to the regular POST.
        }

        button.removeAttribute('aria-busy');
        form.submit();
    });
})();