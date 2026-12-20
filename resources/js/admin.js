// ToPhuket admin interactions: sidebar toggle, slug helper, repeatable rows,
// code editors, the block content builder, option filters, the media picker
// (single and multi-select), gallery fields, copy buttons and confirmation
// prompts. Vanilla JS, no dependencies.

document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initConfirmPrompts();
    initSlugHelpers();
    initRepeaters();
    initEditors();
    initCodeEditors();
    initMediaPicker();
    initGalleryFields();
    initContentBuilder();
    initOptionFilters();
    initListFilters();
    initContentChecklists();
    initCopyButtons();
    initPushSelection();
    initAutoSubmitForms();
    initDirtyGuards();
    initSaveShortcuts();
});

function initSidebar() {
    const sidebar = document.getElementById('admin-sidebar');
    const overlay = document.querySelector('[data-sidebar-overlay]');

    if (!sidebar) return;

    const isMobile = () => !window.matchMedia('(min-width: 1024px)').matches;

    const setOpen = (open) => {
        sidebar.classList.toggle('-translate-x-full', !open);

        if (overlay) overlay.classList.toggle('hidden', !open);

        document.body.classList.toggle('overflow-hidden', open && isMobile());

        document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            setOpen(sidebar.classList.contains('-translate-x-full'));
        });
    });

    if (overlay) {
        overlay.addEventListener('click', () => setOpen(false));
    }

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isMobile() && !sidebar.classList.contains('-translate-x-full')) {
            setOpen(false);
        }
    });

    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (isMobile()) setOpen(false);
        });
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) setOpen(false);
    });
}

function initAutoSubmitForms() {
    document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
        form.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => form.requestSubmit());
        });
    });
}

/* Warn before leaving a long form with unsaved changes. */
function initDirtyGuards() {
    document.querySelectorAll('form[data-dirty-guard]').forEach((form) => {
        let dirty = false;
        let submitting = false;

        const markDirty = () => {
            if (!submitting) dirty = true;
        };

        form.addEventListener('input', markDirty, true);
        form.addEventListener('change', markDirty, true);

        form.addEventListener('submit', () => {
            submitting = true;
            dirty = false;
        });

        window.addEventListener('beforeunload', (event) => {
            if (!dirty || submitting) return;

            event.preventDefault();
            event.returnValue = '';
        });
    });
}

/* Ctrl/Cmd+S saves the focused admin form. */
function initSaveShortcuts() {
    document.addEventListener('keydown', (event) => {
        if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's') return;

        const form = document.querySelector('form[data-dirty-guard]');

        if (!form) return;

        event.preventDefault();
        form.requestSubmit();
    });
}

function initConfirmPrompts() {
    document.addEventListener('submit', (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)) return;

        const message = form.getAttribute('data-confirm');

        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });
}

function initSlugHelpers() {
    const slugify = (value) => value
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 90);

    document.querySelectorAll('[data-slug-source]').forEach((source) => {
        const form = source.closest('form');
        const slug = form ? form.querySelector('[data-slug-input]') : null;

        if (!slug) return;

        source.addEventListener('input', () => {
            if (slug.value.trim() !== '' && slug.dataset.auto !== '1') return;

            const generated = slugify(source.value);
            slug.value = generated;
            slug.dataset.auto = generated !== '' ? '1' : '';
        });

        slug.addEventListener('input', () => {
            slug.dataset.auto = '0';
        });
    });
}

function initRepeaters() {
    document.querySelectorAll('[data-repeater]').forEach((repeater) => {
        const rows = repeater.querySelector('[data-repeater-rows]');
        const template = repeater.querySelector('template[data-repeater-template]');
        const addButton = repeater.querySelector('[data-repeater-add]');

        if (!rows || !template) return;

        let nextIndex = rows.querySelectorAll('[data-repeater-row]').length;

        rows.querySelectorAll('input, textarea, select').forEach((input) => {
            const match = (input.name || '').match(/\[(\d+)\]/);

            if (match) nextIndex = Math.max(nextIndex, Number(match[1]) + 1);
        });

        if (addButton) {
            addButton.addEventListener('click', () => {
                const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex));
                nextIndex += 1;
                rows.insertAdjacentHTML('beforeend', html);

                const added = rows.lastElementChild;
                const focusable = added ? added.querySelector('input, textarea') : null;

                if (added) initCodeEditors(added);
                if (focusable) focusable.focus();
            });
        }

        rows.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-repeater-remove]');

            if (!remove) return;

            const row = remove.closest('[data-repeater-row]');

            if (row) row.remove();
        });
    });
}
function initEditors() {
    const buildSnippet = (tag, text) => {
        if (tag === 'hr') return '\n<hr />\n';

        if (tag === 'a') {
            const url = window.prompt('Link URL', 'https://');

            if (!url) return text;

            return '<a href="' + url + '">' + text + '</a>';
        }

        if (tag === 'ul') {
            const items = text.split(/\r?\n/).map((item) => item.trim()).filter(Boolean);
            const lines = (items.length ? items : ['List item']).map((item) => '\t<li>' + item + '</li>').join('\n');

            return '<ul>\n' + lines + '\n</ul>';
        }

        return '<' + tag + '>' + text + '</' + tag + '>';
    };

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-editor-insert]');

        if (!button) return;

        const textarea = document.getElementById(button.dataset.editorTarget || '');

        if (!textarea) return;

        const tag = button.dataset.editorInsert || 'p';
        const start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : textarea.value.length;
        const end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
        const selected = textarea.value.slice(start, end) || (tag === 'ul' ? 'List item' : 'Text');
        const snippet = buildSnippet(tag, selected);

        textarea.setRangeText(snippet, start, end, 'end');
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
        textarea.focus();
    });
}

function initOptionFilters() {
    document.querySelectorAll('[data-option-filter]').forEach((input) => {
        const select = document.getElementById(input.dataset.optionFilter || '');

        if (!select) return;

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();

            Array.from(select.options).forEach((option) => {
                option.hidden = term !== '' && !option.textContent.toLowerCase().includes(term);
            });
        });
    });
}

function initMediaPicker() {
    const modal = document.getElementById('media-picker-modal');

    if (!modal) return;

    const results = modal.querySelector('#media-picker-results');
    const search = modal.querySelector('#media-picker-search');
    const title = modal.querySelector('[data-picker-title]');
    const footer = modal.querySelector('[data-picker-footer]');
    const count = modal.querySelector('[data-picker-count]');
    const confirm = modal.querySelector('[data-picker-confirm]');
    const pickerUrl = modal.dataset.pickerUrl || '';
    const uploadUrl = modal.dataset.uploadUrl || '';
    const uploadInput = modal.querySelector('[data-media-upload-input]');
    const uploadStatus = modal.querySelector('[data-upload-status]');
    const dropzone = modal.querySelector('[data-media-dropzone]') || modal;
    const defaultTitle = title ? title.textContent : '';
    const defaultStatusText = uploadStatus ? uploadStatus.textContent : '';
    let session = null;
    let itemsById = new Map();
    let searchTimer = null;
    let uploading = false;

    const setStatus = (message, tone = 'idle') => {
        if (!uploadStatus) return;

        uploadStatus.textContent = message;
        uploadStatus.classList.toggle('text-rose-600', tone === 'error');
        uploadStatus.classList.toggle('font-medium', tone === 'error');
        uploadStatus.classList.toggle('text-emerald-700', tone === 'success');
        uploadStatus.classList.toggle('text-slate-500', tone === 'idle');
    };

    const updateSelectionUi = () => {
        if (!session) return;

        if (count) count.textContent = String(session.selected.size);
        if (confirm) confirm.disabled = session.selected.size === 0;

        results.querySelectorAll('[data-picker-item]').forEach((button) => {
            const selected = session.selected.has(String(button.dataset.pickerItem));
            button.classList.toggle('ring-2', selected);
            button.classList.toggle('ring-accent', selected);
            button.classList.toggle('ring-offset-2', selected);
            const badge = button.querySelector('[data-picker-check]');
            if (badge) badge.classList.toggle('opacity-0', !selected);
        });
    };

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        session = null;

        if (title) title.textContent = defaultTitle;
        if (footer) footer.style.display = 'none';
    };

    const confirmSelection = () => {
        if (!session) return;

        const items = Array.from(session.selected).map((id) => itemsById.get(id)).filter(Boolean);
        const callback = session.onSelect;

        closeModal();

        if (callback) callback(items);
    };

    const selectItem = (item) => {
        if (!session) return;

        if (session.mode === 'multiple') {
            const id = String(item.id);

            if (session.selected.has(id)) session.selected.delete(id);
            else session.selected.add(id);

            updateSelectionUi();

            return;
        }

        const callback = session.onSelect;

        closeModal();

        if (callback) callback([item]);
    };

    const renderItems = (items) => {
        items.forEach((item) => itemsById.set(String(item.id), item));
        results.innerHTML = '';

        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'col-span-full py-10 text-center text-sm text-slate-500';
            empty.textContent = 'No images found. Use "Upload images" above or drop files here.';
            results.appendChild(empty);

            return;
        }

        items.forEach((item) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.pickerItem = String(item.id);
            button.className = 'group relative overflow-hidden rounded-xl border border-slate-200 bg-white text-left shadow-sm transition hover:-translate-y-0.5 hover:border-brand-500 hover:shadow-card';

            const frame = document.createElement('div');
            frame.className = 'aspect-[4/3] overflow-hidden bg-brand-50';
            const img = document.createElement('img');
            img.src = item.thumb || item.url;
            img.alt = item.alt || '';
            img.loading = 'lazy';
            img.className = 'h-full w-full object-cover transition duration-500 group-hover:scale-105';
            frame.appendChild(img);

            const label = document.createElement('p');
            label.className = 'truncate px-2.5 py-2 font-ui text-[11px] font-medium text-slate-600';
            label.textContent = item.title || ('#' + item.id);

            const badge = document.createElement('span');
            badge.dataset.pickerCheck = '';
            badge.className = 'pointer-events-none absolute right-1.5 top-1.5 inline-flex h-6 w-6 items-center justify-center rounded-full bg-accent text-[11px] text-white opacity-0 shadow-card transition';
            badge.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i>';

            button.append(frame, label, badge);
            button.addEventListener('click', () => selectItem(item));
            results.appendChild(button);
        });

        updateSelectionUi();
    };

    const uploadFiles = async (fileList) => {
        const selectedFiles = Array.from(fileList || []).filter((file) => file && file.size > 0);
        const files = session && session.mode === 'single' ? selectedFiles.slice(0, 1) : selectedFiles;

        if (!uploadUrl || uploading || files.length === 0) return;

        uploading = true;

        if (uploadInput) uploadInput.disabled = true;

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const uploaded = [];
        let lastError = '';

        for (let index = 0; index < files.length; index += 1) {
            setStatus('Uploading ' + (index + 1) + ' of ' + files.length + '...');

            const body = new FormData();
            body.append('file', files[index]);

            try {
                const response = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body,
                });

                if (!response.ok) {
                    const payload = await response.json().catch(() => null);
                    const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;

                    throw new Error(firstError || payload?.message || 'Upload failed');
                }

                const payload = await response.json();

                if (payload && payload.item) {
                    uploaded.push(payload.item);
                    itemsById.set(String(payload.item.id), payload.item);
                }
            } catch (error) {
                lastError = error instanceof Error ? error.message : 'Upload failed';
            }
        }

        uploading = false;

        if (uploadInput) {
            uploadInput.disabled = false;
            uploadInput.value = '';
        }

        if (!session) return;

        if (uploaded.length > 0) {
            if (session.mode === 'single') {
                const item = uploaded[0];
                const callback = session.onSelect;

                closeModal();

                if (callback) callback([item]);

                return;
            }

            uploaded.forEach((item) => session.selected.add(String(item.id)));

            if (search) search.value = '';

            load('').then(() => {
                setStatus(
                    uploaded.length + ' image' + (uploaded.length === 1 ? '' : 's') + ' uploaded and selected.' + (lastError ? ' Some files failed: ' + lastError : ''),
                    lastError ? 'error' : 'success'
                );
            });

            return;
        }

        setStatus(lastError || 'No images were uploaded. Please try again.', 'error');
    };

    const load = (query) => {
        results.innerHTML = '<p class="col-span-full py-10 text-center text-sm text-slate-500">Loading...</p>';

        return fetch(pickerUrl + '?q=' + encodeURIComponent(query), {
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error('Request failed'))))
            .then((data) => renderItems(Array.isArray(data.items) ? data.items : []))
            .catch(() => {
                results.innerHTML = '<p class="col-span-full py-10 text-center text-sm text-rose-600">Could not load the media library.</p>';
            });
    };

    const open = (options = {}) => {
        const mode = options.mode === 'multiple' ? 'multiple' : 'single';

        session = {
            mode,
            selected: new Set((options.selectedIds || []).map(String)),
            onSelect: typeof options.onSelect === 'function' ? options.onSelect : null,
        };

        if (title) title.textContent = mode === 'multiple' ? 'Choose images' : 'Choose an image';
        if (footer) footer.style.display = mode === 'multiple' ? 'flex' : 'none';
        if (uploadInput) uploadInput.multiple = mode === 'multiple';
        if (uploadStatus) setStatus(defaultStatusText);
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        load(search ? search.value.trim() : '');

        if (search) search.focus();
    };

    const setMediaField = (field, item) => {
        if (!field || !item) return;

        const input = field.querySelector('[data-media-input]');
        const preview = field.querySelector('[data-media-preview]');
        const caption = field.querySelector('[data-media-caption]');

        if (input) {
            input.value = String(item.id);
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        if (preview) {
            preview.innerHTML = '';
            const img = document.createElement('img');
            img.src = item.thumb || item.url;
            img.alt = '';
            img.className = 'h-full w-full object-cover';
            preview.appendChild(img);
        }

        if (caption) caption.textContent = item.title || '';
    };

    window.AdminMediaPicker = { open };

    document.addEventListener('click', (event) => {
        const choose = event.target.closest('[data-media-choose]');

        if (choose) {
            const field = choose.closest('[data-media-field]');
            open({ mode: 'single', onSelect: (items) => setMediaField(field, items[0]) });

            return;
        }

        const clear = event.target.closest('[data-media-clear]');

        if (clear) {
            const field = clear.closest('[data-media-field]');

            if (!field) return;

            const input = field.querySelector('[data-media-input]');
            const preview = field.querySelector('[data-media-preview]');
            const caption = field.querySelector('[data-media-caption]');

            if (input) {
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (preview) preview.innerHTML = '<i class="fa-regular fa-image text-lg" aria-hidden="true"></i>';
            if (caption) caption.textContent = '';
        }
    });

    if (confirm) {
        confirm.addEventListener('click', confirmSelection);
    }

    modal.querySelectorAll('[data-media-close]').forEach((element) => {
        element.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    if (search) {
        search.addEventListener('input', () => {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(() => load(search.value.trim()), 200);
        });
    }

    if (uploadInput) {
        uploadInput.addEventListener('change', () => uploadFiles(uploadInput.files));
    }

    /* Drag & drop uploads anywhere in the picker window */
    const hasFiles = (event) => Array.from(event.dataTransfer?.types || []).includes('Files');

    ['dragenter', 'dragover'].forEach((eventName) => {
        modal.addEventListener(eventName, (event) => {
            if (!hasFiles(event)) return;

            event.preventDefault();
            dropzone.classList.add('ring-2', 'ring-accent', 'ring-offset-2');
        });
    });

    modal.addEventListener('dragleave', (event) => {
        if (event.relatedTarget && modal.contains(event.relatedTarget)) return;

        dropzone.classList.remove('ring-2', 'ring-accent', 'ring-offset-2');
    });

    modal.addEventListener('drop', (event) => {
        if (!hasFiles(event)) return;

        event.preventDefault();
        dropzone.classList.remove('ring-2', 'ring-accent', 'ring-offset-2');
        uploadFiles(event.dataTransfer?.files);
    });
}

function initCopyButtons() {
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-copy], [data-copy-target]');

        if (!button) return;

        let value = button.dataset.copy || '';
        const selector = button.dataset.copyTarget || '';

        if (selector) {
            const target = document.querySelector(selector);

            if (target) {
                value = 'value' in target ? target.value : (target.textContent || '');
            }
        }

        if (value === '' || !navigator.clipboard) return;

        navigator.clipboard.writeText(value).then(() => {
            const original = button.innerHTML;
            button.textContent = 'Copied';
            window.setTimeout(() => {
                button.innerHTML = original;
            }, 1500);
        });
    });
}

function initPushSelection() {
    const toggle = document.querySelector('[data-push-toggle-all]');

    if (!toggle) return;

    const boxes = () => Array.from(document.querySelectorAll('[data-push-item]:not(:disabled)'));

    toggle.addEventListener('change', () => {
        boxes().forEach((box) => {
            box.checked = toggle.checked;
        });
        toggle.indeterminate = false;
    });

    document.addEventListener('change', (event) => {
        if (!(event.target instanceof HTMLInputElement) || !event.target.matches('[data-push-item]')) return;

        const all = boxes();
        const checked = all.filter((box) => box.checked).length;

        toggle.checked = all.length > 0 && checked === all.length;
        toggle.indeterminate = checked > 0 && checked < all.length;
    });
}

function initListFilters() {
    document.querySelectorAll('[data-list-filter]').forEach((input) => {
        const target = document.querySelector(input.dataset.listFilter || '');
        const empty = document.querySelector(input.dataset.listEmpty || '');

        if (!target) return;

        const items = Array.from(target.querySelectorAll('[data-filter-item]'));

        input.addEventListener('input', () => {
            const term = input.value.trim().toLowerCase();
            let visible = 0;

            items.forEach((item) => {
                const matches = term === '' || item.textContent.toLowerCase().includes(term);
                item.hidden = !matches;

                if (matches) visible += 1;
            });

            if (empty) empty.hidden = visible !== 0;
        });
    });
}

/* --------------------------------------------------------------------------
 | Content checklist: live red/green checks plus jump-to-field links.
 | ----------------------------------------------------------------------- */

function initContentChecklists() {
    const checklists = document.querySelectorAll('[data-content-checklist]');

    checklists.forEach((checklist) => {
        const form = checklist.closest('form') || document;
        const items = Array.from(checklist.querySelectorAll('[data-checklist-item]'));
        const summary = checklist.querySelector('[data-checklist-summary]');
        const progress = checklist.querySelector('[data-checklist-progress]');
        const badge = document.querySelector('[data-checklist-badge]');
        const badgeLabel = badge ? badge.querySelector('[data-checklist-badge-label]') : null;
        const badgeIcon = badge ? badge.querySelector('[data-checklist-badge-icon]') : null;

        if (items.length === 0) return;

        const applyState = (item, passed) => {
            item.dataset.checkPassed = passed ? '1' : '0';

            const ok = item.querySelector('[data-check-ok]');
            const missing = item.querySelector('[data-check-missing]');
            const okLabel = item.querySelector('[data-check-ok-label]');
            const missingLabel = item.querySelector('[data-check-missing-label]');
            const hint = item.querySelector('[data-check-hint]');
            const text = item.querySelector('[data-check-text]');
            const hasHint = hint ? hint.textContent.trim() !== '' : false;

            if (ok) ok.classList.toggle('hidden', !passed);
            if (missing) missing.classList.toggle('hidden', passed);
            if (okLabel) okLabel.classList.toggle('hidden', !passed);
            if (missingLabel) missingLabel.classList.toggle('hidden', passed);
            if (hint) hint.classList.toggle('hidden', passed || !hasHint);

            if (text) {
                text.classList.toggle('text-rose-700', !passed);
                text.classList.toggle('font-medium', !passed);
                text.classList.toggle('text-slate-600', passed);
            }
        };

        const update = () => {
            let passedCount = 0;

            items.forEach((item) => {
                let rule = {};

                try {
                    rule = JSON.parse(item.dataset.checkRule || '{}');
                } catch (error) {
                    rule = {};
                }

                const passed = evaluateChecklistRule(rule, form);

                if (passed) passedCount += 1;

                applyState(item, passed);
            });

            const total = items.length;
            const missingCount = total - passedCount;
            const percent = total > 0 ? Math.round((passedCount / total) * 100) : 0;

            if (summary) summary.textContent = passedCount + ' of ' + total + ' complete';
            if (progress) progress.style.width = percent + '%';

            if (badge) {
                badge.classList.toggle('bg-emerald-50', missingCount === 0);
                badge.classList.toggle('text-emerald-700', missingCount === 0);
                badge.classList.toggle('bg-rose-50', missingCount > 0);
                badge.classList.toggle('text-rose-700', missingCount > 0);
            }

            if (badgeLabel) badgeLabel.textContent = missingCount === 0 ? 'All complete' : missingCount + ' missing';

            if (badgeIcon) {
                badgeIcon.classList.toggle('fa-circle-check', missingCount === 0);
                badgeIcon.classList.toggle('fa-circle-exclamation', missingCount > 0);
            }
        };

        form.addEventListener('input', update);
        form.addEventListener('change', update);
        form.addEventListener('click', update);
        update();
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-check-link]');

        if (!link) return;

        const selector = link.getAttribute('href') || '';

        if (!selector.startsWith('#')) return;

        const target = document.querySelector(selector);

        if (!target) return;

        event.preventDefault();
        target.scrollIntoView({ block: 'center', behavior: 'smooth' });

        const focusable = target.matches('input, select, textarea, [contenteditable="true"]')
            ? target
            : target.querySelector('input:not([type="hidden"]), select, textarea, [contenteditable="true"]');

        window.setTimeout(() => {
            if (focusable) focusable.focus({ preventScroll: true });
        }, 300);

        target.classList.add('ring-2', 'ring-accent', 'ring-offset-2');
        window.setTimeout(() => target.classList.remove('ring-2', 'ring-accent', 'ring-offset-2'), 1600);
    });
}

function evaluateChecklistRule(rule, form) {
    const field = (name) => form.querySelector('[name="' + name + '"]');
    const fields = (name) => Array.from(form.querySelectorAll('[name="' + name + '"]'));
    const filled = (element) => {
        if (!element) return false;

        if (element.type === 'checkbox' || element.type === 'radio') return element.checked;

        return String(element.value || '').trim() !== '';
    };
    const hasMeta = (name) => {
        const inputs = Array.from(form.querySelectorAll('[name="meta[' + name + ']"], [name="meta[' + name + '][]"]'));

        return inputs.some(filled);
    };

    switch (rule.type) {
        case 'text':
            return filled(field(rule.field || ''));
        case 'slug':
            return filled(field('slug')) || filled(field('title'));
        case 'content': {
            const value = (field(rule.field || 'content') || {}).value || '';
            const text = value.replace(/<[^>]*>/g, ' ').replace(/&nbsp;/gi, ' ').trim();

            return text !== '' || /<(?:img|hr|iframe)\b/i.test(value);
        }
        case 'media': {
            const element = field(rule.field || '');

            return !!element && Number(element.value) > 0;
        }
        case 'faq': {
            const questions = Array.from(form.querySelectorAll('[name^="faqs["][name$="[question]"]'));

            return questions.some((question) => {
                const match = (question.name || '').match(/^faqs\[(\d+)\]\[question\]$/);

                if (!match || String(question.value || '').trim() === '') return false;

                const answer = field('faqs[' + match[1] + '][answer]');

                return !!answer && String(answer.value || '').replace(/<[^>]*>/g, '').replace(/&nbsp;/gi, ' ').trim() !== '';
            });
        }
        case 'status':
            return (field('status') || {}).value === 'publish';
        case 'meta':
            return hasMeta(rule.field || '');
        case 'meta-any':
            return (rule.fields || []).some(hasMeta);
        case 'coords':
            return filled(field('meta[latitude]')) && filled(field('meta[longitude]'));
        case 'terms':
            return fields('terms[]').some((input) => input.checked && (!rule.taxonomy || input.dataset.termTaxonomy === rule.taxonomy));
        default:
            return true;
    }
}

/* --------------------------------------------------------------------------
 | Code editor: line numbers, auto height, Tab/Enter indentation.
 | ----------------------------------------------------------------------- */

function initCodeEditors(scope = document) {
    scope.querySelectorAll('[data-code-editor]').forEach((editor) => setupCodeEditor(editor));
}

function setupCodeEditor(editor) {
    if (editor.dataset.codeReady === '1') return;

    const textarea = editor.querySelector('[data-code-input]');
    const gutter = editor.querySelector('[data-code-gutter]');

    if (!textarea) return;

    editor.dataset.codeReady = '1';

    const sync = () => {
        const lines = Math.max(1, textarea.value.split('\n').length);

        if (gutter) {
            gutter.textContent = Array.from({ length: lines }, (_, index) => index + 1).join('\n');
        }

        textarea.style.height = 'auto';
        textarea.style.height = Math.max(textarea.scrollHeight, 96) + 'px';
        textarea.style.overflowY = 'hidden';
    };

    attachCodeKeys(textarea);
    textarea.addEventListener('input', sync);
    sync();
}

function attachCodeKeys(textarea) {
    if (textarea.dataset.codeKeys === '1') return;

    textarea.dataset.codeKeys = '1';

    textarea.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') {
            event.preventDefault();

            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const value = textarea.value;
            const lineStart = value.lastIndexOf('\n', start - 1) + 1;

            if (start !== end && value.slice(start, end).includes('\n')) {
                const segment = value.slice(lineStart, end);
                const updated = event.shiftKey
                    ? segment.replace(/^(?: {1,2}|\t)/gm, '')
                    : segment.replace(/^/gm, '  ');

                textarea.setRangeText(updated, lineStart, end, 'end');
            } else if (event.shiftKey) {
                const indent = value.slice(lineStart, start).match(/^(?: {1,2}|\t)/);

                if (indent) textarea.setRangeText('', lineStart, lineStart + indent[0].length, 'end');
            } else {
                textarea.setRangeText('  ', start, end, 'end');
            }

            textarea.dispatchEvent(new Event('input', { bubbles: true }));

            return;
        }

        if (event.key === 'Enter' && !event.shiftKey && !event.ctrlKey && !event.metaKey) {
            const start = textarea.selectionStart;
            const lineStart = textarea.value.lastIndexOf('\n', start - 1) + 1;
            const line = textarea.value.slice(lineStart, start);
            const indent = (line.match(/^[ \t]*/) || [''])[0];
            const opensTag = /<([a-z][a-z0-9-]*)(?:\s[^>]*)?>\s*$/i.exec(line.trimEnd());
            const voidTag = opensTag && /^<(?:img|br|hr|input|source|meta|link)\b/i.test(opensTag[0].trim());
            const addition = opensTag && !/\/>$/.test(line.trimEnd()) && !voidTag ? '  ' : '';

            event.preventDefault();
            textarea.setRangeText('\n' + indent + addition, start, textarea.selectionEnd, 'end');
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });
}
/* --------------------------------------------------------------------------
 | Hotel gallery field: add several images at once, reorder and remove.
 | ----------------------------------------------------------------------- */

function initGalleryFields() {
    document.querySelectorAll('[data-gallery-field]').forEach((field) => {
        const itemsEl = field.querySelector('[data-gallery-items]');
        const emptyEl = field.querySelector('[data-gallery-empty]');
        const template = field.querySelector('template[data-gallery-item-template]');
        const choose = field.querySelector('[data-gallery-choose]');

        if (!itemsEl || !template) return;

        const existingIds = () => Array.from(itemsEl.querySelectorAll('[data-gallery-input]'))
            .map((input) => input.value);

        const updateEmpty = () => {
            if (emptyEl) {
                emptyEl.classList.toggle('hidden', itemsEl.querySelectorAll('[data-gallery-item]').length > 0);
            }
        };

        const addItem = (item) => {
            const id = String(item.id);

            if (existingIds().includes(id)) return;

            const node = template.content.firstElementChild.cloneNode(true);
            const input = node.querySelector('[data-gallery-input]');
            const img = node.querySelector('[data-gallery-thumb]');
            const caption = node.querySelector('[data-gallery-caption]');

            node.dataset.mediaId = id;

            if (input) {
                input.value = id;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (img) {
                img.src = item.thumb || item.url || '';
                img.alt = item.alt || '';
            }
            if (caption) caption.textContent = item.title || ('#' + id);

            itemsEl.appendChild(node);
        };

        if (choose) {
            choose.addEventListener('click', () => {
                if (!window.AdminMediaPicker) return;

                window.AdminMediaPicker.open({
                    mode: 'multiple',
                    selectedIds: [],
                    onSelect: (items) => {
                        items.forEach(addItem);
                        updateEmpty();
                    },
                });
            });
        }

        itemsEl.addEventListener('click', (event) => {
            const remove = event.target.closest('[data-gallery-remove]');

            if (remove) {
                const item = remove.closest('[data-gallery-item]');

                if (item) item.remove();
                updateEmpty();
                itemsEl.dispatchEvent(new Event('change', { bubbles: true }));

                return;
            }

            const move = event.target.closest('[data-gallery-move]');

            if (!move) return;

            const item = move.closest('[data-gallery-item]');

            if (!item) return;

            if (move.dataset.galleryMove === 'up' && item.previousElementSibling) {
                itemsEl.insertBefore(item, item.previousElementSibling);
            } else if (move.dataset.galleryMove === 'down' && item.nextElementSibling) {
                itemsEl.insertBefore(item.nextElementSibling, item);
            }
        });

        updateEmpty();
    });
}
/* --------------------------------------------------------------------------
 | Content builder: block based editor that serialises to HTML.
 | ----------------------------------------------------------------------- */

const builderBlockMeta = {
    paragraph: { label: 'Paragraph', icon: 'fa-align-left' },
    heading: { label: 'Heading', icon: 'fa-heading' },
    image: { label: 'Image', icon: 'fa-image' },
    list: { label: 'List', icon: 'fa-list-ul' },
    quote: { label: 'Quote', icon: 'fa-quote-left' },
    button: { label: 'Button', icon: 'fa-hand-pointer' },
    divider: { label: 'Divider', icon: 'fa-minus' },
    html: { label: 'HTML', icon: 'fa-code' },
};

function defaultBuilderBlock(type) {
    switch (type) {
        case 'heading':
            return { type, level: 'h2', text: '' };
        case 'image':
            return { type, mediaId: null, src: '', thumb: '', alt: '', caption: '', link: '' };
        case 'list':
            return { type, style: 'ul', text: '' };
        case 'quote':
            return { type, text: '' };
        case 'button':
            return { type, label: '', url: '', style: 'primary' };
        case 'divider':
            return { type };
        case 'html':
            return { type, html: '' };
        default:
            return { type: 'paragraph', text: '' };
    }
}

function parseBuilderBlocks(html) {
    const template = document.createElement('template');
    template.innerHTML = (html || '').trim();

    return Array.from(template.content.childNodes)
        .map((node) => builderNodeToBlock(node))
        .filter(Boolean);
}

function builderNodeToBlock(node) {
    if (node.nodeType === Node.TEXT_NODE) {
        const text = node.textContent.trim();

        return text === '' ? null : { type: 'paragraph', text: builderEscapeHtml(text) };
    }

    if (node.nodeType === Node.COMMENT_NODE) {
        return { type: 'html', html: '<!--' + node.nodeValue + '-->' };
    }

    if (node.nodeType !== Node.ELEMENT_NODE) return null;

    const el = node;
    const tag = el.tagName.toLowerCase();

    if (['h1', 'h2', 'h3', 'h4'].includes(tag)) {
        return { type: 'heading', level: tag === 'h1' ? 'h2' : tag, text: el.innerHTML.trim() };
    }

    if (tag === 'p') {
        const anchor = el.querySelector('a.btn');

        if (anchor) return builderButtonBlockFromAnchor(anchor);

        if (el.querySelector('img') && el.textContent.trim() === '' && el.children.length === 1) {
            return builderImageBlockFromElement(el);
        }

        return { type: 'paragraph', text: el.innerHTML.trim() };
    }

    if (tag === 'ul' || tag === 'ol') {
        const items = Array.from(el.children)
            .filter((child) => child.tagName.toLowerCase() === 'li')
            .map((child) => child.innerHTML.trim());

        return { type: 'list', style: tag, text: items.join('\n') };
    }

    if (tag === 'blockquote') return { type: 'quote', text: el.innerHTML.trim() };

    if (tag === 'figure') {
        return builderImageBlockFromElement(el) || { type: 'html', html: el.outerHTML };
    }

    if (tag === 'img') return builderImageBlockFromElement(el);
    if (tag === 'hr') return { type: 'divider' };
    if (tag === 'a' && el.classList.contains('btn')) return builderButtonBlockFromAnchor(el);

    return { type: 'html', html: el.outerHTML };
}

function builderImageBlockFromElement(el) {
    const img = el.tagName.toLowerCase() === 'img' ? el : el.querySelector('img');

    if (!img) return null;

    const link = el.tagName.toLowerCase() === 'a' ? el : el.querySelector('a');
    const caption = el.querySelector('figcaption');
    const src = img.getAttribute('src') || '';

    return {
        type: 'image',
        mediaId: null,
        src,
        thumb: src,
        alt: img.getAttribute('alt') || '',
        caption: caption ? caption.innerHTML.trim() : '',
        link: link ? (link.getAttribute('href') || '') : '',
    };
}

function builderButtonBlockFromAnchor(anchor) {
    return {
        type: 'button',
        label: anchor.innerHTML.trim(),
        url: anchor.getAttribute('href') || '',
        style: anchor.classList.contains('btn-outline') ? 'outline' : 'primary',
    };
}

function builderEscapeHtml(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function builderEscapeAttr(value) {
    return builderEscapeHtml(value).replace(/'/g, '&#39;');
}

function builderSafeUrl(value) {
    const url = String(value || '').trim();

    if (url === '') return '#';

    return /^(https?:|\/|#|mailto:|tel:)/i.test(url) ? url : '#';
}

function builderMeaningful(value) {
    const html = String(value || '').trim();

    return /^(?:<br\s*\/?>|&nbsp;|\s)*$/i.test(html) ? '' : html;
}
function serializeBuilderBlocks(blocks) {
    return blocks
        .map((block) => builderBlockToHtml(block))
        .filter((html) => html !== '')
        .join('\n');
}

function builderBlockToHtml(block) {
    switch (block.type) {
        case 'heading': {
            const text = builderMeaningful(block.text);

            if (text === '') return '';

            const level = ['h2', 'h3', 'h4'].includes(block.level) ? block.level : 'h2';

            return `<${level}>${text}</${level}>`;
        }
        case 'paragraph': {
            const text = builderMeaningful(block.text);

            return text === '' ? '' : `<p>${text}</p>`;
        }
        case 'quote': {
            const text = builderMeaningful(block.text);

            return text === '' ? '' : `<blockquote>${text}</blockquote>`;
        }
        case 'list': {
            const items = String(block.text || '')
                .split(/\r?\n/)
                .map((line) => line.trim())
                .filter(Boolean);

            if (items.length === 0) return '';

            const tag = block.style === 'ol' ? 'ol' : 'ul';
            const lines = items.map((item) => `\t<li>${item}</li>`).join('\n');

            return `<${tag}>\n${lines}\n</${tag}>`;
        }
        case 'image': {
            if (!block.src) return '';

            const img = `<img src="${builderEscapeAttr(block.src)}" alt="${builderEscapeAttr(block.alt || '')}" loading="lazy" />`;
            const linked = block.link && block.link.trim() !== ''
                ? `<a href="${builderEscapeAttr(builderSafeUrl(block.link))}">${img}</a>`
                : img;
            const caption = builderMeaningful(block.caption) !== ''
                ? `<figcaption>${block.caption.trim()}</figcaption>`
                : '';

            return `<figure class="content-image">${linked}${caption}</figure>`;
        }
        case 'button': {
            const label = builderMeaningful(block.label);

            if (label === '') return '';

            const style = block.style === 'outline' ? 'btn-outline' : 'btn-primary';

            return `<p class="content-button"><a class="btn ${style}" href="${builderEscapeAttr(builderSafeUrl(block.url))}">${label}</a></p>`;
        }
        case 'divider':
            return '<hr />';
        case 'html':
            return String(block.html || '').trim();
        default:
            return '';
    }
}
function initContentBuilder() {
    document.querySelectorAll('[data-content-builder]').forEach((root) => setupContentBuilder(root));
}

function setupContentBuilder(root) {
    const source = root.querySelector('[data-builder-pane="source"] textarea');
    const blocksEl = root.querySelector('[data-builder-blocks]');
    const emptyEl = root.querySelector('[data-builder-empty]');
    const paneBuilder = root.querySelector('[data-builder-pane="builder"]');
    const paneSource = root.querySelector('[data-builder-pane="source"]');
    const inlineToolbar = root.querySelector('[data-builder-inline-toolbar]');

    if (!source || !blocksEl) return;

    const fieldClass = 'w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15';
    const miniLabelClass = 'mb-1 block font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-400';
    const moveButtonClass = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-[11px] text-slate-500 transition hover:border-brand-400 hover:text-brand-700';
    const removeButtonClass = 'inline-flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-[11px] text-slate-500 transition hover:border-rose-300 hover:bg-rose-50 hover:text-rose-600';

    let blocks = parseBuilderBlocks(source.value);
    let activeEditable = null;

    const syncSource = () => {
        source.value = serializeBuilderBlocks(blocks);
        source.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const updateEditableEmpty = (el) => {
        const text = (el.textContent || '').replace(/\u200B/g, '').trim();
        const hasMedia = !!el.querySelector('img, iframe, hr');
        el.classList.toggle('is-empty', text === '' && !hasMedia);
    };

    const createEditable = (block, placeholder, extraClass = '') => {
        const el = document.createElement('div');
        el.contentEditable = 'true';
        el.spellcheck = true;
        el.className = `admin-editable min-h-[2.75rem] w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 font-sans text-sm leading-relaxed text-slate-700 outline-none transition focus:border-brand-500 focus:ring-4 focus:ring-brand-500/15 ${extraClass}`;
        el.dataset.blockField = 'text';
        el.dataset.placeholder = placeholder;
        el.innerHTML = block.text || '';
        updateEditableEmpty(el);

        return el;
    };

    const createLabeledInput = (labelText, fieldName, value, placeholder = '', inputType = 'text') => {
        const wrap = document.createElement('label');
        wrap.className = 'block';
        const label = document.createElement('span');
        label.className = miniLabelClass;
        label.textContent = labelText;
        const input = document.createElement('input');
        input.type = inputType;
        input.className = fieldClass;
        input.dataset.blockField = fieldName;
        input.value = value || '';
        input.placeholder = placeholder;
        wrap.append(label, input);

        return wrap;
    };

    const renderImagePreview = (wrapper, block) => {
        wrapper.innerHTML = '';

        if (block.src) {
            const frame = document.createElement('div');
            frame.className = 'relative aspect-[16/9] w-full overflow-hidden rounded-xl bg-brand-50 sm:max-w-md';
            const img = document.createElement('img');
            img.src = block.thumb || block.src;
            img.alt = '';
            img.className = 'h-full w-full object-cover';
            frame.appendChild(img);
            wrapper.appendChild(frame);

            const actions = document.createElement('div');
            actions.className = 'flex flex-wrap gap-1.5';
            actions.innerHTML = `
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50" data-builder-action="choose-image"><i class="fa-solid fa-images text-[11px]" aria-hidden="true"></i> Change image</button>
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full px-3 py-2 font-card text-xs font-medium text-slate-500 transition hover:bg-rose-50 hover:text-rose-600" data-builder-action="clear-image">Remove</button>`;
            wrapper.appendChild(actions);
        } else {
            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.builderAction = 'choose-image';
            button.className = 'inline-flex items-center gap-1.5 rounded-full border border-brand-200 px-4 py-2 font-card text-xs font-medium text-brand-700 transition hover:border-brand-600 hover:bg-brand-50';
            button.innerHTML = '<i class="fa-solid fa-images text-[11px]" aria-hidden="true"></i> Choose image';
            wrapper.appendChild(button);
        }
    };
    const createBlockElement = (block, index) => {
        const meta = builderBlockMeta[block.type] || builderBlockMeta.paragraph;
        const card = document.createElement('div');
        card.className = 'rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm';
        card.dataset.builderBlock = '';
        card.dataset.blockIndex = String(index);
        card.dataset.blockType = block.type;

        const header = document.createElement('div');
        header.className = 'mb-2 flex items-center justify-between gap-2';
        header.innerHTML = `
            <span class="inline-flex items-center gap-1.5 font-ui text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                <i class="fa-solid ${meta.icon}" aria-hidden="true"></i> ${meta.label}
            </span>
            <span class="flex items-center gap-1">
                <button type="button" class="${moveButtonClass}" data-builder-action="move-up" aria-label="Move block up"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i></button>
                <button type="button" class="${moveButtonClass}" data-builder-action="move-down" aria-label="Move block down"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i></button>
                <button type="button" class="${removeButtonClass}" data-builder-action="remove" aria-label="Remove block"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
            </span>`;
        card.appendChild(header);

        const body = document.createElement('div');
        body.className = 'space-y-2';
        card.appendChild(body);

        if (block.type === 'heading') {
            const grid = document.createElement('div');
            grid.className = 'grid gap-2 sm:grid-cols-[96px_minmax(0,1fr)]';

            const select = document.createElement('select');
            select.className = fieldClass;
            select.dataset.blockField = 'level';
            ['h2', 'h3', 'h4'].forEach((level) => {
                const option = document.createElement('option');
                option.value = level;
                option.textContent = level.toUpperCase();
                option.selected = (block.level || 'h2') === level;
                select.appendChild(option);
            });

            grid.append(select, createEditable(block, 'Heading text', 'font-display text-xl font-bold text-brand-900'));
            body.appendChild(grid);
        } else if (block.type === 'paragraph') {
            body.appendChild(createEditable(block, 'Write a paragraph…'));
        } else if (block.type === 'quote') {
            body.appendChild(createEditable(block, 'Quote text', 'border-l-4 border-accent bg-brand-50 italic'));
        } else if (block.type === 'list') {
            const grid = document.createElement('div');
            grid.className = 'grid gap-2 sm:grid-cols-[130px_minmax(0,1fr)]';

            const select = document.createElement('select');
            select.className = fieldClass;
            select.dataset.blockField = 'style';
            [['ul', 'Bulleted'], ['ol', 'Numbered']].forEach(([value, text]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = text;
                option.selected = (block.style || 'ul') === value;
                select.appendChild(option);
            });

            const textarea = document.createElement('textarea');
            textarea.className = fieldClass;
            textarea.rows = 3;
            textarea.dataset.blockField = 'text';
            textarea.placeholder = 'One list item per line';
            textarea.value = block.text || '';

            grid.append(select, textarea);
            body.appendChild(grid);
        }
        else if (block.type === 'image') {
            const preview = document.createElement('div');
            preview.className = 'space-y-2';
            renderImagePreview(preview, block);
            body.appendChild(preview);

            const grid = document.createElement('div');
            grid.className = 'grid gap-2 sm:grid-cols-2';
            grid.appendChild(createLabeledInput('Alt text', 'alt', block.alt, 'Describe the image'));
            grid.appendChild(createLabeledInput('Caption', 'caption', block.caption, 'Optional caption'));
            grid.appendChild(createLabeledInput('Link URL', 'link', block.link, 'https://… (optional)', 'url'));
            body.appendChild(grid);
        } else if (block.type === 'button') {
            const grid = document.createElement('div');
            grid.className = 'grid gap-2 sm:grid-cols-2';
            grid.appendChild(createLabeledInput('Button label', 'label', block.label, 'Book now'));
            grid.appendChild(createLabeledInput('Button URL', 'url', block.url, 'https://…', 'url'));

            const styleWrap = document.createElement('label');
            styleWrap.className = 'block';
            const styleLabel = document.createElement('span');
            styleLabel.className = miniLabelClass;
            styleLabel.textContent = 'Style';
            const select = document.createElement('select');
            select.className = fieldClass;
            select.dataset.blockField = 'style';
            [['primary', 'Primary (accent)'], ['outline', 'Outline']].forEach(([value, text]) => {
                const option = document.createElement('option');
                option.value = value;
                option.textContent = text;
                option.selected = (block.style || 'primary') === value;
                select.appendChild(option);
            });
            styleWrap.append(styleLabel, select);
            grid.appendChild(styleWrap);
            body.appendChild(grid);
        } else if (block.type === 'divider') {
            const line = document.createElement('div');
            line.className = 'flex items-center gap-2 py-1 text-slate-300';
            line.innerHTML = '<span class="h-px flex-1 bg-slate-200"></span><i class="fa-solid fa-grip-lines text-[10px]" aria-hidden="true"></i><span class="h-px flex-1 bg-slate-200"></span>';
            body.appendChild(line);
        } else if (block.type === 'html') {
            const textarea = document.createElement('textarea');
            textarea.className = fieldClass + ' font-mono text-[13px] leading-relaxed';
            textarea.rows = 4;
            textarea.wrap = 'off';
            textarea.spellcheck = false;
            textarea.dataset.blockField = 'html';
            textarea.value = block.html || '';
            attachCodeKeys(textarea);
            body.appendChild(textarea);
        }

        return card;
    };

    const renderBlocks = () => {
        blocksEl.innerHTML = '';
        blocks.forEach((block, index) => blocksEl.appendChild(createBlockElement(block, index)));
        if (emptyEl) emptyEl.classList.toggle('hidden', blocks.length > 0);
    };
    const currentBlock = (target) => {
        const card = target.closest('[data-builder-block]');

        return card ? blocks[Number(card.dataset.blockIndex)] : null;
    };

    const updateBlockField = (field) => {
        const block = currentBlock(field);

        if (!block) return;

        const key = field.dataset.blockField;
        block[key] = field.isContentEditable ? field.innerHTML : field.value;
        if (field.isContentEditable) updateEditableEmpty(field);
        syncSource();
    };

    blocksEl.addEventListener('input', (event) => {
        const field = event.target.closest('[data-block-field]');

        if (field) updateBlockField(field);
    });

    blocksEl.addEventListener('change', (event) => {
        const field = event.target.closest('[data-block-field]');

        if (field && !field.isContentEditable) updateBlockField(field);
    });

    blocksEl.addEventListener('focusin', (event) => {
        const editable = event.target.closest('[contenteditable="true"]');

        if (editable) activeEditable = editable;
    });

    blocksEl.addEventListener('click', (event) => {
        const actionEl = event.target.closest('[data-builder-action]');

        if (!actionEl) return;

        const card = actionEl.closest('[data-builder-block]');
        const index = card ? Number(card.dataset.blockIndex) : -1;
        const block = blocks[index];

        if (!block) return;

        const action = actionEl.dataset.builderAction;

        if (action === 'remove') {
            blocks.splice(index, 1);
            renderBlocks();
            syncSource();

            return;
        }

        if (action === 'move-up' || action === 'move-down') {
            const target = action === 'move-up' ? index - 1 : index + 1;

            if (target < 0 || target >= blocks.length) return;

            const moved = blocks.splice(index, 1)[0];
            blocks.splice(target, 0, moved);
            renderBlocks();
            syncSource();

            return;
        }

        if (action === 'choose-image') {
            if (!window.AdminMediaPicker) return;

            window.AdminMediaPicker.open({
                mode: 'single',
                selectedIds: block.mediaId ? [String(block.mediaId)] : [],
                onSelect: (items) => {
                    const item = items[0];

                    if (!item) return;

                    block.mediaId = item.id;
                    block.src = item.url || '';
                    block.thumb = item.thumb || item.url || '';
                    if (!block.alt) block.alt = item.alt || item.title || '';

                    renderBlocks();
                    syncSource();
                },
            });

            return;
        }

        if (action === 'clear-image') {
            block.mediaId = null;
            block.src = '';
            block.thumb = '';
            renderBlocks();
            syncSource();
        }
    });
    root.querySelectorAll('[data-builder-add]').forEach((button) => {
        button.addEventListener('click', () => {
            const type = button.dataset.builderAdd;

            if (!builderBlockMeta[type]) return;

            blocks.push(defaultBuilderBlock(type));
            renderBlocks();
            syncSource();

            const blockEls = blocksEl.querySelectorAll('[data-builder-block]');
            const newest = blockEls[blockEls.length - 1];

            if (newest) {
                const focusable = newest.querySelector('[contenteditable="true"], textarea, input');
                if (focusable) focusable.focus();
                newest.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }
        });
    });

    const setTab = (mode) => {
        root.querySelectorAll('[data-builder-tab]').forEach((tab) => {
            const active = tab.dataset.builderTab === mode;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.classList.toggle('bg-brand-900', active);
            tab.classList.toggle('text-white', active);
            tab.classList.toggle('text-slate-600', !active);
            tab.classList.toggle('hover:text-brand-700', !active);
        });

        const sourceMode = mode === 'source';

        if (paneBuilder) paneBuilder.classList.toggle('hidden', sourceMode);
        if (paneSource) paneSource.classList.toggle('hidden', !sourceMode);
        if (inlineToolbar) inlineToolbar.classList.toggle('hidden', sourceMode);

        if (sourceMode) {
            syncSource();
        } else {
            blocks = parseBuilderBlocks(source.value);
            renderBlocks();
        }
    };

    root.querySelectorAll('[data-builder-tab]').forEach((tab) => {
        tab.addEventListener('click', () => setTab(tab.dataset.builderTab || 'builder'));
    });

    root.querySelectorAll('[data-builder-inline]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            if (!activeEditable || !root.contains(activeEditable)) return;

            const command = button.dataset.builderInline;

            if (command === 'bold') {
                document.execCommand('bold');
            } else if (command === 'italic') {
                document.execCommand('italic');
            } else if (command === 'link') {
                const url = window.prompt('Link URL', 'https://');

                if (url) document.execCommand('createLink', false, url);
            }

            updateBlockField(activeEditable);
        });
    });

    renderBlocks();
}