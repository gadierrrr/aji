(function () {
    'use strict';

    const el = document.getElementById('map');
    if (!el || typeof maplibregl === 'undefined') return;

    const tileKey = el.dataset.maptilerKey || '';
    const style = tileKey
        ? 'https://api.maptiler.com/maps/streets-v2/style.json?key=' + encodeURIComponent(tileKey)
        : {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenStreetMap contributors'
                }
            },
            layers: [{ id: 'osm', type: 'raster', source: 'osm' }]
        };

    const map = new maplibregl.Map({
        container: 'map',
        style: style,
        center: [-66.1057, 18.4655],
        zoom: 9,
        maxBounds: [[-68.5, 17.5], [-64.0, 19.0]]
    });

    map.addControl(new maplibregl.NavigationControl(), 'top-right');
    map.addControl(new maplibregl.GeolocateControl({ positionOptions: { enableHighAccuracy: true }, trackUserLocation: false }), 'top-right');

    let abortCtrl = null;
    let fetchTimer = null;

    function fetchPins() {
        const b = map.getBounds();
        const bbox = [b.getWest(), b.getSouth(), b.getEast(), b.getNorth()].map(n => n.toFixed(5)).join(',');
        const z = Math.round(map.getZoom());

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        fetch('/api/pois/viewport.php?bbox=' + bbox + '&zoom=' + z, { signal: abortCtrl.signal, headers: { 'Accept': 'application/json' } })
            .then(r => r.ok ? r.json() : Promise.reject(r.status))
            .then(data => renderPins(data.pins || []))
            .catch(err => { if (err && err.name !== 'AbortError') console.warn('pins fetch failed', err); });
    }

    function scheduleFetch() {
        if (fetchTimer) clearTimeout(fetchTimer);
        fetchTimer = setTimeout(fetchPins, 250);
    }

    function renderPins(pins) {
        const features = pins.filter(p => !p.cluster).map(p => ({
            type: 'Feature',
            geometry: { type: 'Point', coordinates: [p.lng, p.lat] },
            properties: { id: p.id, slug: p.slug, name: p.name, category: p.category }
        }));
        const clusters = pins.filter(p => p.cluster).map(p => ({
            type: 'Feature',
            geometry: { type: 'Point', coordinates: [p.lng, p.lat] },
            properties: { count: p.count }
        }));

        const src = map.getSource('pois');
        const srcC = map.getSource('poi-clusters');
        const pinData = { type: 'FeatureCollection', features: features };
        const clusterData = { type: 'FeatureCollection', features: clusters };
        if (src) src.setData(pinData); else {
            map.addSource('pois', { type: 'geojson', data: pinData });
            map.addLayer({
                id: 'pois-layer',
                type: 'circle',
                source: 'pois',
                paint: {
                    'circle-radius': 7,
                    'circle-color': '#0369a1',
                    'circle-stroke-width': 2,
                    'circle-stroke-color': '#ffffff'
                }
            });
            map.on('click', 'pois-layer', onPinClick);
            map.on('mouseenter', 'pois-layer', () => { map.getCanvas().style.cursor = 'pointer'; });
            map.on('mouseleave', 'pois-layer', () => { map.getCanvas().style.cursor = ''; });
        }
        if (srcC) srcC.setData(clusterData); else {
            map.addSource('poi-clusters', { type: 'geojson', data: clusterData });
            map.addLayer({
                id: 'poi-clusters-layer',
                type: 'circle',
                source: 'poi-clusters',
                paint: {
                    'circle-radius': ['step', ['get', 'count'], 14, 10, 18, 50, 24],
                    'circle-color': '#f97316',
                    'circle-opacity': 0.85,
                    'circle-stroke-width': 2,
                    'circle-stroke-color': '#ffffff'
                }
            });
            map.addLayer({
                id: 'poi-clusters-count',
                type: 'symbol',
                source: 'poi-clusters',
                layout: {
                    'text-field': ['to-string', ['get', 'count']],
                    'text-size': 12
                },
                paint: { 'text-color': '#ffffff' }
            });
        }
    }

    function onPinClick(e) {
        const f = e.features && e.features[0];
        if (!f) return;
        const slug = f.properties.slug;
        openDrawer(slug);
    }

    function openDrawer(slug) {
        const drawer = document.getElementById('poi-drawer');
        const body = document.getElementById('poi-drawer-body');
        if (!drawer || !body) return;
        body.innerHTML = '<p class="p-6 text-sm text-slate-500">Loading…</p>';
        drawer.classList.remove('hidden');
        fetch('/api/pois/detail.php?slug=' + encodeURIComponent(slug), { headers: { 'HX-Request': 'true' } })
            .then(r => r.ok ? r.text() : Promise.reject(r.status))
            .then(html => { body.innerHTML = html; })
            .catch(() => { body.innerHTML = '<p class="p-6 text-sm text-red-600">Failed to load.</p>'; });
    }

    document.addEventListener('click', (e) => {
        const t = e.target;
        if (t && t.id === 'poi-drawer-close') {
            const d = document.getElementById('poi-drawer');
            if (d) d.classList.add('hidden');
        }
    });

    map.on('load', fetchPins);
    map.on('moveend', scheduleFetch);
})();
