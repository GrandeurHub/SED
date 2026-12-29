/* SED Management System — sidebar, theme, modals, file preview */
(function () {
    'use strict';

    const root = document.documentElement;
    const isDesktop = () => window.matchMedia('(min-width: 901px)').matches;
    const remember = (key, value) => { try { localStorage.setItem(key, value); } catch (error) { /* storage unavailable */ } };

    /* ---------- Theme ---------- */
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
            root.dataset.theme = theme;
            remember('sed-theme', theme);
        });
    });

    /* ---------- Sidebar (hide / unhide) ---------- */
    const saveSidebarState = () => remember('sed-sidebar', root.classList.contains('sidebar-collapsed') ? 'collapsed' : 'expanded');

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            if (isDesktop()) {
                root.classList.toggle('sidebar-collapsed');
                saveSidebarState();
            } else {
                root.classList.toggle('sidebar-open');
            }
        });
    });

    // ChatGPT-style: in the collapsed rail the brand mark becomes the "Open navigation" button.
    const brand = document.querySelector('[data-brand]');
    const syncBrand = () => {
        if (!brand) { return; }
        const collapsed = isDesktop() && root.classList.contains('sidebar-collapsed');
        brand.setAttribute('aria-label', collapsed ? 'Open navigation' : 'SED Home');
    };
    if (brand) {
        brand.addEventListener('click', (event) => {
            if (isDesktop() && root.classList.contains('sidebar-collapsed')) {
                event.preventDefault();
                root.classList.remove('sidebar-collapsed');
                saveSidebarState();
                syncBrand();
            }
        });
        document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => button.addEventListener('click', syncBrand));
        window.addEventListener('resize', syncBrand);
        syncBrand();
    }

    document.querySelectorAll('[data-sidebar-backdrop]').forEach((backdrop) => {
        backdrop.addEventListener('click', () => root.classList.remove('sidebar-open'));
    });

    document.querySelectorAll('[data-group-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            // Clicking an icon in the collapsed rail expands the sidebar first.
            if (isDesktop() && root.classList.contains('sidebar-collapsed')) {
                root.classList.remove('sidebar-collapsed');
                saveSidebarState();
                button.closest('.nav__group').classList.add('is-open');
                return;
            }
            button.closest('.nav__group').classList.toggle('is-open');
        });
    });

    /* ---------- Password peek: hold to show, release to hide ---------- */
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = button.closest('.password-field').querySelector('[data-password-input]');

        const reveal = (show) => {
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-showing', show);
            button.setAttribute('aria-pressed', String(show));
        };
        const hold = (event) => { event.preventDefault(); reveal(true); };
        const release = () => reveal(false);

        button.title = 'Hold to show password';
        button.setAttribute('aria-label', 'Hold to show password');

        button.addEventListener('pointerdown', hold);
        ['pointerup', 'pointerleave', 'pointercancel', 'blur'].forEach((name) => button.addEventListener(name, release));
        button.addEventListener('keydown', (event) => {
            if (event.key === ' ' || event.key === 'Enter') { event.preventDefault(); reveal(true); }
        });
        button.addEventListener('keyup', release);
        button.addEventListener('contextmenu', (event) => event.preventDefault());
        window.addEventListener('blur', release);
    });

    /* ---------- Dropdown that navigates (project picker) ---------- */
    document.querySelectorAll('select[data-nav-select]').forEach((select) => {
        select.addEventListener('change', () => { window.location.href = select.value; });
    });

    /* ---------- Contract period: calendar limited to the entered year ---------- */
    document.querySelectorAll('[data-period-year]').forEach((yearInput) => {
        const form = yearInput.closest('form');
        const fromInput = form.querySelector('[data-period-from]');
        const toInput = form.querySelector('[data-period-to]');

        const applyYear = () => {
            const year = parseInt(yearInput.value, 10);
            if (!year || year < 1990 || year > 2100) { return; }
            const first = year + '-01-01';
            const last = year + '-12-31';

            [fromInput, toInput].forEach((input) => {
                input.min = first;
                input.max = last;
                if (input.value && (input.value < first || input.value > last)) { input.value = ''; }
            });
            if (fromInput.value) { toInput.min = fromInput.value; }
        };

        yearInput.addEventListener('input', applyYear);
        fromInput.addEventListener('change', () => {
            if (fromInput.value) {
                toInput.min = fromInput.value;
                if (toInput.value && toInput.value < fromInput.value) { toInput.value = ''; }
            }
        });
        applyYear();
    });

    /* ---------- RFP type: the service contractor is only for a Renewal or a Replacement ---------- */
    document.querySelectorAll('[data-request-type]').forEach((typeSelect) => {
        const form = typeSelect.closest('form');
        const contractor = form.querySelector('[data-contractor-select]');
        const needs = (typeSelect.dataset.needsContractor || '').split(',');
        if (!contractor) { return; }

        const sync = () => {
            const on = needs.includes(typeSelect.value);
            contractor.disabled = !on;
            contractor.required = on;
            if (!on) { contractor.value = ''; }
        };

        typeSelect.addEventListener('change', sync);
        form.addEventListener('reset', () => setTimeout(sync, 0));
        sync();
    });

    /* ---------- Profile photo: crop it first, then save ---------- */
    // A small cropper with no library: drag to move, slider (or mouse wheel) to zoom. The cropped square is drawn on a
    // canvas and put in the file box in place of the original picture.
    const cropper = (() => {
        const modal = document.getElementById('crop-modal');
        if (!modal || typeof DataTransfer === 'undefined' || !document.createElement('canvas').getContext) { return null; }

        const viewport = modal.querySelector('[data-crop-viewport]');
        const image = modal.querySelector('[data-crop-image]');
        const zoomInput = modal.querySelector('[data-crop-zoom]');
        const confirmButton = modal.querySelector('[data-crop-confirm]');
        let state = null;

        const clamp = () => {
            const scale = state.base * state.zoom;
            state.x = Math.min(0, Math.max(state.size - state.width * scale, state.x));
            state.y = Math.min(0, Math.max(state.size - state.height * scale, state.y));
        };

        const render = () => {
            clamp();
            const scale = state.base * state.zoom;
            image.style.width = state.width + 'px';
            image.style.height = state.height + 'px';
            image.style.transform = 'translate(' + state.x + 'px,' + state.y + 'px) scale(' + scale + ')';
        };

        const setZoom = (value) => {
            const scale = state.base * state.zoom;
            // Zoom around the middle of the circle.
            const centerX = (state.size / 2 - state.x) / scale;
            const centerY = (state.size / 2 - state.y) / scale;
            state.zoom = Math.min(4, Math.max(1, value));
            zoomInput.value = String(state.zoom);
            const next = state.base * state.zoom;
            state.x = state.size / 2 - centerX * next;
            state.y = state.size / 2 - centerY * next;
            render();
        };

        const close = () => {
            modal.hidden = true;
            if (!document.querySelector('.modal:not([hidden])')) { document.body.classList.remove('modal-open'); }
            if (state) { URL.revokeObjectURL(state.url); state = null; }
            image.removeAttribute('src');
        };

        let drag = null;
        viewport.addEventListener('pointerdown', (event) => {
            if (!state) { return; }
            drag = { x: event.clientX, y: event.clientY, startX: state.x, startY: state.y };
            viewport.setPointerCapture(event.pointerId);
            viewport.classList.add('is-dragging');
        });
        viewport.addEventListener('pointermove', (event) => {
            if (!drag || !state) { return; }
            state.x = drag.startX + (event.clientX - drag.x);
            state.y = drag.startY + (event.clientY - drag.y);
            render();
        });
        ['pointerup', 'pointercancel'].forEach((name) => viewport.addEventListener(name, () => {
            drag = null;
            viewport.classList.remove('is-dragging');
        }));
        viewport.addEventListener('wheel', (event) => {
            if (!state) { return; }
            event.preventDefault();
            setZoom(state.zoom + (event.deltaY < 0 ? 0.1 : -0.1));
        }, { passive: false });
        zoomInput.addEventListener('input', () => { if (state) { setZoom(parseFloat(zoomInput.value)); } });
        modal.querySelectorAll('[data-crop-cancel]').forEach((button) => button.addEventListener('click', close));

        confirmButton.addEventListener('click', () => {
            if (!state) { return; }
            const { file, callback } = state;
            const scale = state.base * state.zoom;
            const side = state.size / scale;                       // size of the chosen square in the picture's own pixels
            const output = Math.max(64, Math.min(512, Math.round(side)));
            const canvas = document.createElement('canvas');
            canvas.width = output;
            canvas.height = output;
            const context = canvas.getContext('2d');
            const keepsAlpha = /^image\/(png|gif|webp)$/.test(file.type);
            if (!keepsAlpha) { context.fillStyle = '#ffffff'; context.fillRect(0, 0, output, output); }
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
            context.drawImage(image, -state.x / scale, -state.y / scale, side, side, 0, 0, output, output);

            const type = keepsAlpha ? 'image/png' : 'image/jpeg';
            canvas.toBlob((blob) => {
                if (!blob) { alert('The photo could not be cropped. Please try another picture.'); return; }
                const cropped = new File([blob], keepsAlpha ? 'avatar.png' : 'avatar.jpg', { type });
                close();
                callback(cropped);
            }, type, 0.92);
        });

        return {
            open(file, label, callback) {
                const url = URL.createObjectURL(file);
                image.onload = () => {
                    modal.hidden = false;
                    document.body.classList.add('modal-open');
                    const size = viewport.clientWidth;
                    const base = size / Math.min(image.naturalWidth, image.naturalHeight);
                    state = { file, url, callback, size, base, zoom: 1, width: image.naturalWidth, height: image.naturalHeight, x: 0, y: 0 };
                    state.x = (size - state.width * base) / 2;
                    state.y = (size - state.height * base) / 2;
                    zoomInput.value = '1';
                    confirmButton.textContent = label;
                    render();
                };
                image.onerror = () => {
                    URL.revokeObjectURL(url);
                    alert('That picture could not be opened. Please choose a JPG, PNG, WebP or GIF file.');
                };
                image.src = url;
            },
        };
    })();

    document.querySelectorAll('input[type="file"][data-avatar-input], input[type="file"][data-crop-avatar]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) { return; }

            const savesNow = input.hasAttribute('data-avatar-input');   // My Profile saves as soon as the crop is done
            const maxKb = parseInt(input.dataset.maxKb || '2048', 10);

            if (!/^image\//.test(file.type)) {
                alert('Please choose a picture file.');
                input.value = '';
                return;
            }

            // Without a cropper (very old browser) the picture is used as it is.
            if (!cropper) {
                if (file.size > maxKb * 1024) { alert('That photo is too big. Please choose one up to ' + Math.round(maxKb / 1024) + ' MB.'); input.value = ''; return; }
                if (savesNow) { input.closest('form').submit(); }
                return;
            }

            // Nothing is uploaded until the crop is confirmed, so the file box is emptied first.
            input.value = '';
            cropper.open(file, savesNow ? 'Crop & save' : 'Crop & use photo', (cropped) => {
                if (cropped.size > maxKb * 1024) { alert('That photo is too big. Please choose one up to ' + Math.round(maxKb / 1024) + ' MB.'); return; }
                const transfer = new DataTransfer();
                transfer.items.add(cropped);
                input.files = transfer.files;
                input.dispatchEvent(new CustomEvent('avatar-cropped', { bubbles: true, detail: { file: cropped } }));
                if (savesNow) { input.closest('form').submit(); }
            });
        });
    });

    /* ---------- Account form: manage the profile photo (choose + crop, or remove) ---------- */
    const photoFields = new WeakMap();
    document.querySelectorAll('[data-photo-field]').forEach((field) => {
        const image = field.querySelector('[data-photo-image]');
        const initials = field.querySelector('[data-photo-initials]');
        const removeButton = field.querySelector('[data-photo-remove]');
        const removeLabel = field.querySelector('[data-photo-remove-label]');
        const chooseLabel = field.querySelector('[data-photo-choose-label]');
        const removeInput = field.querySelector('[data-photo-remove-input]');
        const status = field.querySelector('[data-photo-status]');
        const fileInput = field.querySelector('input[type="file"]');
        const idle = status.textContent;
        let current = { url: null, initials: '?' };   // the photo the account has now
        let preview = null;                           // object URL of a newly chosen photo
        let pendingFile = null;                       // the cropped photo waiting to be saved
        let awaitingCrop = false;                     // a crop window was opened from this field

        const forget = () => { if (preview) { URL.revokeObjectURL(preview); preview = null; } pendingFile = null; };
        const show = (url) => {
            image.hidden = !url;
            initials.hidden = Boolean(url);
            if (url) { image.src = url; }
            initials.textContent = current.initials;
        };

        // mode: 'none' (no photo), 'current' (keeps its photo), 'new' (a cropped photo waits to be saved), 'removed'
        const set = (mode) => {
            removeInput.value = mode === 'removed' ? '1' : '';
            if (mode === 'new') {
                show(preview);
                status.textContent = 'The new photo is saved when you press Save.';
                removeLabel.textContent = 'Discard new photo';
                removeButton.hidden = false;
            } else if (mode === 'removed') {
                show(null);
                status.textContent = 'The photo is removed when you press Save.';
                removeLabel.textContent = 'Keep current photo';
                removeButton.hidden = false;
            } else if (mode === 'current') {
                show(current.url);
                status.textContent = idle;
                removeLabel.textContent = 'Remove photo';
                removeButton.hidden = false;
            } else {
                show(null);
                status.textContent = idle;
                removeButton.hidden = true;
            }
            chooseLabel.textContent = (mode === 'current' || mode === 'new' || mode === 'removed') && current.url ? 'Change photo' : 'Choose photo';
            field.dataset.photoMode = mode;
        };

        photoFields.set(field, (record) => {
            forget();
            current = { url: record && record.avatar_url ? record.avatar_url : null, initials: (record && record.initials) || '?' };
            set(current.url ? 'current' : 'none');
        });

        fileInput.addEventListener('change', () => { awaitingCrop = true; });

        fileInput.addEventListener('avatar-cropped', (event) => {
            awaitingCrop = false;
            forget();
            pendingFile = event.detail.file;
            preview = URL.createObjectURL(pendingFile);
            set('new');
        });

        // Choosing another picture empties the file box. If that crop is cancelled, put the earlier cropped photo back.
        document.querySelectorAll('[data-crop-cancel]').forEach((button) => button.addEventListener('click', () => {
            if (!awaitingCrop) { return; }
            awaitingCrop = false;
            if (pendingFile && field.dataset.photoMode === 'new') {
                const transfer = new DataTransfer();
                transfer.items.add(pendingFile);
                fileInput.files = transfer.files;
            }
        }));

        removeButton.addEventListener('click', () => {
            const mode = field.dataset.photoMode;
            if (mode === 'new') {
                // Drop the cropped picture and go back to what the account had.
                fileInput.value = '';
                forget();
                set(current.url ? 'current' : 'none');
            } else if (mode === 'removed') {
                set('current');
            } else {
                set('removed');
            }
        });

        set('none');
    });

    /* ---------- Text areas that grow to show everything that was typed (project titles) ---------- */
    document.querySelectorAll('textarea[data-autogrow]').forEach((area) => {
        const fit = () => { area.style.height = 'auto'; area.style.height = area.scrollHeight + 2 + 'px'; };
        area.addEventListener('input', fit);
        window.addEventListener('resize', fit);
        fit();
    });

    /* ---------- Account lists: click a name to open that profile in a pop-up ---------- */
    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-account-profile]');
        if (!trigger) { return; }
        event.preventDefault();

        const modal = openModal('account-profile-modal');
        if (!modal) { return; }
        const body = modal.querySelector('[data-account-profile-body]');
        body.innerHTML = '<p class="muted">Loading profile…</p>';

        try {
            const response = await fetch(trigger.dataset.accountProfile, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
            });
            if (!response.ok) { throw new Error('Profile could not be loaded'); }
            body.innerHTML = await response.text();
        } catch (error) {
            body.textContent = 'The profile could not be loaded. Please try again.';
        }
    });

    /* ---------- Flash messages ---------- */
    document.addEventListener('click', (event) => {
        const dismiss = event.target.closest('[data-dismiss]');
        if (dismiss) { dismiss.closest('.alert').remove(); }
    });
    document.querySelectorAll('[data-flash]').forEach((flash) => setTimeout(() => flash.remove(), 6000));

    /* ---------- Confirm dialogs ---------- */
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (form && !window.confirm(form.dataset.confirm)) { event.preventDefault(); }
    });

    /* ---------- Modals ---------- */
    const openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) { return null; }
        modal.hidden = false;
        document.body.classList.add('modal-open');
        const firstField = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstField) { firstField.focus(); }
        return modal;
    };

    const closeModals = () => {
        document.querySelectorAll('.modal').forEach((modal) => { modal.hidden = true; });
        document.body.classList.remove('modal-open');
        document.querySelectorAll('[data-preview-body], [data-account-profile-body]').forEach((body) => body.replaceChildren());
    };

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') { return; }
        // While the crop window is open, Esc cancels only the crop: the form behind it keeps what was typed.
        const crop = document.getElementById('crop-modal');
        if (crop && !crop.hidden) { crop.querySelector('[data-crop-cancel]').click(); return; }
        closeModals();
    });

    /* Export dropdown: close when clicking elsewhere, choosing a format, or pressing Escape */
    const closeDropdowns = (except) => document.querySelectorAll('details[data-dropdown][open]').forEach((menu) => { if (menu !== except) { menu.open = false; } });
    document.addEventListener('click', (event) => {
        const menu = event.target.closest('details[data-dropdown]');
        closeDropdowns(menu);
        if (menu && event.target.closest('.dropdown__menu a')) { setTimeout(() => { menu.open = false; }, 0); }
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { closeDropdowns(null); } });

    /* Create / edit forms (inventory items, accounts) */
    const prepareResourceForm = (modal, record) => {
        const form = modal.querySelector('form[data-resource-form]');
        const methodInput = form.querySelector('input[name="_method"]');
        const title = modal.querySelector('[data-modal-title]');

        form.reset();
        form.querySelectorAll('[data-legacy-option]').forEach((option) => option.remove());
        clearComponents(form);

        form.querySelectorAll('[data-required-on-create]').forEach((field) => { field.required = !record; });
        form.querySelectorAll('[data-photo-field]').forEach((field) => { const fill = photoFields.get(field); if (fill) { fill(record); } });
        const hint = form.querySelector('[data-password-hint]');
        if (hint) { hint.textContent = record ? '(leave blank to keep)' : ''; }

        if (record) {
            form.action = form.dataset.updateBase + '/' + record.id;
            methodInput.disabled = false;
            title.textContent = form.dataset.editTitle;
            Object.keys(record).forEach((key) => {
                const field = form.elements[key];
                if (field && field.type !== 'file') {
                    field.value = record[key] === null ? '' : record[key];
                    // An older record may hold a value that is no longer in the list: keep it selectable.
                    if (field.tagName === 'SELECT' && record[key] && field.value !== String(record[key])) {
                        const legacy = document.createElement('option');
                        legacy.value = record[key];
                        legacy.textContent = record[key];
                        legacy.dataset.legacyOption = '1';
                        field.appendChild(legacy);
                        field.value = record[key];
                    }
                }
            });
            if (Array.isArray(record.components)) {
                record.components.forEach((component) => addComponent(form, component.name, component.accountable));
            }
            if (Array.isArray(record.projects)) {
                form.querySelectorAll('input[name="projects[]"]').forEach((box) => { box.checked = record.projects.includes(box.value); });
            }
            setPositionLock(form, Boolean(record.has_contract));
        } else {
            setPositionLock(form, false);
            form.action = form.dataset.storeUrl;
            methodInput.disabled = true;
            title.textContent = form.dataset.createTitle;
        }
        syncComponentSection(form);
        syncProjectAccess(form);
    };

    // The position of an account that has an uploaded contract comes from that contract, so it cannot be edited here.
    const setPositionLock = (form, locked) => {
        const field = form.elements.position;
        if (!field || field.tagName !== 'SELECT') { return; }
        field.disabled = locked;
        const hint = form.querySelector('[data-position-hint]');
        if (hint) { hint.hidden = !locked; }
    };

    /* ---------- Account form: project access applies to Administrators and Users only ---------- */
    const syncProjectAccess = (form) => {
        const section = form.querySelector('[data-project-access]');
        const role = form.elements.role;
        if (!section || !role) { return; }
        const everything = role.value === 'super_admin';
        section.hidden = everything;
        section.querySelectorAll('input').forEach((input) => { input.disabled = everything; });
    };

    document.querySelectorAll('form[data-resource-form]').forEach((form) => {
        if (form.querySelector('[data-project-access]') && form.elements.role) {
            form.elements.role.addEventListener('change', () => syncProjectAccess(form));
            syncProjectAccess(form);
        }
    });

    /* ---------- IT Equipment sets: parts that can be assigned to other people ---------- */
    let componentCounter = 0;

    const componentSection = (form) => form.querySelector('[data-set-components]');

    const clearComponents = (form) => {
        const section = componentSection(form);
        if (section) { section.querySelector('[data-component-rows]').replaceChildren(); }
    };

    const addComponent = (form, name = '', accountable = '') => {
        const section = componentSection(form);
        if (!section) { return; }
        const template = section.querySelector('[data-component-template]');
        const index = 'c' + (componentCounter += 1);
        const row = template.content.firstElementChild.cloneNode(true);
        row.querySelectorAll('[name]').forEach((field) => { field.name = field.name.replace('__INDEX__', index); });
        row.querySelector('input[type="text"]').value = name;
        const select = row.querySelector('select');
        select.value = accountable || '';
        if (accountable && select.value !== accountable) {
            const legacy = document.createElement('option');
            legacy.value = accountable;
            legacy.textContent = accountable;
            select.appendChild(legacy);
            select.value = accountable;
        }
        section.querySelector('[data-component-rows]').appendChild(row);
    };

    // The section is only for IT Equipment recorded as a "Set".
    const syncComponentSection = (form) => {
        const section = componentSection(form);
        if (!section) { return; }
        const category = (form.elements.category ? form.elements.category.value : '').trim().toLowerCase();
        const unit = (form.elements.unit ? form.elements.unit.value : '').trim().toLowerCase();
        const applies = category === 'it equipment' && /^sets?$/.test(unit);

        section.hidden = !applies;
        // Hidden parts are not sent, so the server clears them.
        section.querySelectorAll('input, select').forEach((field) => { field.disabled = !applies; });
        if (applies && section.querySelector('[data-component-rows]').children.length === 0) {
            addComponent(form);
        }
    };

    document.querySelectorAll('form[data-resource-form]').forEach((form) => {
        if (!componentSection(form)) { return; }
        ['category', 'unit'].forEach((name) => {
            const field = form.elements[name];
            if (field) {
                field.addEventListener('input', () => syncComponentSection(form));
                field.addEventListener('change', () => syncComponentSection(form));
            }
        });
        syncComponentSection(form);
    });

    document.addEventListener('click', (event) => {
        const add = event.target.closest('[data-component-add]');
        if (add) { addComponent(add.closest('form')); return; }

        const preset = event.target.closest('[data-component-preset]');
        if (preset) {
            const form = preset.closest('form');
            const section = componentSection(form);
            const names = JSON.parse(section.dataset.preset || '[]');
            // Drop empty rows first, then add any standard part that is not listed yet.
            section.querySelectorAll('.set-components__row').forEach((row) => {
                if (!row.querySelector('input[type="text"]').value.trim()) { row.remove(); }
            });
            const present = Array.from(section.querySelectorAll('input[type="text"]')).map((input) => input.value.trim().toLowerCase());
            names.forEach((name) => { if (!present.includes(name.toLowerCase())) { addComponent(form, name); } });
            return;
        }

        const remove = event.target.closest('[data-component-remove]');
        if (remove) { remove.closest('.set-components__row').remove(); return; }

        const toggle = event.target.closest('[data-component-toggle]');
        if (toggle) {
            const row = document.getElementById(toggle.dataset.componentToggle);
            if (row) {
                row.hidden = !row.hidden;
                toggle.classList.toggle('is-open', !row.hidden);
                toggle.setAttribute('aria-expanded', String(!row.hidden));
            }
        }
    });

    /* ---------- File preview ---------- */
    const libraries = {
        mammoth: 'https://cdnjs.cloudflare.com/ajax/libs/mammoth/1.6.0/mammoth.browser.min.js',
        xlsx: 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
    };
    const loadedLibraries = {};
    const loadLibrary = (name) => {
        if (!loadedLibraries[name]) {
            loadedLibraries[name] = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = libraries[name];
                script.onload = resolve;
                script.onerror = () => reject(new Error('The preview component could not be loaded. Check your internet connection.'));
                document.head.appendChild(script);
            });
        }
        return loadedLibraries[name];
    };

    const fetchBuffer = async (url) => {
        const response = await fetch(url, { credentials: 'same-origin' });
        if (!response.ok) { throw new Error('The file could not be loaded.'); }
        return response.arrayBuffer();
    };

    const showMessage = (body, message, downloadUrl) => {
        body.replaceChildren();
        const box = document.createElement('div');
        box.className = 'preview__message';
        const text = document.createElement('p');
        text.textContent = message;
        box.appendChild(text);
        if (downloadUrl) {
            const link = document.createElement('a');
            link.className = 'btn btn--primary';
            link.href = downloadUrl;
            link.textContent = 'Download file';
            box.appendChild(link);
        }
        body.appendChild(box);
    };

    const renderPdf = (body, url) => {
        const frame = document.createElement('iframe');
        frame.className = 'preview__frame';
        frame.title = 'PDF preview';
        frame.src = url;
        body.replaceChildren(frame);
    };

    const renderDocx = async (body, url) => {
        await loadLibrary('mammoth');
        const buffer = await fetchBuffer(url);
        const result = await window.mammoth.convertToHtml({ arrayBuffer: buffer });

        const template = document.createElement('template');
        template.innerHTML = result.value;
        template.content.querySelectorAll('script, iframe, object, embed').forEach((node) => node.remove());
        template.content.querySelectorAll('a').forEach((link) => {
            const href = link.getAttribute('href') || '';
            if (/^(https?:|mailto:|#)/i.test(href)) {
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
            } else {
                link.removeAttribute('href');
            }
        });

        const page = document.createElement('article');
        page.className = 'preview__doc';
        page.appendChild(template.content);
        body.replaceChildren(page);
    };

    const renderSheet = async (body, url) => {
        await loadLibrary('xlsx');
        const buffer = await fetchBuffer(url);
        const workbook = window.XLSX.read(buffer, { type: 'array' });

        const tabs = document.createElement('div');
        tabs.className = 'preview__sheets';
        const holder = document.createElement('div');

        const showSheet = (sheetName) => {
            const rows = window.XLSX.utils.sheet_to_json(workbook.Sheets[sheetName], { header: 1, defval: '' }).slice(0, 500);
            const table = document.createElement('table');
            table.className = 'preview__table';
            rows.forEach((row) => {
                const tableRow = table.insertRow();
                row.forEach((cell) => { tableRow.insertCell().textContent = String(cell); });
            });
            holder.replaceChildren(table);
            tabs.querySelectorAll('button').forEach((button) => {
                button.className = button.dataset.sheet === sheetName ? 'btn btn--primary btn--sm' : 'btn btn--ghost btn--sm';
            });
        };

        workbook.SheetNames.forEach((sheetName) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.sheet = sheetName;
            button.textContent = sheetName;
            button.addEventListener('click', () => showSheet(sheetName));
            tabs.appendChild(button);
        });

        body.replaceChildren(tabs, holder);
        if (workbook.SheetNames.length) { showSheet(workbook.SheetNames[0]); }
    };

    let previewToken = 0;

    const openPreview = async (trigger) => {
        const modal = openModal('preview-modal');
        if (!modal) { return; }

        const { url, download, name, ext } = trigger.dataset;
        const body = modal.querySelector('[data-preview-body]');
        modal.querySelector('[data-preview-title]').textContent = name;
        modal.querySelector('[data-preview-download]').href = download;

        const token = ++previewToken;
        showMessage(body, 'Loading preview…');

        try {
            if (ext === 'pdf') {
                renderPdf(body, url);
            } else if (ext === 'docx') {
                await renderDocx(body, url);
            } else if (ext === 'xlsx' || ext === 'xls') {
                await renderSheet(body, url);
            } else {
                showMessage(body, 'Preview is not available for this file type (older .doc files). Please download it to open.', download);
            }
        } catch (error) {
            if (token === previewToken) { showMessage(body, error.message || 'Preview failed.', download); }
        }
    };

    /* ---------- Delegated clicks ---------- */
    document.addEventListener('click', (event) => {
        const preview = event.target.closest('[data-preview]');
        if (preview) { openPreview(preview); return; }

        const create = event.target.closest('[data-resource-create]');
        if (create) {
            const modal = document.getElementById(create.dataset.resourceCreate);
            if (modal) { prepareResourceForm(modal, null); openModal(modal.id); }
            return;
        }

        const edit = event.target.closest('[data-resource-edit]');
        if (edit) {
            const modal = document.getElementById(edit.dataset.resourceEdit);
            if (modal) { prepareResourceForm(modal, JSON.parse(edit.dataset.record)); openModal(modal.id); }
            return;
        }

        const opener = event.target.closest('[data-modal-open]');
        if (opener) { openModal(opener.dataset.modalOpen); return; }

        if (event.target.closest('[data-modal-close]')) { closeModals(); }
    });

    /* ---------- Select files and download them as a ZIP ---------- */
    document.querySelectorAll('[data-zip-form]').forEach((form) => {
        const items = () => Array.from(document.querySelectorAll('[data-select-item]'));
        const all = document.querySelector('[data-select-all]');
        const button = form.querySelector('[data-zip-button]');
        const label = form.querySelector('[data-selected-count]');
        const idleText = label ? label.textContent : '';

        const sync = () => {
            const boxes = items();
            const checked = boxes.filter((box) => box.checked).length;

            if (button) { button.disabled = checked === 0; }
            form.classList.toggle('has-selection', checked > 0);
            if (label) { label.textContent = checked === 0 ? idleText : checked + ' of ' + boxes.length + ' file(s) selected'; }
            if (all) {
                all.checked = boxes.length > 0 && checked === boxes.length;
                all.indeterminate = checked > 0 && checked < boxes.length;
            }
        };

        if (all) {
            all.addEventListener('change', () => {
                items().forEach((box) => { box.checked = all.checked; });
                sync();
            });
        }
        items().forEach((box) => box.addEventListener('change', sync));
        sync();
    });
})();
