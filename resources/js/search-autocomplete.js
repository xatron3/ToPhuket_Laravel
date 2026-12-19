// Categorised search autocomplete for the home hero and the search page.
// The search forms keep working without JavaScript — suggestions are an
// enhancement fetched from /search/suggestions/.

const RECENT_SEARCHES_KEY = 'tophuket.recent-searches';
const MAX_RECENT_SEARCHES = 5;
const SEARCH_DEBOUNCE_MS = 180;

const createEl = (tag, className, text) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
};

const readRecentSearches = () => {
    try {
        const parsed = JSON.parse(window.localStorage.getItem(RECENT_SEARCHES_KEY) || '[]');

        if (!Array.isArray(parsed)) return [];

        return parsed
            .filter((item) => typeof item === 'string' && item.trim() !== '')
            .slice(0, MAX_RECENT_SEARCHES);
    } catch (error) {
        return [];
    }
};

const rememberSearch = (query) => {
    const value = query.trim();

    if (value === '') return;

    try {
        const recent = [
            value,
            ...readRecentSearches().filter((item) => item.toLowerCase() !== value.toLowerCase()),
        ];

        window.localStorage.setItem(RECENT_SEARCHES_KEY, JSON.stringify(recent.slice(0, MAX_RECENT_SEARCHES)));
    } catch (error) {
        // localStorage can be unavailable (private mode); search history is optional.
    }
};

const appendHighlightedText = (target, text, query) => {
    const needle = query.trim().toLowerCase();
    const haystack = text.toLowerCase();
    let cursor = 0;
    let index = needle === '' ? -1 : haystack.indexOf(needle);

    if (index === -1) {
        target.textContent = text;
        return;
    }

    while (index !== -1) {
        if (index > cursor) {
            target.appendChild(document.createTextNode(text.slice(cursor, index)));
        }

        target.appendChild(createEl('mark', 'rounded bg-sand/70 px-0.5 text-brand-900', text.slice(index, index + needle.length)));
        cursor = index + needle.length;
        index = haystack.indexOf(needle, cursor);
    }

    if (cursor < text.length) {
        target.appendChild(document.createTextNode(text.slice(cursor)));
    }
};

export const initSearchAutocomplete = () => {
    document.querySelectorAll('[data-search-autocomplete]').forEach((root) => {
        setupSearchAutocomplete(root);
    });
};

const setupSearchAutocomplete = (root) => {
    const form = root.querySelector('form');
    const input = root.querySelector('[data-search-input]');
    const panel = root.querySelector('[data-search-panel]');
    const status = root.querySelector('[data-search-status]');

    if (!form || !input || !panel) return;

    const endpoint = root.dataset.suggestUrl || '/search/suggestions';
    const cache = new Map();
    const idPrefix = input.id || 'search';
    let entries = [];
    let activeIndex = -1;
    let debounceTimer = null;
    let controller = null;
    let panelOpen = false;
    let optionCounter = 0;

    const setStatus = (message) => {
        if (status) status.textContent = message;
    };

    const openPanel = () => {
        panel.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
        panelOpen = true;
    };

    const closePanel = () => {
        panel.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
        panelOpen = false;
    };

    const resetPanel = () => {
        panel.replaceChildren();
        entries = [];
        activeIndex = -1;
        input.removeAttribute('aria-activedescendant');
    };

    const setActive = (nextIndex) => {
        if (entries.length === 0) {
            activeIndex = -1;
            input.removeAttribute('aria-activedescendant');
            return;
        }

        if (activeIndex >= 0 && entries[activeIndex]) {
            entries[activeIndex].classList.remove('bg-brand-50');
            entries[activeIndex].setAttribute('aria-selected', 'false');
        }

        activeIndex = ((nextIndex % entries.length) + entries.length) % entries.length;

        const active = entries[activeIndex];
        active.classList.add('bg-brand-50');
        active.setAttribute('aria-selected', 'true');
        input.setAttribute('aria-activedescendant', active.id);
        active.scrollIntoView({ block: 'nearest' });
    };

    const runSearch = (query) => {
        const value = query.trim();

        if (value === '') return;

        input.value = value;
        rememberSearch(value);
        closePanel();

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const createOption = (spec) => {
        const isAction = spec.action === 'search';
        const option = createEl(
            isAction ? 'button' : 'a',
            'group flex w-full items-center gap-3 px-4 py-2.5 text-left no-underline transition hover:bg-brand-50 hover:no-underline focus:bg-brand-50 focus:no-underline'
        );

        option.id = `${idPrefix}-option-${optionCounter++}`;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        option.tabIndex = -1;

        if (isAction) {
            option.type = 'button';
        } else {
            option.href = spec.url;
        }

        if (spec.image) {
            const image = createEl('img', 'h-11 w-11 shrink-0 rounded-xl object-cover');
            image.src = spec.image;
            image.alt = '';
            image.loading = 'lazy';
            image.width = 44;
            image.height = 44;
            option.appendChild(image);
        } else {
            const bubble = createEl('span', 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600 transition group-hover:bg-brand-600 group-hover:text-white');
            const icon = createEl('i', `fa-solid ${spec.icon || 'fa-magnifying-glass'} text-sm`);
            icon.setAttribute('aria-hidden', 'true');
            bubble.appendChild(icon);
            option.appendChild(bubble);
        }

        const body = createEl('span', 'min-w-0 flex-1');
        const title = createEl('span', 'block truncate font-card text-[15px] font-medium text-brand-900');
        appendHighlightedText(title, spec.title, spec.highlight || '');
        body.appendChild(title);

        if (spec.subtitle) {
            body.appendChild(createEl('span', 'mt-0.5 block truncate text-[13px] text-slate-500', spec.subtitle));
        }

        option.appendChild(body);

        const arrow = createEl('i', 'fa-solid fa-arrow-right shrink-0 text-[10px] text-slate-300 transition group-hover:text-accent');
        arrow.setAttribute('aria-hidden', 'true');
        option.appendChild(arrow);

        option.addEventListener('click', (event) => {
            if (isAction) {
                event.preventDefault();
                runSearch(spec.query || '');
            } else {
                closePanel();
            }
        });

        entries.push(option);

        return option;
    };

    const renderGroup = (label, icon, specs, options = {}) => {
        const group = createEl('div', 'py-1');
        const labelId = `${idPrefix}-group-${optionCounter++}`;
        group.setAttribute('role', 'group');
        group.setAttribute('aria-labelledby', labelId);

        const header = createEl('div', 'flex items-center justify-between gap-3 px-4 pb-1 pt-2');
        const heading = createEl('span', 'inline-flex items-center gap-2 font-ui text-[11px] font-semibold uppercase tracking-wider text-brand-600');
        heading.id = labelId;

        const headingIcon = createEl('i', `fa-solid ${icon || 'fa-magnifying-glass'} text-[11px]`);
        headingIcon.setAttribute('aria-hidden', 'true');
        heading.appendChild(headingIcon);
        heading.appendChild(document.createTextNode(label));
        header.appendChild(heading);

        if (options.url) {
            const link = createEl('a', 'shrink-0 font-ui text-[11px] font-semibold text-accent transition hover:text-accent-dark hover:underline', options.urlLabel || 'See all');
            link.href = options.url;
            link.tabIndex = -1;
            header.appendChild(link);
        }

        group.appendChild(header);
        specs.forEach((spec) => group.appendChild(createOption(spec)));
        panel.appendChild(group);
    };

    const renderMessage = (message, icon = 'fa-magnifying-glass') => {
        resetPanel();
        openPanel();

        const wrapper = createEl('div', 'flex flex-col items-center gap-2 px-4 py-6 text-center');
        const iconEl = createEl('i', `fa-solid ${icon} text-lg text-brand-300`);
        iconEl.setAttribute('aria-hidden', 'true');
        wrapper.appendChild(iconEl);
        wrapper.appendChild(createEl('p', 'font-ui text-sm text-slate-500', message));
        panel.appendChild(wrapper);
        setStatus(message);
    };

    const renderResults = (query, data) => {
        resetPanel();
        openPanel();

        const groups = Array.isArray(data.groups) ? data.groups : [];

        if (groups.length === 0) {
            renderMessage(`No quick matches for “${query}” — press Enter to search.`);
            return;
        }

        groups.forEach((group) => {
            renderGroup(
                group.label,
                group.icon,
                group.items.map((item) => ({
                    title: item.title,
                    subtitle: item.subtitle,
                    url: item.url,
                    image: item.image,
                    icon: group.icon,
                    highlight: query,
                })),
                {
                    url: group.url,
                    urlLabel: group.total > group.items.length ? `See all ${group.total}` : 'View all',
                }
            );
        });

        const footer = createEl('div', 'mt-1 border-t border-slate-100 pt-1');
        footer.appendChild(createOption({
            title: `See all ${data.total} result${data.total === 1 ? '' : 's'} for “${query}”`,
            subtitle: 'Open the full search results page',
            url: data.all_url || `/?s=${encodeURIComponent(query)}`,
            icon: 'fa-magnifying-glass',
        }));
        panel.appendChild(footer);

        setStatus(`${data.total} result${data.total === 1 ? '' : 's'} found. Use the arrow keys to browse categories.`);
    };


    const renderIdle = (data) => {
        resetPanel();
        openPanel();

        const recent = readRecentSearches();

        if (recent.length > 0) {
            renderGroup('Recent searches', 'fa-clock-rotate-left', recent.map((query) => ({
                title: query,
                subtitle: 'Search again',
                action: 'search',
                query,
                icon: 'fa-clock-rotate-left',
            })));
        }

        const popular = Array.isArray(data.popular) ? data.popular : [];

        if (popular.length > 0) {
            renderGroup('Popular searches', 'fa-arrow-trend-up', popular.map((item) => ({
                title: item.label,
                subtitle: 'Popular on ToPhuket',
                action: 'search',
                query: item.query,
                icon: item.icon,
            })));
        }

        if (entries.length === 0) {
            renderMessage('Start typing to search Phuket.');
            return;
        }

        setStatus('Showing recent and popular searches.');
    };

    const loadSuggestions = async (rawQuery) => {
        const query = rawQuery.trim();

        if (cache.has(query)) {
            if (query === '') renderIdle(cache.get(query));
            else renderResults(query, cache.get(query));
            return;
        }

        if (controller) controller.abort();

        controller = new AbortController();
        const ownController = controller;

        const loadingTimer = window.setTimeout(() => {
            if (!ownController.signal.aborted && input.value.trim() === query) {
                renderMessage(query === '' ? 'Loading popular searches…' : 'Searching…', 'fa-spinner fa-spin');
            }
        }, 120);

        try {
            const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: ownController.signal,
            });

            if (!response.ok) {
                throw new Error(`Search suggestions failed with ${response.status}`);
            }

            const data = await response.json();
            cache.set(query, data);

            if (input.value.trim() !== query) return;

            if (query === '') renderIdle(data);
            else renderResults(query, data);
        } catch (error) {
            if (error.name === 'AbortError') return;

            if (input.value.trim() === query) {
                renderMessage('Suggestions are unavailable right now — press Enter to search.', 'fa-triangle-exclamation');
            }
        } finally {
            window.clearTimeout(loadingTimer);
        }
    };

    const showForQuery = (query) => {
        if (cache.has(query)) {
            if (query === '') renderIdle(cache.get(query));
            else renderResults(query, cache.get(query));
        } else {
            loadSuggestions(query);
        }
    };

    input.addEventListener('focus', () => {
        if (input.value.trim() === '' && cache.has('')) {
            renderIdle(cache.get(''));
            return;
        }

        showForQuery(input.value.trim());
    });

    input.addEventListener('input', () => {
        const query = input.value.trim();
        window.clearTimeout(debounceTimer);

        if (query === '') {
            if (controller) controller.abort();
            showForQuery('');
            return;
        }

        debounceTimer = window.setTimeout(() => loadSuggestions(query), SEARCH_DEBOUNCE_MS);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (!panelOpen) {
                showForQuery(input.value.trim());
                return;
            }

            if (entries.length === 0) return;

            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActive(activeIndex === -1 ? (step === 1 ? 0 : entries.length - 1) : activeIndex + step);
        } else if (event.key === 'Enter') {
            if (panelOpen && activeIndex >= 0 && entries[activeIndex]) {
                event.preventDefault();
                entries[activeIndex].click();
            }
        } else if (event.key === 'Escape') {
            if (panelOpen) {
                event.preventDefault();
                closePanel();
            }
        } else if (event.key === 'Tab') {
            closePanel();
        }
    });

    panel.addEventListener('mouseover', (event) => {
        const option = event.target.closest('[role="option"]');

        if (!option) return;

        const index = entries.indexOf(option);

        if (index !== -1 && index !== activeIndex) setActive(index);
    });

    // Keep focus in the input while interacting with the panel so clicks land
    // before any blur handler can hide it.
    panel.addEventListener('mousedown', (event) => event.preventDefault());

    form.addEventListener('submit', () => {
        rememberSearch(input.value);
        closePanel();
    });

    document.addEventListener('pointerdown', (event) => {
        if (panelOpen && !root.contains(event.target)) closePanel();
    });

    root.addEventListener('focusout', (event) => {
        if (!root.contains(event.relatedTarget)) closePanel();
    });
};

