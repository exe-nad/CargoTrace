/**
 * CargoTrace 3D World Globe Room Controller (MapLibre GL JS v5)
 * Features:
 * - True Spherical 3D Earth Globe with Real Satellite Oceans, Islands & Continents
 * - Zoom-Adaptive Country Flag Pins (using crisp FlagCDN SVG/PNG flags)
 * - Multi-route GeoJSON tracks (Sea, Air, Land) with Click Info Bubbles & Double-Click 3D Navigation
 * - Auto-Rotate Earth toggle + Continent Quick-Fly presets
 */
(function () {
    const WORLD_COUNTRIES = [
        // Tier 1: Major Continents & Maritime/Aviation Super-Hubs (appear starting zoom >= 2.5)
        { iso: 'id', name: 'Indonesia', continent: 'Asia', lat: -2.2, lng: 117.5, tier: 1 },
        { iso: 'us', name: 'United States', continent: 'North America', lat: 39.5, lng: -98.35, tier: 1 },
        { iso: 'cn', name: 'China', continent: 'Asia', lat: 35.8, lng: 104.2, tier: 1 },
        { iso: 'nl', name: 'Netherlands', continent: 'Europe', lat: 52.3, lng: 5.29, tier: 1 },
        { iso: 'au', name: 'Australia', continent: 'Oceania', lat: -25.2, lng: 133.7, tier: 1 },
        { iso: 'br', name: 'Brazil', continent: 'South America', lat: -14.2, lng: -51.9, tier: 1 },
        { iso: 'jp', name: 'Japan', continent: 'Asia', lat: 36.2, lng: 138.2, tier: 1 },
        { iso: 'gb', name: 'United Kingdom', continent: 'Europe', lat: 54.5, lng: -2.5, tier: 1 },
        { iso: 'ae', name: 'UAE', continent: 'Middle East', lat: 24.2, lng: 54.4, tier: 1 },
        { iso: 'za', name: 'South Africa', continent: 'Africa', lat: -29.0, lng: 24.0, tier: 1 },
        { iso: 'in', name: 'India', continent: 'Asia', lat: 21.0, lng: 78.9, tier: 1 },
        { iso: 'ca', name: 'Canada', continent: 'North America', lat: 56.1, lng: -106.3, tier: 1 },

        // Tier 2: Key Logistics & Transit Corridors (appear zoom >= 3.3)
        { iso: 'sg', name: 'Singapore', continent: 'Asia', lat: 1.35, lng: 103.82, tier: 2 },
        { iso: 'my', name: 'Malaysia', continent: 'Asia', lat: 4.2, lng: 101.9, tier: 2 },
        { iso: 'th', name: 'Thailand', continent: 'Asia', lat: 15.8, lng: 100.9, tier: 2 },
        { iso: 'vn', name: 'Vietnam', continent: 'Asia', lat: 14.0, lng: 108.2, tier: 2 },
        { iso: 'ph', name: 'Philippines', continent: 'Asia', lat: 12.8, lng: 121.7, tier: 2 },
        { iso: 'kr', name: 'South Korea', continent: 'Asia', lat: 36.5, lng: 127.9, tier: 2 },
        { iso: 'sa', name: 'Saudi Arabia', continent: 'Middle East', lat: 23.8, lng: 45.0, tier: 2 },
        { iso: 'eg', name: 'Egypt (Suez)', continent: 'Africa', lat: 26.8, lng: 30.8, tier: 2 },
        { iso: 'de', name: 'Germany', continent: 'Europe', lat: 51.1, lng: 10.4, tier: 2 },
        { iso: 'fr', name: 'France', continent: 'Europe', lat: 46.2, lng: 2.2, tier: 2 },
        { iso: 'es', name: 'Spain', continent: 'Europe', lat: 40.4, lng: -3.7, tier: 2 },
        { iso: 'it', name: 'Italy', continent: 'Europe', lat: 41.8, lng: 12.5, tier: 2 },
        { iso: 'tr', name: 'Turkey', continent: 'Eurasia', lat: 38.9, lng: 35.2, tier: 2 },
        { iso: 'mx', name: 'Mexico', continent: 'North America', lat: 23.6, lng: -102.5, tier: 2 },
        { iso: 'pa', name: 'Panama (Canal)', continent: 'Central America', lat: 8.9, lng: -79.5, tier: 2 },
        { iso: 'nz', name: 'New Zealand', continent: 'Oceania', lat: -40.9, lng: 174.8, tier: 2 },

        // Tier 3: Additional Detailed Hubs & Islands (appear zoom >= 4.2)
        { iso: 'tw', name: 'Taiwan', continent: 'Asia', lat: 23.7, lng: 121.0, tier: 3 },
        { iso: 'lk', name: 'Sri Lanka', continent: 'Asia', lat: 7.87, lng: 80.77, tier: 3 },
        { iso: 'om', name: 'Oman', continent: 'Middle East', lat: 21.4, lng: 55.9, tier: 3 },
        { iso: 'qa', name: 'Qatar', continent: 'Middle East', lat: 25.3, lng: 51.1, tier: 3 },
        { iso: 'gr', name: 'Greece', continent: 'Europe', lat: 39.0, lng: 21.8, tier: 3 },
        { iso: 'be', name: 'Belgium', continent: 'Europe', lat: 50.8, lng: 4.4, tier: 3 },
        { iso: 'no', name: 'Norway', continent: 'Europe', lat: 60.4, lng: 8.4, tier: 3 },
        { iso: 'ma', name: 'Morocco', continent: 'Africa', lat: 31.7, lng: -7.0, tier: 3 },
        { iso: 'ke', name: 'Kenya', continent: 'Africa', lat: -0.02, lng: 37.9, tier: 3 },
        { iso: 'ng', name: 'Nigeria', continent: 'Africa', lat: 9.08, lng: 8.67, tier: 3 },
        { iso: 'co', name: 'Colombia', continent: 'South America', lat: 4.5, lng: -74.2, tier: 3 },
        { iso: 'cl', name: 'Chile', continent: 'South America', lat: -35.6, lng: -71.5, tier: 3 },
        { iso: 'ar', name: 'Argentina', continent: 'South America', lat: -38.4, lng: -63.6, tier: 3 },
        { iso: 'bn', name: 'Brunei', continent: 'Asia', lat: 4.5, lng: 114.7, tier: 3 },
    ];

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function buildGlobeCurve(waypoints, mode) {
        const raw = (waypoints || []).map(w => [Number(w.lat), Number(w.lng)]).filter(p => !isNaN(p[0]) && !isNaN(p[1]));
        if (raw.length < 2) return raw;
        const out = [];
        for (let i = 0; i < raw.length - 1; i++) {
            const [lat1, lng1] = raw[i];
            const [lat2, lng2] = raw[i + 1];
            const steps = 40;
            const dLat = lat2 - lat1;
            const dLng = lng2 - lng1;
            const dist = Math.hypot(dLat, dLng);
            const curveFactor = mode === 'air' ? 0.14 : (mode === 'sea' ? 0.06 : 0.015);
            for (let s = 0; s < steps; s++) {
                const t = s / steps;
                const arcOffset = Math.sin(t * Math.PI) * dist * curveFactor;
                const nx = dist > 0 ? (-dLng / dist) : 0;
                const ny = dist > 0 ? (dLat / dist) : 0;
                out.push([lng1 + dLng * t + ny * arcOffset, lat1 + dLat * t + nx * arcOffset]);
            }
        }
        out.push([raw[raw.length - 1][1], raw[raw.length - 1][0]]);
        return out;
    }

    const GlobeRoom = {
        map: null,
        routes: [],
        routeMap: {},
        flagMarkers: [],
        vehicleMarkers: [],
        activePopup: null,
        baseLayerStyle: 'satellite',
        autoSpin: true,
        orbit360: false,
        spinRaf: null,
        forceShowFlags: false,
        filterMode: 'all',

        getGlobeStyle(styleKey) {
            const sources = {};
            const layers = [];

            if (styleKey === 'satellite') {
                sources['esri-sat'] = {
                    type: 'raster',
                    tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                    tileSize: 256,
                    attribution: '&copy; Esri, Maxar, Earthstar Geographics',
                };
                sources['esri-ref'] = {
                    type: 'raster',
                    tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}'],
                    tileSize: 256,
                };
                layers.push({ id: 'sat-base', type: 'raster', source: 'esri-sat' });
                layers.push({ id: 'sat-labels', type: 'raster', source: 'esri-ref', paint: { 'raster-opacity': 0.85 } });
            } else if (styleKey === 'streets') {
                sources['voyager'] = {
                    type: 'raster',
                    tiles: ['https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenStreetMap &copy; CARTO',
                };
                layers.push({ id: 'voyager-base', type: 'raster', source: 'voyager' });
            } else {
                sources['dark-radar'] = {
                    type: 'raster',
                    tiles: ['https://basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'],
                    tileSize: 256,
                    attribution: '&copy; OpenStreetMap &copy; CARTO',
                };
                layers.push({ id: 'dark-base', type: 'raster', source: 'dark-radar' });
            }

            return {
                version: 8,
                projection: { type: 'globe' },
                sky: {
                    'sky-color': '#030712',
                    'sky-horizon-blend': 0.35,
                    'horizon-color': '#0f4c81',
                    'horizon-fog-blend': 0.5,
                    'fog-color': '#060c1d',
                    'fog-ground-blend': 0.5,
                    'atmosphere-blend': ['interpolate', ['linear'], ['zoom'], 0, 1, 5, 0.8, 7, 0],
                },
                sources,
                layers,
            };
        },

        init(routes, focusNumber = null) {
            this.routes = routes || [];
            this.routes.forEach(r => { this.routeMap[r.number] = r; });

            if (typeof maplibregl === 'undefined') {
                document.getElementById('globeCanvas').innerHTML = '<div class="flex items-center justify-center h-full text-rose-400">MapLibre GL v5 failed to load. Please check internet connectivity.</div>';
                return;
            }

            this.map = new maplibregl.Map({
                container: 'globeCanvas',
                style: this.getGlobeStyle(this.baseLayerStyle),
                center: [40, 18], // Positioned nicely between Americas, Europe, Africa & Nusantara
                zoom: 1.85,
                pitch: 12,
                bearing: 0,
                maxPitch: 85,
                dragRotate: true,
                pitchWithRotate: true,
                touchZoomRotate: true,
                touchPitch: true,
                antialias: true,
            });

            this.map.on('style.load', () => {
                try {
                    this.map.setProjection({ type: 'globe' });
                } catch (e) {}
                this.renderRoutesOnGlobe();
                this.renderCountryFlags();
                this.updateFlagVisibilityByZoom();
                this.syncNavigatorHud();
            });

            // Stop auto-spin on user interaction; keep orbit360 synced
            ['mousedown', 'touchstart', 'wheel', 'dragstart'].forEach(evt => {
                this.map.on(evt, () => {
                    if (this.autoSpin) {
                        this.autoSpin = false;
                        this.updateSpinUI();
                    }
                    if (evt === 'dragstart' && this.orbit360) {
                        this.orbit360 = false;
                        this.updateOrbitUI();
                    }
                });
            });

            this.map.on('zoom', () => {
                this.updateFlagVisibilityByZoom();
                this.syncNavigatorHud();
            });
            this.map.on('zoomend', () => this.updateFlagVisibilityByZoom());
            this.map.on('rotate', () => this.syncNavigatorHud());
            this.map.on('pitch', () => this.syncNavigatorHud());

            this.startAutoSpin();

            if (focusNumber && this.routeMap[focusNumber]) {
                this.autoSpin = false;
                this.updateSpinUI();
                setTimeout(() => this.focusRoute(focusNumber), 850);
            }
        },

        renderCountryFlags() {
            // Clear existing flags
            this.flagMarkers.forEach(m => m.remove());
            this.flagMarkers = [];

            WORLD_COUNTRIES.forEach(c => {
                const el = document.createElement('div');
                el.className = 'ct-country-flag-pin transition-all duration-300 cursor-pointer';
                el.dataset.tier = String(c.tier);
                el.innerHTML = `
                    <div class="group flex items-center gap-1.5 px-2 py-1 rounded-full bg-deepnavy/85 hover:bg-navyink border border-steelblue/50 hover:border-cargogold-400 shadow-lg backdrop-blur-md">
                        <img src="https://flagcdn.com/w40/${c.iso}.png" alt="${escapeHtml(c.name)}"
                            class="w-4 h-3 rounded-[2px] object-cover shadow-sm flex-shrink-0" loading="lazy">
                        <span class="text-[10px] font-bold text-slate-100 group-hover:text-cargogold-300 whitespace-nowrap">${escapeHtml(c.name)}</span>
                    </div>
                `;

                el.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.autoSpin = false;
                    this.updateSpinUI();
                    this.map.flyTo({
                        center: [c.lng, c.lat],
                        zoom: Math.max(this.map.getZoom(), 4.5),
                        pitch: 25,
                        duration: 1400,
                    });

                    if (this.activePopup) this.activePopup.remove();
                    this.activePopup = new maplibregl.Popup({ className: 'cargotrace-gl-popup', maxWidth: '240px' })
                        .setLngLat([c.lng, c.lat])
                        .setHTML(`
                            <div style="display:flex;align-items:center;gap:10px;">
                                <img src="https://flagcdn.com/w80/${c.iso}.png" style="width:36px;height:24px;border-radius:4px;object-fit:cover;border:1px solid rgba(255,255,255,0.2);">
                                <div>
                                    <div style="font-weight:800;font-size:13px;color:#fff;">${escapeHtml(c.name)}</div>
                                    <div style="font-size:10px;color:#38bdf8;font-weight:600;">Benua / Wilayah: ${escapeHtml(c.continent)}</div>
                                    <div style="font-size:9.5px;color:#94a3b8;margin-top:2px;">Koridor Logistik Internasional</div>
                                </div>
                            </div>
                        `)
                        .addTo(this.map);
                });

                const marker = new maplibregl.Marker({ element: el, anchor: 'center' })
                    .setLngLat([c.lng, c.lat])
                    .addTo(this.map);

                this.flagMarkers.push(marker);
            });
        },

        updateFlagVisibilityByZoom() {
            if (!this.map) return;
            const z = this.map.getZoom();
            const zoomEl = document.getElementById('globeZoomBadge');
            const flagStatusEl = document.getElementById('globeFlagStatus');

            if (zoomEl) zoomEl.textContent = `Zoom ${z.toFixed(1)}x`;

            let visibleCount = 0;
            this.flagMarkers.forEach(marker => {
                const el = marker.getElement();
                const tier = Number(el.dataset.tier || 1);
                let show = false;
                if (this.forceShowFlags) {
                    show = true;
                } else {
                    if (tier === 1 && z >= 2.35) show = true;
                    if (tier === 2 && z >= 3.25) show = true;
                    if (tier === 3 && z >= 4.20) show = true;
                }

                if (show) {
                    el.style.opacity = '1';
                    el.style.pointerEvents = 'auto';
                    el.style.transform = 'scale(1)';
                    visibleCount++;
                } else {
                    el.style.opacity = '0';
                    el.style.pointerEvents = 'none';
                    el.style.transform = 'scale(0.8)';
                }
            });

            if (flagStatusEl) {
                if (visibleCount > 0) {
                    flagStatusEl.innerHTML = `<i class="fa-solid fa-flag text-cargogold-400 mr-1"></i> ${visibleCount} Bendera Negara Aktif`;
                } else {
                    flagStatusEl.innerHTML = `<i class="fa-solid fa-magnifying-glass-plus text-cyan-400 mr-1"></i> Zoom in sedikit lagi untuk melihat bendera negara`;
                }
            }
        },

        renderRoutesOnGlobe() {
            // Clear existing vehicle markers
            this.vehicleMarkers.forEach(m => m.remove());
            this.vehicleMarkers = [];

            // Remove old GeoJSON sources/layers if re-rendering
            this.routes.forEach((r, i) => {
                const idBase = `gl-route-${i}`;
                ['glow', 'line', 'hit'].forEach(sfx => {
                    if (this.map.getLayer(`${idBase}-${sfx}`)) this.map.removeLayer(`${idBase}-${sfx}`);
                });
                if (this.map.getSource(idBase)) this.map.removeSource(idBase);
            });

            const filtered = this.routes.filter(r => this.filterMode === 'all' || r.transport_mode === this.filterMode);

            filtered.forEach((route, i) => {
                const coords = buildGlobeCurve(route.waypoints, route.transport_mode);
                if (coords.length < 2) return;

                const meta = window.CargoTraceMaps.getModeMeta(route.transport_mode);
                const statusTheme = window.CargoTraceMaps.getRouteStatusTheme(route);
                const lineColor = statusTheme.hex;
                const srcId = `gl-route-${i}`;

                this.map.addSource(srcId, {
                    type: 'geojson',
                    data: {
                        type: 'Feature',
                        properties: { number: route.number },
                        geometry: { type: 'LineString', coordinates: coords },
                    },
                });

                this.map.addLayer({
                    id: `${srcId}-glow`,
                    type: 'line',
                    source: srcId,
                    paint: {
                        'line-color': lineColor,
                        'line-width': 9,
                        'line-opacity': 0.32,
                        'line-blur': 3,
                    },
                });

                this.map.addLayer({
                    id: `${srcId}-line`,
                    type: 'line',
                    source: srcId,
                    paint: {
                        'line-color': lineColor,
                        'line-width': 3.2,
                        'line-dasharray': route.transport_mode === 'land' ? [1, 0] : [2, 1.5],
                    },
                });

                // Wide invisible hit layer for easy clicking & double-clicking
                this.map.addLayer({
                    id: `${srcId}-hit`,
                    type: 'line',
                    source: srcId,
                    paint: {
                        'line-color': '#ffffff',
                        'line-width': 16,
                        'line-opacity': 0.0,
                    },
                });

                this.map.on('mouseenter', `${srcId}-hit`, () => {
                    this.map.getCanvas().style.cursor = 'pointer';
                    this.map.setPaintProperty(`${srcId}-line`, 'line-width', 5.5);
                });
                this.map.on('mouseleave', `${srcId}-hit`, () => {
                    this.map.getCanvas().style.cursor = '';
                    this.map.setPaintProperty(`${srcId}-line`, 'line-width', 3.2);
                });

                this.map.on('click', `${srcId}-hit`, (e) => {
                    this.autoSpin = false;
                    this.updateSpinUI();
                    this.openRouteBubble(route, [e.lngLat.lng, e.lngLat.lat]);
                });

                this.map.on('dblclick', `${srcId}-hit`, (e) => {
                    e.preventDefault();
                    this.openNav3D(route);
                });

                // Blinking Origin, Waypoints & Destination Dots (Red=Kendala, Yellow=Transit, Green/Blue=Sampai)
                if (route.origin) {
                    this.addEndpointMarker(route, [route.origin.lng, route.origin.lat], statusTheme.cssClass, `Origin: ${route.origin.city}`);
                }
                if (route.waypoints && route.waypoints.length > 2) {
                    route.waypoints.slice(1, -1).forEach(wp => {
                        const wpCls = wp.type === 'EXCEPTION' ? 'ct-status-red' : statusTheme.cssClass;
                        this.addEndpointMarker(route, [wp.lng, wp.lat], wpCls, wp.label || 'Waypoint');
                    });
                }
                if (route.destination) {
                    this.addEndpointMarker(route, [route.destination.lng, route.destination.lat], statusTheme.cssClass, `Tujuan: ${route.destination.city}`);
                }

                // Moving Vehicle Icon Pin in middle of route with pulsing sonar ring
                const midIdx = Math.floor(coords.length * 0.56);
                const midPt = coords[midIdx];
                const vEl = document.createElement('div');
                vEl.className = 'cursor-pointer transition-transform hover:scale-125';
                vEl.innerHTML = `<div class="relative flex items-center justify-center" style="width:36px;height:36px;"><span class="ct-blink-ring ${statusTheme.cssClass}" style="width:36px;height:36px;"></span><div style="position:relative;z-index:2;width:30px;height:30px;border-radius:999px;background:#060c1d;border:2px solid ${lineColor};display:flex;align-items:center;justify-content:center;color:${lineColor};box-shadow:0 0 14px ${lineColor};"><i class="${meta.iconClass}" style="font-size:12px;"></i></div></div>`;

                vEl.addEventListener('click', (e) => {
                    e.stopPropagation();
                    this.autoSpin = false;
                    this.updateSpinUI();
                    this.openRouteBubble(route, midPt);
                });
                vEl.addEventListener('dblclick', (e) => {
                    e.stopPropagation();
                    this.openNav3D(route);
                });

                const vMarker = new maplibregl.Marker({ element: vEl, anchor: 'center' })
                    .setLngLat(midPt)
                    .addTo(this.map);

                this.vehicleMarkers.push(vMarker);
            });
        },

        addEndpointMarker(route, lngLat, statusCssClass, tooltipTitle) {
            const el = document.createElement('div');
            el.innerHTML = window.CargoTraceMaps.createBlinkingDotHtml(statusCssClass, tooltipTitle);

            el.addEventListener('click', (e) => {
                e.stopPropagation();
                this.autoSpin = false;
                this.updateSpinUI();
                this.openRouteBubble(route, lngLat);
            });
            el.addEventListener('dblclick', (e) => {
                e.stopPropagation();
                this.openNav3D(route);
            });

            const m = new maplibregl.Marker({ element: el, anchor: 'center' })
                .setLngLat(lngLat)
                .addTo(this.map);
            this.vehicleMarkers.push(m);
        },

        openRouteBubble(route, lngLat) {
            if (this.activePopup) this.activePopup.remove();

            const meta = window.CargoTraceMaps.getModeMeta(route.transport_mode);
            const exc = route.exception || {};
            const uid = `gl-bub-${route.number.replace(/[^a-zA-Z0-9]/g, '')}`;
            const statusColor = route.is_delayed ? '#f43f5e' : (route.status === 'DELIVERED' ? '#10b981' : '#22d3ee');

            const excBadge = exc.has_exception
                ? `<span style="background:rgba(244,63,94,0.2);color:#fda4af;border:1px solid rgba(244,63,94,0.45);padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;">⚠ ${escapeHtml(exc.type)}</span>`
                : `<span style="background:rgba(16,185,129,0.2);color:#6ee7b7;border:1px solid rgba(16,185,129,0.4);padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;">✔ Lancar (Aman)</span>`;

            const html = `
                <div style="min-width:265px;max-width:300px;font-family:'Plus Jakarta Sans',sans-serif;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:8px;border-bottom:1px solid rgba(58,124,165,0.35);">
                        <div>
                            <span style="font-family:'JetBrains Mono',monospace;font-weight:800;font-size:13px;color:#facc15;display:block;">${escapeHtml(route.number)}</span>
                            <span style="font-size:10px;color:#94a3b8;">${escapeHtml(route.carrier_name)} &bull; <b style="color:${meta.color}">${meta.short}</b></span>
                        </div>
                        <span style="background:rgba(15,76,129,0.55);color:${statusColor};border:1px solid ${statusColor};padding:2px 8px;border-radius:999px;font-size:10px;font-weight:800;text-transform:uppercase;">
                            ${route.is_delayed ? 'DELAYED' : escapeHtml(route.status_label)}
                        </span>
                    </div>

                    <div style="margin:8px 0;padding:8px 10px;border-radius:10px;background:rgba(6,12,29,0.8);border:1px solid rgba(58,124,165,0.3);">
                        <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;font-weight:700;color:#fff;">
                            <span>${escapeHtml(route.origin?.city || 'Origin')}</span>
                            <i class="fa-solid fa-arrow-right" style="color:#d4af37;font-size:10px;"></i>
                            <span>${escapeHtml(route.destination?.city || 'Dest')}</span>
                        </div>
                        <div style="font-size:10px;color:#94a3b8;margin-top:2px;">Muatan: ${escapeHtml(route.cargo_type)}</div>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;font-size:10.5px;margin-bottom:6px;">
                        <span style="color:#94a3b8;font-weight:700;">Kendala:</span>
                        ${excBadge}
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;border-radius:8px;background:rgba(15,76,129,0.25);border:1px solid rgba(58,124,165,0.3);margin-bottom:10px;">
                        <span style="color:#7dd3fc;font-weight:700;font-size:10px;"><i class="fa-solid fa-cloud-sun" style="color:#facc15;margin-right:4px;"></i>Cuaca:</span>
                        <span id="${uid}-weather" style="font-family:'JetBrains Mono',monospace;font-size:10px;color:#e2e8f0;">Memuat...</span>
                    </div>

                    <div style="display:flex;align-items:center;gap:6px;">
                        <button type="button" onclick="window.CargoTraceGlobeRoom.openNavByNumber('${escapeHtml(route.number)}')"
                            style="flex:1;padding:7px 10px;border-radius:9px;background:linear-gradient(135deg,#d4af37,#eab308);color:#060c1d;font-weight:800;font-size:11px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:5px;">
                            <i class="${meta.iconClass}"></i> Mode 3D Datar
                        </button>
                        <a href="${escapeHtml(route.detail_url)}"
                            style="padding:7px 10px;border-radius:9px;background:rgba(15,76,129,0.65);color:#e0f2fe;border:1px solid rgba(58,124,165,0.45);font-weight:700;font-size:11px;text-decoration:none;">
                            Detail &rarr;
                        </a>
                    </div>
                </div>
            `;

            this.activePopup = new maplibregl.Popup({ className: 'cargotrace-gl-popup', maxWidth: '320px' })
                .setLngLat(lngLat)
                .setHTML(html)
                .addTo(this.map);

            window.CargoTraceMaps.fetchLiveWeather(lngLat[1], lngLat[0]).then(w => {
                const el = document.getElementById(`${uid}-weather`);
                if (el) el.textContent = `${w.temp}°C • ${w.wind} km/h • ${w.condition}`;
            });
        },

        focusRoute(shipmentNumber) {
            const route = this.routeMap[shipmentNumber];
            if (!route || !this.map) return;

            this.autoSpin = false;
            this.updateSpinUI();

            const coords = buildGlobeCurve(route.waypoints, route.transport_mode);
            if (coords.length < 2) return;

            const bounds = coords.reduce((b, c) => b.extend(c), new maplibregl.LngLatBounds(coords[0], coords[0]));
            this.map.fitBounds(bounds, { padding: 90, pitch: 35, duration: 1500, maxZoom: 6.2 });

            const midPt = coords[Math.floor(coords.length * 0.56)];
            setTimeout(() => this.openRouteBubble(route, midPt), 700);
        },

        openNavByNumber(shipmentNumber) {
            const route = this.routeMap[shipmentNumber];
            if (route) this.openNav3D(route);
        },

        openNav3D(route) {
            if (this.activePopup) this.activePopup.remove();
            if (window.CargoTraceNav3D) {
                // Ensure ROUTE_REGISTRY has it or pass directly
                window.CargoTraceNav3D.open(route);
            }
        },

        flyToRegion(lng, lat, zoom) {
            if (!this.map) return;
            this.autoSpin = false;
            this.updateSpinUI();
            this.map.flyTo({ center: [lng, lat], zoom, pitch: 20, duration: 1400 });
        },

        setStyle(styleKey) {
            this.baseLayerStyle = styleKey;
            if (this.map) {
                this.map.setStyle(this.getGlobeStyle(styleKey));
            }
            ['satellite', 'streets', 'dark'].forEach(k => {
                const btn = document.getElementById(`globeStyle-${k}`);
                if (!btn) return;
                btn.className = k === styleKey
                    ? 'px-3 py-1.5 rounded-lg text-xs font-bold transition bg-oceanblue text-cargogold-400 border border-cargogold-500/40 shadow'
                    : 'px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-300 hover:text-white';
            });
        },

        setFilterMode(mode) {
            this.filterMode = mode;
            this.renderRoutesOnGlobe();
            ['all', 'sea', 'air', 'land'].forEach(m => {
                const btn = document.getElementById(`globeFilter-${m}`);
                if (!btn) return;
                btn.className = m === mode
                    ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-cargogold-500 text-deepnavy transition'
                    : 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-deepnavy/90 text-slate-300 hover:text-white border border-steelblue/30 transition';
            });
        },

        toggleFlagsAlways() {
            this.forceShowFlags = !this.forceShowFlags;
            const btn = document.getElementById('globeToggleFlagsBtn');
            if (btn) {
                btn.className = this.forceShowFlags
                    ? 'px-3 py-1.5 rounded-xl text-xs font-bold bg-cargogold-500 text-deepnavy transition shadow flex items-center gap-1.5 cursor-pointer'
                    : 'px-3 py-1.5 rounded-xl text-xs font-bold bg-deepnavy/90 border border-steelblue/40 text-slate-200 hover:border-cargogold-400 transition flex items-center gap-1.5 cursor-pointer';
            }
            this.updateFlagVisibilityByZoom();
        },

        toggleSpin() {
            this.autoSpin = !this.autoSpin;
            if (this.autoSpin) {
                this.orbit360 = false;
                this.updateOrbitUI();
            }
            this.updateSpinUI();
        },

        updateSpinUI() {
            const btn = document.getElementById('globeSpinBtn');
            if (!btn) return;
            btn.className = this.autoSpin
                ? 'px-3 py-2 rounded-xl text-xs font-bold bg-oceanblue/80 border border-cyan-400/50 text-white shadow-xl backdrop-blur-md transition flex items-center gap-1.5 cursor-pointer'
                : 'px-3 py-2 rounded-xl text-xs font-bold bg-deepnavy/90 border border-steelblue/40 text-slate-300 hover:text-white shadow-xl backdrop-blur-md transition flex items-center gap-1.5 cursor-pointer';
        },

        toggleOrbit360() {
            this.orbit360 = !this.orbit360;
            if (this.orbit360) {
                this.autoSpin = false;
                this.updateSpinUI();
                if (this.map && this.map.getPitch() < 35) {
                    this.map.easeTo({ pitch: 55, duration: 700 });
                }
            }
            this.updateOrbitUI();
        },

        updateOrbitUI() {
            const btn = document.getElementById('globeOrbit360Btn');
            if (!btn) return;
            btn.className = this.orbit360
                ? 'w-full py-1.5 px-2.5 rounded-lg text-[11px] font-black bg-gradient-to-r from-cargogold-500 to-amber-500 text-deepnavy shadow-md transition flex items-center justify-center gap-1.5 cursor-pointer'
                : 'w-full py-1.5 px-2.5 rounded-lg text-[11px] font-bold bg-oceanblue/40 hover:bg-oceanblue/70 text-cyan-300 border border-steelblue/40 transition flex items-center justify-center gap-1.5 cursor-pointer';
            btn.innerHTML = this.orbit360
                ? '<i class="fa-solid fa-rotate fa-spin"></i> Berhenti Orbit 360&deg;'
                : '<i class="fa-solid fa-rotate"></i> Putar 360&deg; Titik Ini';
        },

        rotateBy(deltaDeg) {
            if (!this.map) return;
            this.autoSpin = false;
            this.orbit360 = false;
            this.updateSpinUI();
            this.updateOrbitUI();
            const current = this.map.getBearing();
            const nextPitch = this.map.getPitch() < 25 ? 45 : this.map.getPitch();
            this.map.easeTo({
                bearing: current + deltaDeg,
                pitch: nextPitch,
                duration: 450,
            });
        },

        setBearing(deg) {
            if (!this.map) return;
            this.autoSpin = false;
            this.orbit360 = false;
            this.updateSpinUI();
            this.updateOrbitUI();
            this.map.setBearing(Number(deg));
            this.syncNavigatorHud();
        },

        setPitch(deg) {
            if (!this.map) return;
            this.map.setPitch(Number(deg));
            this.syncNavigatorHud();
        },

        toggleTilt3D() {
            if (!this.map) return;
            const currentPitch = this.map.getPitch();
            const targetPitch = currentPitch > 35 ? 12 : 58;
            this.map.easeTo({ pitch: targetPitch, duration: 500 });
        },

        zoomIn() {
            if (!this.map) return;
            this.map.zoomIn({ duration: 350 });
        },

        zoomOut() {
            if (!this.map) return;
            this.map.zoomOut({ duration: 350 });
        },

        resetNorth() {
            if (!this.map) return;
            this.orbit360 = false;
            this.updateOrbitUI();
            this.map.easeTo({ bearing: 0, pitch: 15, duration: 600 });
        },

        syncNavigatorHud() {
            if (!this.map) return;
            let rawBearing = Math.round(this.map.getBearing());
            const normBearing = ((rawBearing % 360) + 360) % 360;
            const pitch = Math.round(this.map.getPitch());

            const compassNeedle = document.getElementById('navCompassNeedle');
            const bearingLabel = document.getElementById('navBearingLabel');
            const bearingSlider = document.getElementById('navBearingSlider');
            const pitchLabel = document.getElementById('navPitchVal');

            if (compassNeedle) compassNeedle.style.transform = `rotate(${-rawBearing}deg)`;
            if (bearingLabel) bearingLabel.textContent = `${normBearing}°`;
            if (bearingSlider) bearingSlider.value = normBearing;
            if (pitchLabel) pitchLabel.textContent = `${pitch}°`;
        },

        startAutoSpin() {
            const spinStep = () => {
                if (this.map) {
                    if (this.orbit360) {
                        const nextBearing = (this.map.getBearing() + 0.45);
                        this.map.setBearing(nextBearing);
                    } else if (this.autoSpin && this.map.getZoom() < 3.5) {
                        const center = this.map.getCenter();
                        center.lng += 0.08;
                        this.map.setCenter(center);
                    }
                }
                this.spinRaf = requestAnimationFrame(spinStep);
            };
            this.spinRaf = requestAnimationFrame(spinStep);
        },
    };

    window.CargoTraceGlobeRoom = GlobeRoom;
})();
