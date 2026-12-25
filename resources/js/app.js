// ToPhuket front-end interactions: mobile menu, mega navigation, table of
// contents builder, auto-submitting filter forms, search autocomplete, the
// homepage month switcher and lazy-loaded AdSense units.

import { initAds } from './ads';
import { initMaps } from './map';
import { initMonthTabs } from './month-tabs';
import { initNavigation } from './navigation';
import { initSearchAutocomplete } from './search-autocomplete';

document.addEventListener('DOMContentLoaded', () => {
    // Primary navigation: mobile drawer and desktop mega menus.
    initNavigation();

    // AdSense units load as they approach the viewport.
    initAds();

    // "Phuket by Month" switcher on the homepage.
    initMonthTabs();

    // Build Table of Contents widgets from the page headings.
    document.querySelectorAll('[data-toc]').forEach((toc) => {
        const list = toc.querySelector('.toc-list');
        if (!list) return;

        const sourceSelector = toc.getAttribute('data-toc-source');
        let root = sourceSelector ? document.querySelector(sourceSelector) : null;

        if (!root) {
            root = document.querySelector('[data-entry-body]') || document.querySelector('.entry-content') || document.body;
        }

        const headings = Array.from(root.querySelectorAll('h2, h3')).filter((heading) => {
            return !heading.closest('.toc') && !heading.closest('.faq-section') && !heading.closest('.faq-item') && !heading.closest('[data-toc]');
        });

        if (headings.length === 0) {
            toc.style.display = 'none';
            return;
        }

        headings.forEach((heading, index) => {
            if (!heading.id) {
                heading.id = 'toc-' + (index + 1) + '-' + heading.textContent
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '')
                    .slice(0, 60);
            }

            const item = document.createElement('li');
            if (heading.tagName === 'H3') item.classList.add('toc-h3');

            const link = document.createElement('a');
            link.href = '#' + heading.id;
            link.textContent = heading.textContent.trim();
            item.appendChild(link);
            list.appendChild(item);
        });
    });

    // Filter forms submit automatically when a select changes.
    document.querySelectorAll('form[data-auto-submit]').forEach((form) => {
        form.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => form.requestSubmit());
        });
    });

    // Categorised search autocomplete for every search box on the page.
    initSearchAutocomplete();

    // Interactive maps rendered by the <x-map> component.
    initMaps();

    // Star rating picker: highlight every star up to the selected/hovered one.
    document.querySelectorAll('[data-star-rating]').forEach((group) => {
        const inputs = Array.from(group.querySelectorAll('input[type="radio"]'));
        const stars = Array.from(group.querySelectorAll('[data-star-value]'));
        const label = group.querySelector('[data-rating-label]');
        let ratingLabels = {};

        try {
            ratingLabels = JSON.parse(group.getAttribute('data-rating-labels') || '{}');
        } catch (error) {
            ratingLabels = {};
        }

        const apply = (value) => {
            stars.forEach((star) => {
                star.classList.toggle('is-active', Number(star.getAttribute('data-star-value')) <= value);
            });
        };

        const setLabel = (value, withWord = false) => {
            if (!label) return;
            if (value > 0) {
                label.textContent = value + ' / 5' + (withWord && ratingLabels[value] ? ' · ' + ratingLabels[value] : '');
            } else {
                label.textContent = 'Tap a star to rate';
            }
        };

        const checkedValue = () => {
            const checked = inputs.find((input) => input.checked);
            return checked ? Number(checked.value) : 0;
        };

        inputs.forEach((input) => {
            input.addEventListener('change', () => {
                apply(Number(input.value));
                setLabel(Number(input.value), true);
            });

            const labelEl = input.closest('label');
            if (labelEl) {
                labelEl.addEventListener('mouseenter', () => apply(Number(input.value)));
                labelEl.addEventListener('mouseleave', () => apply(checkedValue()));
            }
        });
    });

    // Print buttons on trip plans and shared trips.
    document.querySelectorAll('[data-print]').forEach((button) => {
        button.addEventListener('click', () => window.print());
    });

    // Copy-to-clipboard buttons (share links).
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            const text = button.getAttribute('data-copy');
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
                const original = button.innerHTML;
                button.textContent = 'Copied!';
                window.setTimeout(() => {
                    button.innerHTML = original;
                }, 1800);
            } catch (error) {
                window.prompt('Copy this link:', text);
            }
        });
    });
});
