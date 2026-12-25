// ToPhuket maps for the content detail pages and the homepage place explorer.
// Map data is rendered by the <x-map> Blade component as JSON on the container.
//
// Rendering: MapLibre GL JS is loaded on demand (only on pages with a map) and
// draws the free OpenFreeMap vector basemap with English place names, while
// Esri raster tiles provide the satellite style. Interaction uses MapLibre's
// cooperative gestures: the page keeps scrolling normally, Ctrl/⌘ + scroll
// zooms the map on desktop and two fingers pan it on touch screens, with a
// short hint explaining the gesture when it is attempted.

const DEFAULT_CENTER = [7.9519, 98.3381];
const MAX_ZOOM = 19;
const HINT_DURATION = 2600;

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

// Free, keyless vector tiles. The style ships bilingual labels, so every text
// layer is rewritten to prefer the English name (see translateStyleToEnglish).
const VECTOR_STYLE_URL = 'https://tiles.openfreemap.org/styles/liberty';
const ESRI_BASE_URL = 'https://server.arcgisonline.com/ArcGIS/rest/services/';

// Satellite keeps the Esri imagery and adds the matching place labels as a
// transparent raster overlay.
const SATELLITE_SOURCES = {
    'esri-imagery': {
        type: 'raster',
        tiles: [`${ESRI_BASE_URL}World_Imagery/MapServer/tile/{z}/{y}/{x}`],
        tileSize: 256,
        maxzoom: MAX_ZOOM,
    },
    'esri-labels': {
        type: 'raster',
        tiles: [`${ESRI_BASE_URL}Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}`],
        tileSize: 256,
        maxzoom: MAX_ZOOM,
    },
};

const SATELLITE_LAYERS = [
    { id: 'tophuket-satellite-imagery', type: 'raster', source: 'esri-imagery', layout: { visibility: 'none' } },
    { id: 'tophuket-satellite-labels', type: 'raster', source: 'esri-labels', layout: { visibility: 'none' } },
];

const BASEMAPS = {
    map: { label: 'Map', icon: 'fa-map' },
    satellite: { label: 'Satellite', icon: 'fa-satellite' },
};

// Short label on the pill, full credit list inside the expandable panel so the
// long provider lists stay one tap away instead of covering the map.
const CREDITS = {
    map: {
        short: '© OpenStreetMap',
        full: 'OpenFreeMap &copy; OpenMapTiles &middot; Data from <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
    },
    satellite: {
        short: '© Esri',
        full: 'Imagery &copy; <a href="https://www.esri.com/" target="_blank" rel="noopener">Esri</a>, Vantor, Earthstar Geographics, and the GIS User Community<br>Labels &copy; Esri, HERE, Garmin, &copy; OpenStreetMap contributors, and the GIS User Community',
    },
    fallback: {
        short: '© Esri',
        full: 'Tiles &copy; <a href="https://www.esri.com/" target="_blank" rel="noopener">Esri</a> &mdash; Sources: Esri, HERE, Garmin, USGS, Intermap, INCREMENT P, NRCan, Esri Japan, METI, Esri China (Hong Kong), Esri Korea, Esri (Thailand), NGCC, &copy; OpenStreetMap contributors, and the GIS User Community',
    },
};

const APPLE_DEVICE = /Mac|iPhone|iPad|iPod/.test(navigator.userAgent || '');
const WHEEL_HINT = APPLE_DEVICE ? 'Hold ⌘ and scroll to zoom the map' : 'Hold Ctrl and scroll to zoom the map';
const TOUCH_HINT = 'Use two fingers to move the map';

let maplibrePromise = null;
let vectorStylePromise = null;

export async function initMaps() {
    const elements = Array.from(document.querySelectorAll('[data-map]'));

    if (elements.length === 0) {
        return;
    }

    try {
        const maplibregl = await loadMaplibre();

        if (!maplibregl) {
            showFailure(elements);
            return;
        }

        const style = await loadVectorStyle();

        elements.forEach((element) => setupMap(maplibregl, element, style));
    } catch {
        showFailure(elements);
    }
}

function showFailure(elements) {
    elements.forEach((element) => {
        const placeholder = element.querySelector('p');
        if (placeholder) placeholder.textContent = 'The map could not be loaded right now.';
    });
}

function loadMaplibre() {
    if (!maplibrePromise) {
        maplibrePromise = Promise.all([
            import('maplibre-gl'),
            import('maplibre-gl/dist/maplibre-gl.css'),
        ]).then(([module]) => {
            const maplibregl = module.default || module;

            // No WebGL support: fall back to the placeholder message.
            return typeof maplibregl.supported === 'function' && !maplibregl.supported() ? null : maplibregl;
        }).catch(() => null);
    }

    return maplibrePromise;
}

function loadVectorStyle() {
    if (!vectorStylePromise) {
        vectorStylePromise = fetch(VECTOR_STYLE_URL)
            .then((response) => {
                if (!response.ok) throw new Error('OpenFreeMap style request failed');

                return response.json();
            })
            .then(translateStyleToEnglish)
            .catch(fallbackStyle);
    }

    return vectorStylePromise;
}

/**
 * Rewrites every text layer of the OpenFreeMap style so labels use the English
 * name when OpenStreetMap has one, falling back to the romanised and then the
 * local name.
 */
function translateStyleToEnglish(style) {
    const englishName = ['coalesce', ['get', 'name:en'], ['get', 'name:latin'], ['get', 'name']];

    (style.layers || []).forEach((layer) => {
        if (layer.layout && layer.layout['text-field']) {
            layer.layout['text-field'] = englishName;
        }
    });

    return style;
}

/**
 * Raster fallback used when the vector style cannot be fetched, so the map
 * still works (with Esri's street tiles) instead of going blank.
 */
function fallbackStyle() {
    return {
        version: 8,
        sources: {
            'esri-street': {
                type: 'raster',
                tiles: [`${ESRI_BASE_URL}World_Street_Map/MapServer/tile/{z}/{y}/{x}`],
                tileSize: 256,
                maxzoom: MAX_ZOOM,
            },
        },
        layers: [
            { id: 'tophuket-background', type: 'background', paint: { 'background-color': '#eef8fb' } },
            { id: 'tophuket-street', type: 'raster', source: 'esri-street' },
        ],
    };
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

    if (marker.image) {
        const media = document.createElement('div');
        media.className = 'tophuket-map-popup-media';

        const photo = document.createElement('img');
        photo.src = marker.image;
        photo.alt = '';
        photo.loading = 'lazy';
        photo.decoding = 'async';
        media.appendChild(photo);
        wrap.appendChild(media);
    }

    const body = document.createElement('div');
    body.className = 'tophuket-map-popup-body';

    if (marker.typeLabel) {
        const typeKey = String(marker.type || 'place').replace(/[^a-z0-9-]/gi, '') || 'place';

        const type = document.createElement('span');
        type.className = `tophuket-map-popup-type tophuket-map-popup-type--${typeKey}`;
        type.textContent = marker.typeLabel;
        body.appendChild(type);
    }

    const title = document.createElement('div');
    title.className = 'tophuket-map-popup-title';
    title.textContent = marker.title || '';
    body.appendChild(title);

    if (marker.summary) {
        const summary = document.createElement('div');
        summary.className = 'tophuket-map-popup-summary';
        summary.textContent = marker.summary;
        body.appendChild(summary);
    }

    if (marker.url) {
        const link = document.createElement('a');
        link.className = 'tophuket-map-popup-link';
        link.href = marker.url;

        const label = document.createElement('span');
        label.textContent = 'View details';
        link.appendChild(label);

        const icon = document.createElement('i');
        icon.className = 'fa-solid fa-arrow-right';
        icon.setAttribute('aria-hidden', 'true');
        link.appendChild(icon);

        body.appendChild(link);
    }

    wrap.appendChild(body);

    return wrap;
}

function createHint(container) {
    const element = document.createElement('div');
    element.className = 'tophuket-map-hint';
    element.setAttribute('role', 'status');

    const icon = document.createElement('i');
    icon.className = 'fa-solid fa-hand-pointer';
    icon.setAttribute('aria-hidden', 'true');

    const label = document.createElement('span');

    element.append(icon, label);
    container.appendChild(element);

    let hideTimer = null;

    return {
        show(message) {
            if (label.textContent !== message) {
                label.textContent = message;
            }

            element.classList.add('is-visible');
            window.clearTimeout(hideTimer);
            hideTimer = window.setTimeout(() => element.classList.remove('is-visible'), HINT_DURATION);
        },
    };
}

function bindHintTriggers(element, hint) {
    const onOverlay = (target) => target instanceof Element
        && Boolean(target.closest('.maplibregl-ctrl, .maplibregl-popup'));

    // MapLibre's cooperative gestures block the zoom/pan itself; these
    // listeners only explain the gesture to the visitor.
    element.addEventListener('wheel', (event) => {
        if (onOverlay(event.target) || event.ctrlKey || event.metaKey) {
            return;
        }

        hint.show(WHEEL_HINT);
    }, { passive: true });

    element.addEventListener('touchstart', (event) => {
        if (onOverlay(event.target) || event.touches.length !== 1) {
            return;
        }

        hint.show(TOUCH_HINT);
    }, { passive: true });
}


/**
 * MapLibre control with the "Map / Satellite" switch (top right corner).
 */
function createBasemapSwitchControl(initialKey, onChange) {
    let currentKey = initialKey;
    const buttons = {};

    return {
        onAdd() {
            const container = document.createElement('div');
            // MapLibre only adds `maplibregl-ctrl` to its own built-in controls,
            // and that class is what enables pointer events and the corner margins.
            container.className = 'maplibregl-ctrl tophuket-map-switch';
            container.setAttribute('role', 'group');
            container.setAttribute('aria-label', 'Map style');

            Object.entries(BASEMAPS).forEach(([key, basemap]) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'tophuket-map-switch-button';
                button.setAttribute('aria-pressed', key === currentKey ? 'true' : 'false');
                button.classList.toggle('is-active', key === currentKey);

                const icon = document.createElement('i');
                icon.className = `fa-solid ${basemap.icon}`;
                icon.setAttribute('aria-hidden', 'true');

                const label = document.createElement('span');
                label.textContent = basemap.label;

                button.append(icon, label);

                button.addEventListener('click', () => {
                    currentKey = key;

                    Object.entries(buttons).forEach(([buttonKey, other]) => {
                        const active = buttonKey === key;
                        other.classList.toggle('is-active', active);
                        other.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });

                    onChange(key);
                });

                buttons[key] = button;
                container.appendChild(button);
            });

            return container;
        },
        onRemove() {},
    };
}

/**
 * Compact attribution: a small credit pill that opens the full provider list
 * on click, so the long Esri/OSM credit lines no longer cover the map.
 */
function createAttributionControl() {
    let container;
    let button;
    let label;
    let panel;
    let isOpen = false;

    const setOpen = (open) => {
        isOpen = open;

        if (!container) return;

        container.classList.toggle('is-open', open);
        panel.hidden = !open;
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    const close = () => setOpen(false);

    const onKeyDown = (event) => {
        if (event.key === 'Escape') close();
    };

    return {
        onAdd(map) {
            container = document.createElement('div');
            container.className = 'maplibregl-ctrl tophuket-map-attribution';

            panel = document.createElement('div');
            panel.className = 'tophuket-map-attribution-panel';
            panel.id = `tophuket-map-credits-${Math.random().toString(36).slice(2, 8)}`;
            panel.hidden = true;

            button = document.createElement('button');
            button.type = 'button';
            button.className = 'tophuket-map-attribution-toggle';
            button.setAttribute('aria-expanded', 'false');
            button.setAttribute('aria-controls', panel.id);

            const icon = document.createElement('i');
            icon.className = 'fa-solid fa-circle-info';
            icon.setAttribute('aria-hidden', 'true');

            label = document.createElement('span');
            button.append(icon, label);

            button.addEventListener('click', (event) => {
                event.stopPropagation();
                setOpen(!isOpen);
            });

            panel.addEventListener('click', (event) => event.stopPropagation());

            document.addEventListener('keydown', onKeyDown);
            map.on('click', close);

            container.append(panel, button);

            return container;
        },
        onRemove() {
            document.removeEventListener('keydown', onKeyDown);
        },
        setCredits(credits) {
            if (label) label.textContent = credits.short;
            if (panel) panel.innerHTML = credits.full;
        },
    };
}

/**
 * MapLibre popups stay anchored to their marker; nudge the map so the card is
 * never cut off and never sits underneath the top controls.
 */
function panPopupIntoView(map, popup) {
    const element = popup.getElement();

    if (!element) return;

    // left 56 keeps the card clear of the zoom buttons in the top-left corner.
    const padding = { top: 56, right: 20, bottom: 20, left: 56 };
    const mapRect = map.getContainer().getBoundingClientRect();
    const rect = element.getBoundingClientRect();

    let dx = 0;
    let dy = 0;

    if (rect.top < mapRect.top + padding.top) {
        dy = mapRect.top + padding.top - rect.top;
    } else if (rect.bottom > mapRect.bottom - padding.bottom) {
        // Never lift the card so far that it slides under the top controls.
        const roomAbove = rect.top - (mapRect.top + padding.top);
        dy = -Math.min(rect.bottom - (mapRect.bottom - padding.bottom), Math.max(0, roomAbove));
    }

    if (rect.left < mapRect.left + padding.left) {
        dx = mapRect.left + padding.left - rect.left;
    } else if (rect.right > mapRect.right - padding.right) {
        const roomBeside = rect.left - (mapRect.left + padding.left);
        dx = -Math.min(rect.right - (mapRect.right - padding.right), Math.max(0, roomBeside));
    }

    if (dx !== 0 || dy !== 0) {
        map.panBy([-dx, -dy], { duration: 300 });
    }
}


function composeStyle(baseStyle) {
    const style = JSON.parse(JSON.stringify(baseStyle));

    style.sources = Object.assign({}, style.sources, SATELLITE_SOURCES);
    style.layers = [
        ...(style.layers || []),
        ...SATELLITE_LAYERS.map((layer) => ({ ...layer, layout: { ...layer.layout } })),
    ];

    return style;
}

function setupMap(maplibregl, element, baseStyle) {
    const config = readConfig(element);
    const markers = Array.isArray(config.markers) ? config.markers : [];

    if (markers.length === 0) {
        const placeholder = element.querySelector('p');
        if (placeholder) placeholder.textContent = 'No places to show on the map.';
        return;
    }

    const usedFallback = Boolean(baseStyle.sources && baseStyle.sources['esri-street']);
    const style = composeStyle(baseStyle);
    const satelliteIds = new Set(SATELLITE_LAYERS.map((layer) => layer.id));
    const baseLayerIds = style.layers
        .filter((layer) => layer.type !== 'background' && !satelliteIds.has(layer.id))
        .map((layer) => layer.id);

    const center = Array.isArray(config.center) && config.center.length === 2
        ? [Number(config.center[1]), Number(config.center[0])]
        : [DEFAULT_CENTER[1], DEFAULT_CENTER[0]];

    element.innerHTML = '';

    let map;

    try {
        map = new maplibregl.Map({
            container: element,
            style,
            center,
            zoom: Number(config.zoom) || 11,
            maxZoom: MAX_ZOOM,
            // Cooperative gestures: the map never traps the page scroll. Wheel
            // zoom needs Ctrl/⌘ on desktop and panning needs two fingers on
            // touch screens.
            cooperativeGestures: true,
            dragRotate: false,
            pitchWithRotate: false,
            touchPitch: false,
            attributionControl: false,
        });
    } catch {
        showMapFailure(element);
        return;
    }

    map.addControl(new maplibregl.NavigationControl({ showCompass: false, visualizePitch: false }), 'top-left');

    const attribution = createAttributionControl();
    map.addControl(attribution, 'bottom-right');

    let currentBasemap = 'map';
    let styleReady = false;

    const applyBasemap = (key) => {
        currentBasemap = key;
        attribution.setCredits(key === 'satellite' ? CREDITS.satellite : (usedFallback ? CREDITS.fallback : CREDITS.map));

        if (!styleReady) {
            return;
        }

        const satellite = key === 'satellite';

        baseLayerIds.forEach((id) => {
            if (map.getLayer(id)) {
                map.setLayoutProperty(id, 'visibility', satellite ? 'none' : 'visible');
            }
        });

        SATELLITE_LAYERS.forEach((layer) => {
            if (map.getLayer(layer.id)) {
                map.setLayoutProperty(layer.id, 'visibility', satellite ? 'visible' : 'none');
            }
        });
    };

    map.on('load', () => {
        styleReady = true;
        applyBasemap(currentBasemap);
    });

    map.addControl(createBasemapSwitchControl(currentBasemap, applyBasemap), 'top-right');
    applyBasemap(currentBasemap);

    const hint = createHint(map.getContainer());
    bindHintTriggers(element, hint);

    // Narrow maps get a narrower card so it clears the corner controls and
    // still fits vertically above the pin.
    const mapWidth = map.getContainer().clientWidth || 360;
    const popupMaxWidth = Math.min(280, Math.max(230, Math.round(mapWidth * 0.68)));

    const layers = {};
    const allMarkers = [];
    // On single pages the marker for the page itself stays visible while the
    // category filters toggle the surrounding places.
    const primaryMarkers = new Set();
    let openPopup = null;
    let popupObserver = null;

    markers.forEach((marker) => {
        const lat = Number(marker.lat);
        const lng = Number(marker.lng);

        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            return;
        }

        const type = String(marker.type || 'place').replace(/[^a-z0-9-]/gi, '') || 'place';
        const icon = String(marker.icon || 'fa-location-dot').replace(/[^a-z0-9-]/gi, '') || 'fa-location-dot';

        const pin = document.createElement('div');
        pin.className = 'tophuket-map-marker';
        pin.setAttribute('role', 'button');
        pin.setAttribute('aria-label', marker.title || 'Place');

        const dot = document.createElement('span');
        dot.className = `tophuket-map-pin tophuket-map-pin--${type}`;
        dot.innerHTML = `<i class="fa-solid ${icon}" aria-hidden="true"></i>`;
        pin.appendChild(dot);

        const popup = new maplibregl.Popup({
            maxWidth: `${popupMaxWidth}px`,
            offset: [0, -30],
            anchor: 'bottom',
            closeButton: true,
            closeOnClick: true,
        }).setDOMContent(buildPopup(marker));

        popup.on('open', () => {
            if (openPopup && openPopup !== popup) {
                openPopup.remove();
            }

            openPopup = popup;
            window.requestAnimationFrame(() => panPopupIntoView(map, popup));

            // The card grows once its photo has loaded, so keep it in view.
            const popupElement = popup.getElement();

            if (popupElement && typeof window.ResizeObserver === 'function') {
                popupObserver = new window.ResizeObserver(() => panPopupIntoView(map, popup));
                popupObserver.observe(popupElement);
            }
        });

        popup.on('close', () => {
            if (openPopup === popup) {
                openPopup = null;
            }

            if (popupObserver) {
                popupObserver.disconnect();
                popupObserver = null;
            }
        });

        const pinMarker = new maplibregl.Marker({ element: pin, anchor: 'bottom' })
            .setLngLat([lng, lat])
            .setPopup(popup);

        if (marker.primary) {
            primaryMarkers.add(pinMarker);
        }

        layers[type] = layers[type] || [];
        layers[type].push(pinMarker);
        allMarkers.push(pinMarker);
    });

    if (allMarkers.length === 0) {
        return;
    }


    const fitOnFilter = config.fitOnFilter === undefined ? Boolean(config.fit) : Boolean(config.fitOnFilter);

    const fitToMarkers = (items, options = {}) => {
        const onIsland = items.filter((item) => {
            const { lat, lng } = item.getLngLat();

            return lat >= ISLAND_BOUNDS.minLat
                && lat <= ISLAND_BOUNDS.maxLat
                && lng >= ISLAND_BOUNDS.minLng
                && lng <= ISLAND_BOUNDS.maxLng;
        });
        const focus = onIsland.length > 0 ? onIsland : items;
        const duration = options.duration === undefined ? 0 : options.duration;

        if (focus.length === 1) {
            const { lng, lat } = focus[0].getLngLat();
            map.jumpTo({ center: [lng, lat], zoom: 15 });
            return;
        }

        const bounds = new maplibregl.LngLatBounds();

        focus.forEach((item) => bounds.extend(item.getLngLat()));

        map.fitBounds(bounds, { padding: 28, maxZoom: 15, duration });
    };

    const applyFilter = (key, options = {}) => {
        if (openPopup) {
            openPopup.remove();
        }

        const shouldFit = options.fit === undefined ? fitOnFilter : Boolean(options.fit);
        const visible = [];

        Object.entries(layers).forEach(([type, group]) => {
            const show = key === 'all' || key === type;

            group.forEach((item) => {
                if (show || primaryMarkers.has(item)) {
                    item.addTo(map);
                    visible.push(item);
                } else {
                    item.remove();
                }
            });
        });

        if (shouldFit && visible.length > 0) {
            fitToMarkers(visible, { duration: options.duration });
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
                applyFilter(key, { duration: 400 });

                if (countElement) {
                    const label = button.dataset.mapLabel || 'places';
                    const shown = key === 'all' ? allMarkers.length : (layers[key] || []).length;
                    countElement.textContent = `Showing ${shown} ${label}`;
                }
            });
        });
    }

    if (config.fit) {
        applyFilter('all', { fit: true, duration: 0 });
    } else {
        allMarkers.forEach((item) => item.addTo(map));
    }

    if (config.openPopup) {
        const popupMarker = allMarkers.find((item) => primaryMarkers.has(item))
            || (allMarkers.length === 1 ? allMarkers[0] : null);

        if (popupMarker) {
            popupMarker.togglePopup();
        }
    }
}

function showMapFailure(element) {
    element.innerHTML = '';

    const placeholder = document.createElement('p');
    placeholder.className = 'flex h-full items-center justify-center px-4 text-center font-ui text-xs text-slate-500';
    placeholder.textContent = 'The map could not be loaded right now.';
    element.appendChild(placeholder);
}

