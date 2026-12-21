/* Product type settings page: field search, filter, counters and form preview. @author Ald1n <https://ald1n.com> */
(() => {
    'use strict';

    const workspace = document.querySelector('[data-product-type-workspace]');
    const form = document.querySelector('[data-product-type-settings-form]');
    if (!workspace || !form) return;

    const search = workspace.querySelector('[data-product-type-field-search]');
    const filterButtons = Array.from(workspace.querySelectorAll('[data-product-type-field-filter]'));
    const enabledCount = workspace.querySelector('[data-product-type-enabled-count]');
    const visibleCount = workspace.querySelector('[data-product-type-visible-count]');
    const previewList = workspace.querySelector('[data-product-type-preview-list]');
    const previewCount = workspace.querySelector('[data-product-type-preview-count]');
    const previewEmpty = workspace.querySelector('[data-product-type-preview-empty]');
    const available = workspace.querySelector('[data-ts-available]');
    const availableCount = workspace.querySelector('[data-ts-available-count]');
    const sortable = form.querySelector('[data-template-field-table]');

    if (!sortable) return;

    let activeFilter = 'all';

    const rows = () => Array.from(form.querySelectorAll('[data-template-field-row]'));

    const namedInput = (row, suffix) =>
        Array.from(row.querySelectorAll('input,select,textarea'))
            .find((input) => (input.name || '').endsWith(`[${suffix}]`)) || null;

    const enabledInput = (row) => namedInput(row, 'enabled');

    const fieldName = (row) => row.querySelector('[data-field-name]')?.textContent?.trim() || 'Specifikaciono polje';

    const normalize = (value) => String(value || '')
        .toLocaleLowerCase('sr-Latn')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');

    // Text that is searched: the visible name line only, not the labels of hidden controls.
    const searchText = (row) => normalize(row.querySelector('.a1-ts-name')?.textContent || row.textContent);

    const applyFilter = () => {
        const query = normalize(search?.value?.trim() || '');
        let visible = 0;
        let enabled = 0;
        let availableVisible = 0;
        let availableOff = 0;

        rows().forEach((row) => {
            const isEnabled = Boolean(enabledInput(row)?.checked);
            if (isEnabled) enabled += 1;
            row.classList.toggle('is-disabled', !isEnabled);

            const inAvailable = Boolean(available && available.contains(row));
            if (inAvailable && !isEnabled) availableOff += 1;

            const statusMatch = activeFilter === 'all'
                || (activeFilter === 'enabled' && isEnabled)
                || (activeFilter === 'disabled' && !isEnabled);
            const show = statusMatch && (query === '' || searchText(row).includes(query));

            row.dataset.workspaceFiltered = show ? '0' : '1';
            if (show) {
                visible += 1;
                if (inAvailable) availableVisible += 1;
            }
        });

        // The collapsed group would hide matches, so open it when the user is looking for something there.
        if (available && availableVisible > 0 && (query !== '' || activeFilter === 'disabled')) available.open = true;

        if (availableCount) availableCount.textContent = String(availableOff);
        if (enabledCount) enabledCount.textContent = String(enabled);
        if (visibleCount) visibleCount.textContent = String(visible);
    };

    const renderPreview = () => {
        if (!previewList) return;

        const enabledRows = rows().filter((row) => enabledInput(row)?.checked);
        previewList.replaceChildren();

        enabledRows.forEach((row) => {
            const card = document.createElement('article');
            card.className = 'product-type-preview-field';

            const head = document.createElement('div');
            head.className = 'product-type-preview-field-head';

            const name = document.createElement('strong');
            name.textContent = fieldName(row);

            const tags = document.createElement('span');
            tags.className = 'product-type-preview-tags';
            [['is_required', 'Obavezno'], ['is_filterable', 'Filter']].forEach(([suffix, label]) => {
                if (!namedInput(row, suffix)?.checked) return;
                const tag = document.createElement('span');
                tag.textContent = label;
                tags.append(tag);
            });

            const control = document.createElement('div');
            control.className = 'product-type-preview-control';
            control.setAttribute('aria-hidden', 'true');

            head.append(name, tags);
            card.append(head, control);
            previewList.append(card);
        });

        if (previewCount) {
            previewCount.textContent = `${enabledRows.length} ${enabledRows.length === 1 ? 'polje' : 'polja'}`;
        }
        if (previewEmpty) previewEmpty.hidden = enabledRows.length !== 0;
    };

    const setFilter = (value) => {
        activeFilter = value;
        filterButtons.forEach((candidate) => {
            const active = (candidate.dataset.productTypeFieldFilter || 'all') === value;
            candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
            candidate.classList.toggle('is-active', active);
        });
    };

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setFilter(button.dataset.productTypeFieldFilter || 'all');
            applyFilter();
        });
    });

    search?.addEventListener('input', applyFilter);

    form.addEventListener('change', (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement || target instanceof HTMLSelectElement || target instanceof HTMLTextAreaElement)) return;
        if (!(target.name || '').startsWith('field_config[')) return;
        applyFilter();
        renderPreview();
    });

    // Reorder mode shows every field, so clear search and filter first.
    document.querySelectorAll('[data-sort-edit-start]').forEach((button) => {
        button.addEventListener('click', () => {
            if (search) search.value = '';
            setFilter('all');
            applyFilter();
        });
    });

    new MutationObserver(() => {
        applyFilter();
        renderPreview();
    }).observe(sortable, { childList: true });

    applyFilter();
    renderPreview();
})();
