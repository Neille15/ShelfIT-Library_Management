'use strict';

/* ==========================================================================
   Theme Switcher (Default Light Mode + localStorage Persistence)
   ========================================================================== */

const themeButtons = document.querySelectorAll('[data-theme-toggle]');
if (themeButtons.length > 0) {
    const syncThemeButtons = (theme) => {
        const isDark = theme === 'dark';
        for (const btn of themeButtons) {
            btn.setAttribute('aria-pressed', String(isDark));
            btn.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            const label = btn.querySelector('[data-theme-label]');
            if (label) label.textContent = isDark ? 'Light mode' : 'Dark mode';
        }
    };

    const currentTheme = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
    syncThemeButtons(currentTheme);

    for (const btn of themeButtons) {
        btn.addEventListener('click', () => {
            const active = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const nextTheme = active === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', nextTheme);
            try {
                localStorage.setItem('shelfit_theme', nextTheme);
            } catch (error) {
                // Ignore storage errors in restricted browsing modes.
            }
            syncThemeButtons(nextTheme);
        });
    }
}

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
    const searchInput = filters.querySelector('[data-spotlight-input]');
    const clearBtn = filters.querySelector('[data-spotlight-clear]');
    const shortcutBadge = filters.querySelector('.spotlight-kbd');
    const filtersToggle = filters.querySelector('[data-filters-toggle]');
    const filtersPanel = filters.querySelector('[data-filters-panel]');

    if (filtersToggle && filtersPanel) {
        filtersToggle.addEventListener('click', () => {
            const isOpen = filtersToggle.getAttribute('aria-expanded') === 'true';
            const nextOpen = !isOpen;
            filtersToggle.setAttribute('aria-expanded', String(nextOpen));
            filtersPanel.hidden = !nextOpen;
            if (nextOpen) {
                filtersPanel.querySelector('select')?.focus();
            }
        });
    }

    const syncSpotlightUi = () => {
        if (!searchInput) return;
        const hasQuery = searchInput.value.length > 0;
        if (clearBtn) clearBtn.hidden = !hasQuery;
        if (shortcutBadge) shortcutBadge.hidden = hasQuery;
    };

    if (searchInput) {
        syncSpotlightUi();
        searchInput.addEventListener('input', syncSpotlightUi);

        if (clearBtn) {
            clearBtn.addEventListener('click', () => {
                searchInput.value = '';
                syncSpotlightUi();
                const params = new URLSearchParams(window.location.search);
                if (params.get('q')) {
                    filters.requestSubmit();
                } else {
                    searchInput.focus();
                }
            });
        }

        document.addEventListener('keydown', (event) => {
            const isCmdK = (event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k';
            const isSlash = event.key === '/' && !event.metaKey && !event.ctrlKey && !event.altKey;
            if (!isCmdK && !isSlash) return;

            const active = document.activeElement;
            const inEditable = active && (
                active.matches('input, textarea, select') ||
                active.isContentEditable
            );
            if (isSlash && inEditable) return;

            event.preventDefault();
            searchInput.focus();
            searchInput.select();
        });
    }

    filters.addEventListener('change', (event) => {
        if (event.target.matches('select')) filters.requestSubmit();
    });

    for (const clearLink of document.querySelectorAll('[data-clear-search]')) {
        clearLink.addEventListener('click', (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            const hasFilters = [...new FormData(filters).values()].some((value) => value !== '');
            if (!hasFilters && !window.location.search) {
                event.preventDefault();
                filters.elements.q.focus();
            }
        });
    }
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

const locationForms = new Map();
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
    locationForms.set(form, { section, cabinet, shelf, chooseSection, chooseCabinet });
}

for (const form of document.querySelectorAll('[data-record-kind]')) {
    const studyFields = form.form.querySelector('[data-study-fields]');
    const bookFields = form.form.querySelector('[data-book-fields]');
    const updateRecordFields = () => {
        const isBook = form.value === 'book';
        studyFields.hidden = isBook;
        bookFields.hidden = !isBook;
        for (const field of studyFields.querySelectorAll('input, select, textarea')) field.disabled = isBook;
        for (const field of bookFields.querySelectorAll('input, select, textarea')) field.disabled = !isBook;
    };
    form.addEventListener('change', updateRecordFields);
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

/* ==========================================================================
   Finder-Style Location Browser
   ========================================================================== */

const finderBrowser = document.querySelector('[data-finder-browser]');
let activeFinderSection = '';
let activeFinderCabinet = '';

if (finderBrowser) {
    const sectionItems = finderBrowser.querySelectorAll('[data-finder-item="section"]');
    const cabinetItems = finderBrowser.querySelectorAll('[data-finder-item="cabinet"]');
    const shelfItems = finderBrowser.querySelectorAll('[data-finder-item="shelf"]');
    const sectionBtns = finderBrowser.querySelectorAll('[data-finder-section]');
    const cabinetBtns = finderBrowser.querySelectorAll('[data-finder-cabinet]');
    const cabinetCountEl = finderBrowser.querySelector('[data-finder-cabinet-count]');
    const shelfCountEl = finderBrowser.querySelector('[data-finder-shelf-count]');

    const applyFinderFilter = () => {
        for (const btn of sectionBtns) {
            const selected = btn.dataset.finderSection === activeFinderSection;
            btn.classList.toggle('is-selected', selected);
            btn.closest('.finder-item')?.classList.toggle('is-selected', selected && activeFinderSection !== '');
        }

        let visibleCabinets = 0;
        let activeCabinetStillVisible = activeFinderCabinet === '';
        for (const item of cabinetItems) {
            const matches = !activeFinderSection || item.dataset.sectionId === activeFinderSection;
            item.hidden = !matches;
            if (matches) {
                visibleCabinets++;
                if (item.dataset.id === activeFinderCabinet) activeCabinetStillVisible = true;
            }
        }
        if (!activeCabinetStillVisible) activeFinderCabinet = '';

        for (const btn of cabinetBtns) {
            const selected = btn.dataset.finderCabinet === activeFinderCabinet;
            btn.classList.toggle('is-selected', selected);
            btn.closest('.finder-item')?.classList.toggle('is-selected', selected && activeFinderCabinet !== '');
        }

        let visibleShelves = 0;
        for (const item of shelfItems) {
            const matchesSection = !activeFinderSection || item.dataset.sectionId === activeFinderSection;
            const matchesCabinet = !activeFinderCabinet || item.dataset.cabinetId === activeFinderCabinet;
            const visible = matchesSection && matchesCabinet;
            item.hidden = !visible;
            if (visible) visibleShelves++;
        }

        if (cabinetCountEl) cabinetCountEl.textContent = String(visibleCabinets);
        if (shelfCountEl) shelfCountEl.textContent = String(visibleShelves);
    };

    for (const btn of sectionBtns) {
        btn.addEventListener('click', () => {
            activeFinderSection = btn.dataset.finderSection || '';
            activeFinderCabinet = '';
            applyFinderFilter();
        });
    }

    for (const btn of cabinetBtns) {
        btn.addEventListener('click', () => {
            activeFinderCabinet = btn.dataset.finderCabinet || '';
            applyFinderFilter();
        });
    }
}

/* ==========================================================================
   Dismissible Banners & Collapsible Mobile Staff Menu
   ========================================================================== */

for (const dismissBtn of document.querySelectorAll('[data-banner-dismiss]')) {
    dismissBtn.addEventListener('click', () => {
        const banner = dismissBtn.closest('[data-banner]');
        if (banner) banner.remove();
        const main = document.getElementById('main');
        if (main) {
            if (!main.hasAttribute('tabindex')) main.setAttribute('tabindex', '-1');
            main.focus({ preventScroll: true });
        }
    });
}

const staffMenuToggle = document.querySelector('[data-staff-menu-toggle]');
const staffMenu = document.querySelector('[data-staff-menu]');
if (staffMenuToggle && staffMenu) {
    const setMenuOpen = (open) => {
        staffMenu.classList.toggle('is-open', open);
        staffMenuToggle.setAttribute('aria-expanded', String(open));
    };

    staffMenuToggle.addEventListener('click', () => {
        setMenuOpen(!staffMenu.classList.contains('is-open'));
    });

    staffMenu.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && staffMenu.classList.contains('is-open')) {
            setMenuOpen(false);
            staffMenuToggle.focus();
        }
    });
}

/* ==========================================================================
   WAI-ARIA Dialog Focus Trapping & Trigger Restoration
   ========================================================================== */

const dialogReturnFocus = new WeakMap();

function getFocusableElements(container) {
    const selector = [
        'a[href]',
        'button:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        'textarea:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(', ');
    return [...container.querySelectorAll(selector)].filter(
        (el) => !el.closest('[hidden]') && el.offsetParent !== null
    );
}

function setupDialogAccessibility(dialog) {
    if (!dialog || dialog.dataset.a11yWired === 'true') return;
    dialog.dataset.a11yWired = 'true';
    if (!dialog.hasAttribute('role')) dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');

    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab' || !dialog.open) return;
        const focusables = getFocusableElements(dialog);
        if (focusables.length === 0) {
            event.preventDefault();
            return;
        }
        const first = focusables[0];
        const last = focusables[focusables.length - 1];
        if (event.shiftKey) {
            if (document.activeElement === first || !dialog.contains(document.activeElement)) {
                event.preventDefault();
                last.focus();
            }
        } else if (document.activeElement === last || !dialog.contains(document.activeElement)) {
            event.preventDefault();
            first.focus();
        }
    });

    dialog.addEventListener('close', () => {
        dialog.classList.remove('is-open');
        const returnTo = dialogReturnFocus.get(dialog);
        dialogReturnFocus.delete(dialog);
        if (returnTo && returnTo.isConnected && typeof returnTo.focus === 'function') {
            returnTo.focus();
        }
    });
}

/* ==========================================================================
   Slide-Over Drawers (<dialog class="drawer">)
   ========================================================================== */

function openDrawer(drawer, trigger = null) {
    if (!drawer) return;
    setupDialogAccessibility(drawer);
    const returnTarget = trigger || (document.activeElement instanceof HTMLElement ? document.activeElement : null);
    if (returnTarget && !drawer.contains(returnTarget)) {
        dialogReturnFocus.set(drawer, returnTarget);
    }
    if (!drawer.open) drawer.showModal();
    requestAnimationFrame(() => drawer.classList.add('is-open'));
    const focusables = getFocusableElements(drawer);
    const firstInput = drawer.querySelector('input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled])');
    (firstInput || focusables[0])?.focus();
}

function closeDrawer(drawer) {
    if (!drawer || !drawer.open) return;
    drawer.classList.remove('is-open');
    drawer.close();
}

function configureLocationDrawer(drawer, trigger) {
    const form = drawer.querySelector('[data-location-drawer-form]');
    if (!form) return;
    const kind = trigger.dataset.kind || 'sections';
    const parentWrap = form.querySelector('[data-location-parent-wrap]');
    const parentLabel = form.querySelector('[data-location-parent-label]');
    const parentSelect = form.elements.parent_id;

    form.elements.kind.value = kind;
    form.elements.record_id.value = trigger.dataset.recordId || '';
    form.elements.label.value = trigger.dataset.label || '';
    form.elements.sort_order.value = trigger.dataset.sortOrder ?? '0';

    const hasParent = kind === 'cabinets' || kind === 'shelves';
    if (parentWrap) parentWrap.hidden = !hasParent;
    if (parentSelect) {
        parentSelect.disabled = !hasParent;
        parentSelect.required = hasParent;
        if (parentLabel) parentLabel.textContent = kind === 'shelves' ? 'Cabinet' : 'Section';
        for (const option of parentSelect.options) {
            const available = !option.value || option.dataset.parentKind === kind;
            option.hidden = !available;
            option.disabled = !available;
        }
        let targetParent = trigger.dataset.parentId || '';
        if (!targetParent && kind === 'cabinets' && activeFinderSection) targetParent = activeFinderSection;
        if (!targetParent && kind === 'shelves' && activeFinderCabinet) targetParent = activeFinderCabinet;
        parentSelect.value = targetParent;
    }
}

for (const trigger of document.querySelectorAll('[data-drawer-open]')) {
    trigger.addEventListener('click', () => {
        const drawer = document.getElementById(trigger.dataset.drawerOpen);
        if (!drawer) return;

        const heading = drawer.querySelector('.drawer-header h2');
        const submitBtn = drawer.querySelector('[data-drawer-submit-btn]');
        if (heading && trigger.dataset.drawerTitle) heading.textContent = trigger.dataset.drawerTitle;
        if (submitBtn && trigger.dataset.drawerSubmit) submitBtn.textContent = trigger.dataset.drawerSubmit;

        if (drawer.id === 'copyDrawer') {
            const form = drawer.querySelector('form');
            const controls = locationForms.get(form);
            if (form) {
                form.elements.copy_id.value = trigger.dataset.copyId || '';
                form.elements.copy_code.value = trigger.dataset.copyCode || '';
                if (controls) {
                    controls.section.value = trigger.dataset.sectionId || '';
                    controls.chooseSection();
                    controls.cabinet.value = trigger.dataset.cabinetId || '';
                    controls.chooseCabinet();
                    controls.shelf.value = trigger.dataset.shelfId || '';
                }
            }
        } else if (drawer.id === 'subjectDrawer') {
            const form = drawer.querySelector('form');
            if (form) {
                form.elements.record_id.value = trigger.dataset.recordId || '';
                form.elements.name.value = trigger.dataset.name || '';
            }
        } else if (drawer.id === 'locationDrawer') {
            configureLocationDrawer(drawer, trigger);
        }

        openDrawer(drawer, trigger);
    });
}

for (const drawer of document.querySelectorAll('dialog.drawer')) {
    setupDialogAccessibility(drawer);
    for (const closeBtn of drawer.querySelectorAll('[data-drawer-close]')) {
        closeBtn.addEventListener('click', () => closeDrawer(drawer));
    }
    drawer.addEventListener('click', (event) => {
        if (event.target === drawer) closeDrawer(drawer);
    });
    if (drawer.dataset.autoOpen === 'true') {
        openDrawer(drawer);
    }
}

/* ==========================================================================
   Accessible Confirmation Modal (<dialog id="confirmModal">)
   ========================================================================== */

const confirmForms = document.querySelectorAll('[data-confirm]');
if (confirmForms.length > 0) {
    let confirmModal = document.getElementById('confirmModal');
    if (!confirmModal) {
        confirmModal = document.createElement('dialog');
        confirmModal.id = 'confirmModal';
        confirmModal.className = 'modal-sheet';
        confirmModal.setAttribute('role', 'dialog');
        confirmModal.setAttribute('aria-modal', 'true');
        confirmModal.setAttribute('aria-labelledby', 'confirmModalTitle');
        confirmModal.setAttribute('aria-describedby', 'confirmModalMessage');
        confirmModal.innerHTML = `
            <div class="modal-sheet-header">
                <span class="modal-sheet-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 6a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd"/></svg>
                </span>
                <div>
                    <h2 id="confirmModalTitle">Confirm destructive action</h2>
                    <p id="confirmModalMessage" class="muted"></p>
                </div>
            </div>
            <div class="modal-sheet-footer">
                <button type="button" class="btn btn-subtle" data-confirm-cancel>Cancel</button>
                <button type="button" class="btn btn-danger" data-confirm-accept>Remove</button>
            </div>
        `;
        document.body.appendChild(confirmModal);
    }

    setupDialogAccessibility(confirmModal);
    const messageEl = confirmModal.querySelector('#confirmModalMessage');
    const cancelBtn = confirmModal.querySelector('[data-confirm-cancel]');
    const acceptBtn = confirmModal.querySelector('[data-confirm-accept]');
    const confirmedForms = new WeakSet();
    let pendingForm = null;

    cancelBtn.addEventListener('click', () => {
        pendingForm = null;
        confirmModal.close();
    });

    confirmModal.addEventListener('click', (event) => {
        if (event.target === confirmModal) {
            pendingForm = null;
            confirmModal.close();
        }
    });

    acceptBtn.addEventListener('click', () => {
        const form = pendingForm;
        pendingForm = null;
        dialogReturnFocus.delete(confirmModal);
        confirmModal.close();
        if (!form) return;
        confirmedForms.add(form);
        form.requestSubmit();
    });

    for (const form of confirmForms) {
        form.addEventListener('submit', (event) => {
            if (confirmedForms.has(form)) {
                confirmedForms.delete(form);
                return;
            }
            event.preventDefault();
            pendingForm = form;
            const triggerBtn = form.querySelector('button[type="submit"], button:not([type])');
            const returnTarget = (document.activeElement instanceof HTMLElement && form.contains(document.activeElement))
                ? document.activeElement
                : triggerBtn;
            if (returnTarget) dialogReturnFocus.set(confirmModal, returnTarget);

            messageEl.textContent = form.dataset.confirm || 'Are you sure you want to proceed?';
            const submitLabel = triggerBtn?.textContent?.trim();
            acceptBtn.textContent = submitLabel || 'Confirm';
            confirmModal.showModal();
            cancelBtn.focus();
        });
    }
}
