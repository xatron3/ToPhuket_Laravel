// Leaflet maps for the content detail pages and the homepage place explorer.
// Map data is rendered by the <x-map> Blade component as JSON on the container.

const DEFAULT_CENTER = [7.9519, 98.3381];
const TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
const FILTER_ACTIVE_CLASSES = ['border-accent', 'bg-accent', 'text-white'];
const FILTER_INACTIVE_CLASSES = ['border-slate-200', 'bg-white', 'text-brand-800', 'hover:border-brand-300', 'hover:bg-brand-50'];
// Island tours (Phi Phi, Similan, James Bond Island...) are plotted too, but
// fitting to them would zoom the main view out across the Andaman Sea.
const ISLAND_BOUNDS = {
    minLat: 7.7,
    maxLat: 8.3,
    minLng: 98.2,
    maxLng: 98.5,
};

export function initMaps() {
    const elements = Array.from(document.querySelectorAll('[data-map]'));

    if (elements.length === 0) {
        return;
    }

    if (typeof window.L === 'undefined') {
        elements.forEach((element) => {
            const placeholder = element.querySelector('p');
            if (placeholder) placeholder.textContent = 'The map could not be loaded right now.';
        });
        return;
    }

    elements.forEach(setupMap);
}

function readConfig(element) {
    try {
        return JSON.parse(element.dataset.mapConfig || '{}');
    } catch {
        return {};
    }
}

function buildPopup(marker) {
    const wrap = document.createElement('div');
    wrap.className = 'tophuket-map-popup';

    if (marker.typeLabel) {
        const type = document.createElement('p');
        type.className = 'tophuket-map-popup-type';
        type.textContent = marker.typeLabel;
        wrap.appendChild(type);
    }

    const title = document.createElement('p');
    title.className = 'tophuket-map-popup-title';
    title.textContent = marker.title || '';
    wrap.appendChild(title);

    if (marker.summary) {
        const summary = document.createElement('p');
        summary.className = 'tophuket-map-popup-summary';
        summary.textContent = marker.summary;
        wrap.appendChild(summary);
    }

    if (marker.url) {
        const link = document.createElement('a');
        link.className = 'tophuket-map-popup-link';
        link.href = marker.url;
        link.textContent = 'View details';

        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-arrow-right';
        icon.setAttribute('aria-hidden', 'true');
        link.appendChild(icon);

        wrap.appendChild(link);
    }

    return wrap;
}

function setupMap(element) {
    const config = readConfig(element);
    const markers = Array.isArray(config.markers) ? config.markers : [];

    if (markers.length === 0) {
        const placeholder = element.querySelector('p');
        if (placeholder) placeholder.textContent = 'No places to show on the map.';
        return;
    }

    element.innerHTML = '';

    const center = Array.isArray(config.center) && config.center.length === 2 ? config.center : DEFAULT_CENTER;
    const map = window.L.map(element, {
        center,
        zoom: Number(config.zoom) || 11,
        scrollWheelZoom: false,
    });

    window.L.tileLayer(TILE_URL, {
        maxZoom: 19,
        attribution: TILE_ATTRIBUTION,
    }).addTo(map);

    // Only steal the scroll wheel when the map has keyboard focus.
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());

    const layers = {};
    const allMarkers = [];
    // On single pages the marker for the page itself stays visible while the
    // category filters toggle the surrounding places.
    const primaryMarkers = new Set();

    markers.forEach((marker) => {
        const lat = Number(marker.lat);
        const lng = Number(marker.lng);

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        const type = String(marker.type || 'place').replace(/[^a-z0-9-]/gi, '') || 'place';
        const icon = String(marker.icon || 'fa-location-dot').replace(/[^a-z0-9-]/gi, '') || 'fa-location-dot';

        const pin = window.L.marker([lat, lng], {
            icon: window.L.divIcon({
                className: 'tophuket-map-marker',
                html: `<span class="tophuket-map-pin tophuket-map-pin--${type}"><i class="fa-solid ${icon}" aria-hidden="true"></i></span>`,
                iconSize: [32, 32],
                iconAnchor: [16, 32],
                popupAnchor: [0, -30],
            }),
            title: marker.title || '',
            keyboard: true,
            riseOnHover: true,
        });

        pin.bindPopup(buildPopup(marker));

        if (marker.primary) {
            primaryMarkers.add(pin);
        }

        layers[type] = layers[type] || [];
        layers[type].push(pin);
        allMarkers.push(pin);
    });

    if (allMarkers.length === 0) {
        return;
    }

    const fitOnFilter = config.fitOnFilter === undefined ? Boolean(config.fit) : Boolean(config.fitOnFilter);

    const fitToMarkers = (pins) => {
        const onIsland = pins.filter((pin) => {
            const { lat, lng } = pin.getLatLng();

            return lat >= ISLAND_BOUNDS.minLat
                && lat <= ISLAND_BOUNDS.maxLat
                && lng >= ISLAND_BOUNDS.minLng
                && lng <= ISLAND_BOUNDS.maxLng;
        });
        const focus = onIsland.length > 0 ? onIsland : pins;

        if (focus.length === 1) {
            map.setView(focus[0].getLatLng(), 15);
        } else {
            map.fitBounds(window.L.featureGroup(focus).getBounds(), {
                padding: [28, 28],
                maxZoom: 15,
            });
        }
    };

    const applyFilter = (key, options = {}) => {
        map.closePopup();

        const shouldFit = options.fit === undefined ? fitOnFilter : Boolean(options.fit);
        const visible = [];

        Object.entries(layers).forEach(([type, group]) => {
            const show = key === 'all' || key === type;

            group.forEach((pin) => {
                if (show || primaryMarkers.has(pin)) {
                    pin.addTo(map);
                    visible.push(pin);
                } else {
                    pin.remove();
                }
            });
        });

        if (shouldFit && visible.length > 0) {
            fitToMarkers(visible);
        }
    };

    if (config.filter) {
        const scope = element.closest('[data-map-scope]');
        const buttons = scope ? Array.from(scope.querySelectorAll('[data-map-filter]')) : [];
        const countElement = scope ? scope.querySelector('[data-map-count]') : null;

        const setButtonState = (button, active) => {
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            button.classList.remove(...(active ? FILTER_INACTIVE_CLASSES : FILTER_ACTIVE_CLASSES));
            button.classList.add(...(active ? FILTER_ACTIVE_CLASSES : FILTER_INACTIVE_CLASSES));
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const key = button.dataset.mapFilter || 'all';

                buttons.forEach((other) => setButtonState(other, other === button));
                applyFilter(key);

                if (countElement) {
                    const label = button.dataset.mapLabel || 'places';
                    const shown = key === 'all' ? allMarkers.length : (layers[key] || []).length;
                    countElement.textContent = `Showing ${shown} ${label}`;
                }
            });
        });
    }

    if (config.fit) {
        applyFilter('all', { fit: true });
    } else {
        allMarkers.forEach((pin) => pin.addTo(map));
    }

    if (config.openPopup) {
        const popupPin = allMarkers.find((pin) => primaryMarkers.has(pin))
            || (allMarkers.length === 1 ? allMarkers[0] : null);

        if (popupPin) {
            popupPin.openPopup();
        }
    }
}
