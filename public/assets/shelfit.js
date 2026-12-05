'use strict';

for (const dropdown of document.querySelectorAll('[data-account-dropdown]')) {
    document.addEventListener('click', (event) => {
        if (!dropdown.contains(event.target)) dropdown.open = false;
    });
    dropdown.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdown.open) {
            dropdown.open = false;
            dropdown.querySelector('summary').focus();
        }
    });
    dropdown.addEventListener('focusout', (event) => {
        if (!dropdown.contains(event.relatedTarget)) dropdown.open = false;
    });
}

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(button.dataset.passwordToggle);
    if (!field) continue;
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
    });
}

const filters = document.querySelector('[data-catalog-filters]');
if (filters) {
    const search = filters.elements.q;
    const results = document.querySelector('[data-catalog-results]');
    const searchStatus = document.querySelector('[data-catalog-status]');
    const searchError = document.querySelector('[data-catalog-error]');
    let searchTimer;
    let searchRequest;

    function cancelLiveSearch() {
        clearTimeout(searchTimer);
        searchRequest?.abort();
        searchRequest = null;
        results.removeAttribute('aria-busy');
        searchStatus.textContent = '';
    }

    async function loadCatalogResults() {
        const request = new AbortController();
        searchRequest = request;
        const nextUrl = new URL(filters.action);
        for (const [name, value] of new FormData(filters)) {
            if (value.trim() !== '') nextUrl.searchParams.set(name, value.trim());
        }
        const fragmentUrl = new URL(nextUrl);
        fragmentUrl.searchParams.set('fragment', 'results');
        results.setAttribute('aria-busy', 'true');
        searchStatus.textContent = 'Searching the catalog.';
        try {
            const response = await fetch(fragmentUrl, { signal: request.signal });
            if (!response.ok) throw new Error('Catalog request failed.');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fragment = doc.querySelector('[data-catalog-results]');
            const count = fragment?.querySelector('#result-count');
            if (!count) throw new Error('Catalog results are missing.');
            if (request.signal.aborted) return;

            history.replaceState(history.state, '', nextUrl);
            results.replaceChildren(...fragment.childNodes);
            searchStatus.textContent = count.textContent.trim();
        } catch {
            if (request.signal.aborted) return;
            searchStatus.textContent = '';
            searchError.hidden = false;
        } finally {
            if (!request.signal.aborted) {
                searchRequest = null;
                results.removeAttribute('aria-busy');
            }
        }
    }

    function scheduleLiveSearch() {
        cancelLiveSearch();
        searchError.hidden = true;
        searchTimer = setTimeout(loadCatalogResults, 300);
    }

    search.addEventListener('compositionstart', cancelLiveSearch);
    search.addEventListener('compositionend', scheduleLiveSearch);
    search.addEventListener('input', (event) => {
        if (!event.isComposing) scheduleLiveSearch();
    });
    filters.addEventListener('submit', cancelLiveSearch);

    filters.addEventListener('change', (event) => {
        if (event.target.matches('select')) filters.requestSubmit();
    });
    filters.querySelector('[data-clear-search]').addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const hasFilters = [...new FormData(filters).values()].some((value) => value !== '');
        if (!hasFilters && !window.location.search) {
            event.preventDefault();
            search.focus();
        }
    });
}

const copyPicker = document.querySelector('[data-copy-picker]');
if (copyPicker && copyPicker.elements.copy.options.length > 1) {
    const showCopy = () => {
        const copyId = copyPicker.elements.copy.value;
        const location = document.getElementById('copy-location');
        const template = document.getElementById('copy-location-' + copyId);
        location.replaceChildren(template.content.cloneNode(true));
        const url = new URL(window.location.href);
        url.searchParams.set('copy', copyId);
        window.history.replaceState(null, '', url);
    };
    copyPicker.elements.copy.addEventListener('change', showCopy);
    copyPicker.addEventListener('submit', (event) => {
        event.preventDefault();
        showCopy();
    });
}

function narrowOptions(select, parentId) {
    for (const option of select.options) {
        const available = !option.value || option.dataset.parent === parentId;
        option.hidden = !available;
        option.disabled = !available;
    }
    if (select.selectedOptions[0]?.disabled) select.value = '';
    select.disabled = !parentId;
}

for (const form of document.querySelectorAll('[data-location-form]')) {
    const { section_id: section, cabinet_id: cabinet, shelf_id: shelf } = form.elements;
    const chooseCabinet = () => narrowOptions(shelf, cabinet.value);
    const chooseSection = () => {
        narrowOptions(cabinet, section.value);
        chooseCabinet();
    };
    section.addEventListener('change', chooseSection);
    cabinet.addEventListener('change', chooseCabinet);
    chooseSection();
}

for (const fields of document.querySelectorAll('[data-author-fields]')) {
    const list = fields.querySelector('[data-additional-authors]');
    const add = fields.querySelector('[data-add-author]');
    const template = fields.querySelector('[data-author-template]');
    add.hidden = false;
    for (const button of list.querySelectorAll('[data-remove-author]')) button.hidden = false;
    add.addEventListener('click', () => {
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelector('[data-remove-author]').hidden = false;
        list.append(row);
        row.querySelector('input').focus();
    });
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-author]');
        if (!button) return;
        button.closest('[data-author-row]').remove();
        add.focus();
    });
}

for (const kind of document.querySelectorAll('[data-record-kind]')) {
    const form = kind.form;
    const studyFields = form.querySelector('[data-study-fields]');
    const bookFields = form.querySelector('[data-book-fields]');
    const year = form.elements.year;
    const yearLabel = form.querySelector('[data-record-year-label]');
    const fieldsRequiredOnKindChange = form.querySelectorAll('[data-required-on-kind-change]');
    const updateRecordFields = () => {
        const isBook = kind.value === 'book';
        studyFields.hidden = isBook;
        bookFields.hidden = !isBook;
        form.elements.study_type.required = !isBook;
        year.min = isBook ? '1' : '1900';
        yearLabel.textContent = isBook ? 'Publication year' : 'Academic year starts in';
        for (const field of fieldsRequiredOnKindChange) field.required = kind.value !== kind.dataset.originalKind;
        for (const field of studyFields.querySelectorAll('input, select, textarea')) field.disabled = isBook;
        for (const field of bookFields.querySelectorAll('input, select, textarea')) field.disabled = !isBook;
    };
    kind.addEventListener('change', updateRecordFields);
    updateRecordFields();
}

let errorId = 0;
for (const form of document.querySelectorAll('[data-validate]')) {
    function clearError(field) {
        const error = document.getElementById(field.dataset.errorId);
        if (!error) return;
        error.remove();
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
        delete field.dataset.errorId;
    }

    form.addEventListener('invalid', (event) => {
        const field = event.target;
        if (field.dataset.errorId) return;
        const error = document.createElement('span');
        error.className = 'field-error';
        error.id = 'field-error-' + (++errorId);
        error.textContent = field.validationMessage;
        (field.closest('label') || field).insertAdjacentElement('afterend', error);
        field.dataset.errorId = error.id;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', error.id);
    }, true);
    form.addEventListener('input', (event) => clearError(event.target));
    form.addEventListener('change', (event) => clearError(event.target));
}

for (const form of document.querySelectorAll('[data-confirm]')) {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
}
