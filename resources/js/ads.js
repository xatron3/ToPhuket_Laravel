// AdSense units: each <ins class="adsbygoogle"> is requested only when it
// approaches the viewport (keeps offscreen ads from slowing the page), and
// slots Google reports as unfilled are hidden so they leave no blank box.

export function initAds() {
    const units = Array.from(document.querySelectorAll('[data-ad-wrapper] ins.adsbygoogle'));

    if (units.length === 0) {
        return;
    }

    const request = (unit) => {
        if (unit.dataset.adRequested === '1') {
            return;
        }

        unit.dataset.adRequested = '1';

        try {
            (window.adsbygoogle = window.adsbygoogle || []).push({});
        } catch (error) {
            // Ad blocker or blocked third-party script — leave the slot empty.
        }
    };

    const watchStatus = (unit) => {
        const wrapper = unit.closest('[data-ad-wrapper]');

        if (!wrapper || typeof MutationObserver === 'undefined') {
            return;
        }

        const sync = () => {
            if (unit.getAttribute('data-ad-status') === 'unfilled') {
                wrapper.hidden = true;
                wrapper.style.display = 'none';
            }
        };

        new MutationObserver(sync).observe(unit, {
            attributes: true,
            attributeFilter: ['data-ad-status'],
        });

        sync();
    };

    units.forEach(watchStatus);

    if (typeof IntersectionObserver === 'undefined') {
        units.forEach(request);
        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) {
                return;
            }

            observer.unobserve(entry.target);
            request(entry.target);
        });
    }, { rootMargin: '300px 0px' });

    units.forEach((unit) => observer.observe(unit));
}
