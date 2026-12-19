// Month switcher for the "Phuket by Month" homepage section. Follows the ARIA
// tabs pattern with roving tabindex and arrow-key navigation. The active month
// is rendered server-side, so the section also works without JavaScript.

export function initMonthTabs() {
    document.querySelectorAll('[data-month-tabs]').forEach((root) => {
        const tabs = Array.from(root.querySelectorAll('[data-month-tab]'));
        const panels = Array.from(root.querySelectorAll('[data-month-panel]'));

        if (tabs.length === 0 || panels.length === 0) return;

        const select = (month, { focus = false } = {}) => {
            tabs.forEach((tab) => {
                const selected = tab.dataset.monthTab === month;

                tab.setAttribute('aria-selected', selected ? 'true' : 'false');
                tab.tabIndex = selected ? 0 : -1;

                if (selected && focus) tab.focus();
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.monthPanel !== month;
            });
        };

        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => select(tab.dataset.monthTab));

            tab.addEventListener('keydown', (event) => {
                let next = null;

                if (event.key === 'ArrowRight') next = tabs[(index + 1) % tabs.length];
                if (event.key === 'ArrowLeft') next = tabs[(index - 1 + tabs.length) % tabs.length];
                if (event.key === 'Home') next = tabs[0];
                if (event.key === 'End') next = tabs[tabs.length - 1];

                if (!next) return;

                event.preventDefault();
                select(next.dataset.monthTab, { focus: true });
            });
        });
    });
}
