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

    /* ---------- Password peek ---------- */
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = button.closest('.password-field').querySelector('[data-password-input]');
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.classList.toggle('is-showing', show);
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.title = show ? 'Hide password' : 'Show password';
            input.focus();
        });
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
        document.querySelectorAll('[data-preview-body]').forEach((body) => body.replaceChildren());
    };

    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { closeModals(); } });

    /* Create / edit forms (inventory items, accounts) */
    const prepareResourceForm = (modal, record) => {
        const form = modal.querySelector('form[data-resource-form]');
        const methodInput = form.querySelector('input[name="_method"]');
        const title = modal.querySelector('[data-modal-title]');

        form.reset();

        form.querySelectorAll('[data-required-on-create]').forEach((field) => { field.required = !record; });
        const hint = form.querySelector('[data-password-hint]');
        if (hint) { hint.textContent = record ? '(leave blank to keep)' : ''; }

        if (record) {
            form.action = form.dataset.updateBase + '/' + record.id;
            methodInput.disabled = false;
            title.textContent = form.dataset.editTitle;
            Object.keys(record).forEach((key) => {
                const field = form.elements[key];
                if (field && field.type !== 'file') { field.value = record[key] === null ? '' : record[key]; }
            });
        } else {
            form.action = form.dataset.storeUrl;
            methodInput.disabled = true;
            title.textContent = form.dataset.createTitle;
        }
    };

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
})();
