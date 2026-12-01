/**
 * CargoTrace Global Telemetry & 3D First-Person Navigation Engine
 * Supports:
 * - Multi-route 2D Leaflet visualization with Origin -> Waypoints -> Destination
 * - Rich dark-ocean Info Bubbles on single click (Status, Exceptions, Real-time Open-Meteo Weather)
 * - Immersive 3D First-Person Tilted Horizon Navigation on double-click (Ship, Airplane, Cargo Truck)
 */
(function () {
    const WEATHER_CACHE = {};
    const ROUTE_REGISTRY = {};

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function interpretWmoCode(code) {
        if (code === 0) return 'Cerah (Clear Sky)';
        if ([1, 2, 3].includes(code)) return 'Berawan Sebagian';
        if ([45, 48].includes(code)) return 'Berkabut (Low Visibility)';
        if ([51, 53, 55].includes(code)) return 'Gerimis Ringan';
        if ([61, 63, 65].includes(code)) return 'Hujan Sedang';
        if ([71, 73, 75].includes(code)) return 'Salju';
        if ([80, 81, 82].includes(code)) return 'Hujan Lebat';
        if ([95, 96, 99].includes(code)) return 'Badai Petir & Gelombang';
        return 'Cuaca Kondusif';
    }

    async function fetchLiveWeather(lat, lng) {
        const key = `${Number(lat).toFixed(2)}_${Number(lng).toFixed(2)}`;
        if (WEATHER_CACHE[key]) return WEATHER_CACHE[key];

        try {
            const url = `https://api.open-meteo.com/v1/forecast?latitude=${lat}&longitude=${lng}&current=temperature_2m,wind_speed_10m,weather_code`;
            const resp = await fetch(url);
            if (!resp.ok) throw new Error('Weather API status ' + resp.status);
            const json = await resp.json();
            const cur = json.current || {};
            const data = {
                temp: cur.temperature_2m !== undefined ? cur.temperature_2m : 25.4,
                wind: cur.wind_speed_10m !== undefined ? cur.wind_speed_10m : 14.2,
                condition: interpretWmoCode(cur.weather_code ?? 1),
            };
            WEATHER_CACHE[key] = data;
            return data;
        } catch (err) {
            return {
                temp: 26.0,
                wind: 15.5,
                condition: 'Cerah Berawan (Est.)',
            };
        }
    }

    function getModeMeta(mode) {
        if (mode === 'air') {
            return {
                label: 'Jalur Udara (Pesawat Kargo)',
                short: 'Pesawat Kargo',
                iconClass: 'fa-solid fa-plane-up',
                color: '#38bdf8',
                speedLabel: '875 km/h &bull; FL360',
            };
        }
        if (mode === 'land') {
            return {
                label: 'Jalur Darat (Truck Cargo)',
                short: 'Truck Cargo',
                iconClass: 'fa-solid fa-truck-moving',
                color: '#facc15',
                speedLabel: '84 km/h &bull; Corridor',
            };
        }
        return {
            label: 'Jalur Laut (Kapal Kargo)',
            short: 'Kapal Kargo',
            iconClass: 'fa-solid fa-ship',
            color: '#22d3ee',
            speedLabel: '21.5 knots &bull; AIS',
        };
    }

    function getRouteStatusTheme(route) {
        const hasIssue = Boolean(route?.is_delayed || route?.exception?.has_exception);
        if (hasIssue) {
            return { key: 'issue', hex: '#f43f5e', cssClass: 'ct-status-red', label: 'Kendala / Delay' };
        }
        if (route?.status === 'DELIVERED') {
            return { key: 'delivered', hex: '#10b981', cssClass: 'ct-status-delivered', label: 'Sudah Sampai' };
        }
        return { key: 'transit', hex: '#facc15', cssClass: 'ct-status-yellow', label: 'Dalam Pengantaran' };
    }

    function createBlinkingDotHtml(cssClass, title = '') {
        return `<div class="ct-blink-dot-wrap ${cssClass}" title="${escapeHtml(title)}"><span class="ct-blink-ring"></span><span class="ct-blink-core"></span></div>`;
    }

    function getVehicleSvg(mode, size = 56) {
        if (mode === 'air') {
            return `
                <div class="ct-vehicle-wrap ct-vehicle-air" style="width:${size}px;height:${size}px;">
                    <div class="ct-contrail ct-contrail-l"></div>
                    <div class="ct-contrail ct-contrail-r"></div>
                    <svg viewBox="0 0 64 64" width="${size}" height="${size}" class="ct-vehicle-svg drop-shadow-[0_12px_8px_rgba(0,0,0,0.65)]">
                        <!-- Ground Shadow -->
                        <path d="M32 10 L36 26 L56 36 L56 41 L36 36 L35 50 L43 55 L43 58 L32 55 L21 58 L21 55 L29 50 L28 36 L8 41 L8 36 L28 26 Z" fill="rgba(0,0,0,0.35)" transform="translate(3, 8) scale(0.88)"/>
                        <!-- Fuselage & Wings -->
                        <path d="M32 6 C34.5 6 36 12 36 22 L58 35 L58 40 L36 34 L35 49 L44 55 L44 58 L32 54.5 L20 58 L20 55 L29 49 L28 34 L6 40 L6 35 L28 22 C28 12 29.5 6 32 6 Z" fill="#f8fafc" stroke="#0f4c81" stroke-width="1.6"/>
                        <!-- Gold Accent Spine -->
                        <path d="M32 8 L33.5 52 L32 54 L30.5 52 Z" fill="#d4af37"/>
                        <!-- Cockpit Glass -->
                        <path d="M30 13 Q32 10.5 34 13 L33.5 16.5 L30.5 16.5 Z" fill="#060c1d"/>
                        <!-- Engines -->
                        <rect x="19" y="29" width="4" height="8" rx="1.5" fill="#3a7ca5"/>
                        <rect x="41" y="29" width="4" height="8" rx="1.5" fill="#3a7ca5"/>
                        <!-- Wingtip Strobes -->
                        <circle cx="7" cy="37" r="2" fill="#f43f5e" class="animate-pulse"/>
                        <circle cx="57" cy="37" r="2" fill="#10b981" class="animate-pulse"/>
                    </svg>
                </div>
            `;
        }

        if (mode === 'land') {
            return `
                <div class="ct-vehicle-wrap ct-vehicle-land" style="width:${size}px;height:${size}px;">
                    <div class="ct-headlights"></div>
                    <svg viewBox="0 0 64 64" width="${size}" height="${size}" class="ct-vehicle-svg drop-shadow-[0_6px_6px_rgba(0,0,0,0.7)]">
                        <!-- Truck Cab -->
                        <rect x="23" y="8" width="18" height="14" rx="4" fill="#facc15" stroke="#060c1d" stroke-width="1.5"/>
                        <!-- Windshield -->
                        <path d="M25 11 H39 L37.5 15 H26.5 Z" fill="#060c1d"/>
                        <!-- Headlights -->
                        <circle cx="26" cy="8.5" r="1.6" fill="#fef08a"/>
                        <circle cx="38" cy="8.5" r="1.6" fill="#fef08a"/>
                        <!-- Hitch -->
                        <rect x="29" y="21" width="6" height="4" fill="#334155"/>
                        <!-- Heavy Cargo Container Trailer -->
                        <rect x="21" y="24" width="22" height="33" rx="2.5" fill="#111a33" stroke="#3a7ca5" stroke-width="1.8"/>
                        <!-- Container Ribs & Gold Emblem -->
                        <line x1="21" y1="32" x2="43" y2="32" stroke="#3a7ca5" stroke-width="1" stroke-opacity="0.5"/>
                        <line x1="21" y1="40" x2="43" y2="40" stroke="#3a7ca5" stroke-width="1" stroke-opacity="0.5"/>
                        <line x1="21" y1="48" x2="43" y2="48" stroke="#3a7ca5" stroke-width="1" stroke-opacity="0.5"/>
                        <rect x="27" y="34" width="10" height="12" rx="1.5" fill="#d4af37" fill-opacity="0.85"/>
                        <!-- Rear Tail Lights -->
                        <rect x="22" y="56" width="5" height="2" rx="0.5" fill="#f43f5e"/>
                        <rect x="37" y="56" width="5" height="2" rx="0.5" fill="#f43f5e"/>
                    </svg>
                </div>
            `;
        }

        // Default: Ocean Container Ship ('sea')
        return `
            <div class="ct-vehicle-wrap ct-vehicle-sea" style="width:${size}px;height:${size}px;">
                <div class="ct-wake"></div>
                <svg viewBox="0 0 64 64" width="${size}" height="${size}" class="ct-vehicle-svg drop-shadow-[0_8px_8px_rgba(0,0,0,0.7)]">
                    <!-- Ship Hull -->
                    <path d="M32 4 C38 11 43 20 43 28 L42 56 Q32 59 22 56 L21 28 C21 20 26 11 32 4 Z" fill="#0f4c81" stroke="#38bdf8" stroke-width="1.6"/>
                    <!-- Inner Deck -->
                    <path d="M32 8 C36 14 40 21 40 28 L39.5 53 Q32 55 24.5 53 L24 28 C24 21 28 14 32 8 Z" fill="#111a33"/>
                    <!-- Stacked Cargo Containers -->
                    <rect x="26" y="19" width="5.5" height="9" rx="0.8" fill="#d4af37"/>
                    <rect x="32.5" y="19" width="5.5" height="9" rx="0.8" fill="#22d3ee"/>
                    <rect x="26" y="29.5" width="5.5" height="9" rx="0.8" fill="#f43f5e"/>
                    <rect x="32.5" y="29.5" width="5.5" height="9" rx="0.8" fill="#facc15"/>
                    <!-- Navigation Bridge / Tower -->
                    <rect x="25" y="42" width="14" height="7" rx="1.5" fill="#f8fafc" stroke="#060c1d" stroke-width="1"/>
                    <rect x="27" y="43.5" width="10" height="2.2" fill="#060c1d"/>
                    <!-- Bow Beacon -->
                    <circle cx="32" cy="8.5" r="2" fill="#facc15" class="animate-pulse"/>
                </svg>
            </div>
        `;
    }

    function buildInfoBubbleHtml(route, bubbleUid) {
        const meta = getModeMeta(route.transport_mode);
        const exc = route.exception || {};
        const statusColor = route.is_delayed ? '#f43f5e' : (route.status === 'DELIVERED' ? '#10b981' : '#22d3ee');
        const excBadge = exc.has_exception
            ? `<span style="background:rgba(244,63,94,0.2);color:#fda4af;border:1px solid rgba(244,63,94,0.45);padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;">⚠ ${escapeHtml(exc.type)} (${escapeHtml(exc.severity)})</span>`
            : `<span style="background:rgba(16,185,129,0.2);color:#6ee7b7;border:1px solid rgba(16,185,129,0.4);padding:2px 7px;border-radius:999px;font-size:10px;font-weight:700;">✔ Lancar (Aman)</span>`;

        const originCity = escapeHtml(route.origin?.city || 'Origin');
        const destCity = escapeHtml(route.destination?.city || 'Destination');

        return `
            <div style="min-width:270px;max-width:310px;font-family:'Plus Jakarta Sans',sans-serif;color:#f1f5f9;">
                <!-- Header -->
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:8px;border-bottom:1px solid rgba(58,124,165,0.35);">
                    <div>
                        <span style="font-family:'JetBrains Mono',monospace;font-weight:800;font-size:13px;color:#facc15;display:block;">${escapeHtml(route.number)}</span>
                        <span style="font-size:10px;color:#94a3b8;">${escapeHtml(route.carrier_name)} &bull; <b style="color:${meta.color}">${meta.short}</b></span>
                    </div>
                    <span style="background:rgba(15,76,129,0.55);color:${statusColor};border:1px solid ${statusColor};padding:2px 8px;border-radius:999px;font-size:10px;font-weight:800;text-transform:uppercase;">
                        ${route.is_delayed ? 'DELAYED' : escapeHtml(route.status_label)}
                    </span>
                </div>

                <!-- Origin -> Destination -->
                <div style="margin:9px 0;padding:8px 10px;border-radius:10px;background:rgba(6,12,29,0.8);border:1px solid rgba(58,124,165,0.3);">
                    <div style="display:flex;align-items:center;justify-content:space-between;font-size:12px;font-weight:700;color:#ffffff;">
                        <span><i class="fa-solid fa-circle-dot" style="color:#3b82f6;font-size:9px;margin-right:4px;"></i>${originCity}</span>
                        <i class="fa-solid fa-arrow-right" style="color:#d4af37;font-size:10px;"></i>
                        <span>${destCity}<i class="fa-solid fa-flag-checkered" style="color:#10b981;font-size:9px;margin-left:4px;"></i></span>
                    </div>
                    <div style="font-size:10px;color:#94a3b8;margin-top:3px;">
                        Muatan: ${escapeHtml(route.cargo_type)}
                    </div>
                </div>

                <!-- Kendala & Cuaca Grid -->
                <div style="display:grid;grid-template-columns:1fr;gap:6px;font-size:11px;margin-bottom:10px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                        <span style="color:#94a3b8;font-size:10px;text-transform:uppercase;font-weight:700;">Kendala:</span>
                        ${excBadge}
                    </div>
                    ${exc.has_exception ? `<div style="font-size:10px;color:#fda4af;background:rgba(136,19,55,0.25);padding:5px 8px;border-radius:8px;border:1px solid rgba(244,63,94,0.25);">${escapeHtml(exc.description)}</div>` : ''}
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:6px 8px;border-radius:8px;background:rgba(15,76,129,0.22);border:1px solid rgba(58,124,165,0.25);">
                        <span style="color:#7dd3fc;font-weight:700;font-size:10px;"><i class="fa-solid fa-cloud-sun" style="margin-right:4px;color:#facc15;"></i>Cuaca Titik:</span>
                        <span id="${bubbleUid}-weather" style="font-family:'JetBrains Mono',monospace;font-size:10px;color:#e2e8f0;">Memuat...</span>
                    </div>
                </div>

                <!-- Buttons -->
                <div style="display:flex;align-items:center;gap:6px;">
                    <button type="button" onclick="window.CargoTraceNav3D.openByNumber('${escapeHtml(route.number)}')"
                        style="flex:1;padding:7px 9px;border-radius:9px;background:linear-gradient(135deg,#d4af37,#eab308);color:#060c1d;font-weight:800;font-size:11px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:4px;">
                        <i class="${meta.iconClass}"></i> 3D Datar
                    </button>
                    <a href="/maps?focus=${encodeURIComponent(route.number)}"
                        style="padding:7px 9px;border-radius:9px;background:rgba(15,76,129,0.75);color:#7dd3fc;border:1px solid rgba(58,124,165,0.5);font-weight:700;font-size:11px;text-decoration:none;display:inline-flex;align-items:center;gap:4px;" title="Lihat di Globe Dunia">
                        <i class="fa-solid fa-earth-asia"></i> Globe
                    </a>
                    <a href="${escapeHtml(route.detail_url)}"
                        style="padding:7px 9px;border-radius:9px;background:rgba(17,26,51,0.9);color:#e0f2fe;border:1px solid rgba(58,124,165,0.45);font-weight:700;font-size:11px;text-decoration:none;display:inline-flex;align-items:center;gap:4px;">
                        Detail <i class="fa-solid fa-arrow-right" style="font-size:9px;"></i>
                    </a>
                </div>
                <div style="text-align:center;font-size:9.5px;color:#64748b;margin-top:6px;">
                    💡 Tip: <b>Double-click jalur</b> untuk tampilan navigasi 3D mendatar
                </div>
            </div>
        `;
    }

    /**
     * Create curved/intermediate path points so ocean/air routes look realistic and animated
     */
    function buildSmoothGeoPoints(waypoints, mode) {
        const raw = (waypoints || []).map(w => [Number(w.lat), Number(w.lng)]).filter(p => !isNaN(p[0]) && !isNaN(p[1]));
        if (raw.length < 2) return raw;

        const out = [];
        for (let i = 0; i < raw.length - 1; i++) {
            const [lat1, lng1] = raw[i];
            const [lat2, lng2] = raw[i + 1];
            const steps = 45;
            const dLat = lat2 - lat1;
            const dLng = lng2 - lng1;
            const dist = Math.hypot(dLat, dLng);
            // Slight arc curve for air and sea long-haul visualization
            const curveFactor = mode === 'air' ? 0.14 : (mode === 'sea' ? 0.06 : 0.015);

            for (let s = 0; s < steps; s++) {
                const t = s / steps;
                const arcOffset = Math.sin(t * Math.PI) * dist * curveFactor;
                // Perpendicular offset
                const nx = dist > 0 ? (-dLng / dist) : 0;
                const ny = dist > 0 ? (dLat / dist) : 0;
                out.push([
                    lat1 + dLat * t + nx * arcOffset,
                    lng1 + dLng * t + ny * arcOffset,
                ]);
            }
        }
        out.push(raw[raw.length - 1]);
        return out;
    }

    function computeBearing(lat1, lng1, lat2, lng2) {
        const toRad = d => (d * Math.PI) / 180;
        const toDeg = r => (r * 180) / Math.PI;
        const φ1 = toRad(lat1);
        const φ2 = toRad(lat2);
        const Δλ = toRad(lng2 - lng1);
        const y = Math.sin(Δλ) * Math.cos(φ2);
        const x = Math.cos(φ1) * Math.sin(φ2) - Math.sin(φ1) * Math.cos(φ2) * Math.cos(Δλ);
        return (toDeg(Math.atan2(y, x)) + 360) % 360;
    }

    function haversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371;
        const toRad = d => (d * Math.PI) / 180;
        const dLat = toRad(lat2 - lat1);
        const dLng = toRad(lng2 - lng1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
        return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    /**
     * Render multiple routes on a Leaflet 2D map with single-click Info Bubble & double-click 3D Navigation
     */
    function renderRoutesOnLeaflet(map, routes, options = {}) {
        if (!map || !routes || routes.length === 0) return { bounds: null, layers: [] };

        // Disable doubleClickZoom on map so double-clicking a track doesn't fight with 3D Navigation launch
        if (map.doubleClickZoom) {
            map.doubleClickZoom.disable();
        }

        const allLatLngs = [];
        const routeLayers = {};
        let focusNumber = options.focusNumber || null;

        routes.forEach((route, idx) => {
            ROUTE_REGISTRY[route.number] = route;
            const meta = getModeMeta(route.transport_mode);
            const pathPoints = buildSmoothGeoPoints(route.waypoints, route.transport_mode);
            if (pathPoints.length < 2) return;

            pathPoints.forEach(p => allLatLngs.push(p));

            const routeStatusTheme = getRouteStatusTheme(route);
            const routeColor = routeStatusTheme.hex;
            const bubbleUid = `ct-bubble-${route.number.replace(/[^a-zA-Z0-9]/g, '')}-${idx}`;

            // Visible styled route track
            const visualLine = L.polyline(pathPoints, {
                color: routeColor,
                weight: options.compact ? 3 : 4,
                opacity: 0.9,
                dashArray: route.transport_mode === 'land' ? null : '7, 6',
                className: 'ct-route-line',
            }).addTo(map);

            // Wide invisible hit-target polyline so clicking/double-clicking the line is effortless
            const hitLine = L.polyline(pathPoints, {
                color: '#000000',
                weight: 18,
                opacity: 0.0,
                interactive: true,
            }).addTo(map);

            const openBubbleAt = (latlng) => {
                const html = buildInfoBubbleHtml(route, bubbleUid);
                const popup = L.popup({
                    className: 'cargotrace-popup',
                    maxWidth: 330,
                    closeButton: true,
                })
                    .setLatLng(latlng)
                    .setContent(html)
                    .openOn(map);

                // Async update weather inside the bubble
                fetchLiveWeather(latlng.lat, latlng.lng).then(w => {
                    const el = document.getElementById(`${bubbleUid}-weather`);
                    if (el) {
                        el.textContent = `${w.temp}°C • ${w.wind} km/h • ${w.condition}`;
                    }
                });
            };

            hitLine.on('mouseover', () => visualLine.setStyle({ weight: 6, opacity: 1 }));
            hitLine.on('mouseout', () => visualLine.setStyle({ weight: options.compact ? 3 : 4, opacity: 0.9 }));

            hitLine.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                openBubbleAt(e.latlng);
            });

            hitLine.on('dblclick', (e) => {
                L.DomEvent.stopPropagation(e);
                L.DomEvent.preventDefault(e);
                map.closePopup();
                window.CargoTraceNav3D.open(route);
            });

            const addBlinkingPoint = (lat, lng, statusCls, tooltipTitle) => {
                const dotIcon = L.divIcon({
                    className: 'ct-blink-leaflet-icon',
                    html: createBlinkingDotHtml(statusCls, tooltipTitle),
                    iconSize: [24, 24],
                    iconAnchor: [12, 12],
                });
                const m = L.marker([lat, lng], { icon: dotIcon }).addTo(map);
                m.on('click', (e) => {
                    L.DomEvent.stopPropagation(e);
                    openBubbleAt(e.latlng);
                });
                m.on('dblclick', (e) => {
                    L.DomEvent.stopPropagation(e);
                    window.CargoTraceNav3D.open(route);
                });
            };

            // Origin Marker (Blinking)
            if (route.origin) {
                addBlinkingPoint(route.origin.lat, route.origin.lng, routeStatusTheme.cssClass, `Origin: ${route.origin.city}`);
            }

            // Intermediate Waypoints (Blinking — red if exception point, otherwise route status color)
            if (!options.compact && route.waypoints && route.waypoints.length > 2) {
                route.waypoints.slice(1, -1).forEach(wp => {
                    const wpClass = wp.type === 'EXCEPTION' ? 'ct-status-red' : routeStatusTheme.cssClass;
                    addBlinkingPoint(wp.lat, wp.lng, wpClass, wp.label || 'Waypoint');
                });
            }

            // Destination Marker (Blinking)
            if (route.destination) {
                addBlinkingPoint(route.destination.lat, route.destination.lng, routeStatusTheme.cssClass, `Tujuan: ${route.destination.city}`);
            }

            // Active Moving Vehicle Badge on the Route with pulsing aura ring
            const vehicleIndex = Math.floor(pathPoints.length * 0.58);
            const vPos = pathPoints[vehicleIndex] || pathPoints[0];
            const vNext = pathPoints[Math.min(vehicleIndex + 1, pathPoints.length - 1)];
            const vAngle = computeBearing(vPos[0], vPos[1], vNext[0], vNext[1]);

            const vehicleIcon = L.divIcon({
                className: 'ct-2d-vehicle-pin',
                html: `<div class="relative flex items-center justify-center" style="width:36px;height:36px;"><span class="ct-blink-ring ${routeStatusTheme.cssClass}" style="width:36px;height:36px;"></span><div style="position:relative;z-index:2;width:30px;height:30px;border-radius:999px;background:#060c1d;border:2px solid ${routeColor};display:flex;align-items:center;justify-content:center;color:${routeColor};box-shadow:0 0 14px ${routeColor};transform:rotate(${route.transport_mode === 'air' ? vAngle : 0}deg);"><i class="${meta.iconClass}" style="font-size:12px;"></i></div></div>`,
                iconSize: [36, 36],
                iconAnchor: [18, 18],
            });

            const vehicleMarker = L.marker(vPos, { icon: vehicleIcon }).addTo(map);
            vehicleMarker.on('click', (e) => {
                L.DomEvent.stopPropagation(e);
                openBubbleAt(e.latlng);
            });
            vehicleMarker.on('dblclick', (e) => {
                L.DomEvent.stopPropagation(e);
                window.CargoTraceNav3D.open(route);
            });

            routeLayers[route.number] = {
                visualLine,
                bounds: visualLine.getBounds(),
                openBubble: () => openBubbleAt(L.latLng(vPos[0], vPos[1])),
            };

            if (focusNumber && focusNumber === route.number) {
                setTimeout(() => openBubbleAt(L.latLng(vPos[0], vPos[1])), 350);
            }
        });

        let bounds = null;
        if (allLatLngs.length > 0) {
            bounds = L.latLngBounds(allLatLngs);
            map.fitBounds(bounds, { padding: options.compact ? [20, 20] : [45, 45] });
        }

        return { bounds, routeLayers };
    }

    /**
     * Immersive 3D First-Person Navigation Controller (MapLibre GL JS + CSS Fallback)
     */
    const Nav3D = {
        modalEl: null,
        mapInstance: null,
        fallbackMap: null,
        fallbackContainer: null,
        vehicleMarker: null,
        currentRoute: null,
        activeMode: 'sea',
        tileStyle: 'satellite',
        pathPoints: [],
        progress: 0.18,
        playing: true,
        speedMultiplier: 1,
        followCamera: true,
        pitch: 72,
        rafId: null,
        lastTimestamp: 0,
        lastWeatherCheckProgress: -1,

        getStyleDefinition(tileKey) {
            const tileUrls = {
                dark: ['https://basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'],
                satellite: ['https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
                streets: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
            };

            const sources = {
                'raster-tiles': {
                    type: 'raster',
                    tiles: tileUrls[tileKey] || tileUrls.satellite,
                    tileSize: 256,
                    attribution: '&copy; Esri, OpenStreetMap &amp; CargoTrace Telemetry',
                },
            };

            const layers = [
                {
                    id: 'base-raster',
                    type: 'raster',
                    source: 'raster-tiles',
                    minzoom: 0,
                    maxzoom: 20,
                },
            ];

            if (tileKey === 'satellite') {
                sources['esri-ref'] = {
                    type: 'raster',
                    tiles: ['https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}'],
                    tileSize: 256,
                };
                layers.push({
                    id: 'sat-labels',
                    type: 'raster',
                    source: 'esri-ref',
                    paint: { 'raster-opacity': 0.85 },
                });
            }

            return {
                version: 8,
                projection: {
                    type: ['interpolate', ['linear'], ['zoom'], 3, 'globe', 5, 'mercator'],
                },
                sky: {
                    'sky-color': '#030816',
                    'sky-horizon-blend': 0.4,
                    'horizon-color': '#0f4c81',
                    'atmosphere-blend': ['interpolate', ['linear'], ['zoom'], 0, 1, 5, 0.7, 7, 0.15],
                },
                sources,
                layers,
            };
        },

        openByNumber(shipmentNumber) {
            const route = ROUTE_REGISTRY[shipmentNumber];
            if (route) {
                this.open(route);
            }
        },

        open(route) {
            this.modalEl = document.getElementById('nav3dModal');
            if (!this.modalEl || !route) return;

            this.currentRoute = route;
            this.activeMode = route.transport_mode || 'sea';
            this.pathPoints = buildSmoothGeoPoints(route.waypoints, this.activeMode);
            if (this.pathPoints.length < 2) return;

            this.progress = 0.12;
            this.playing = true;
            this.followCamera = true;
            this.pitch = 72;
            this.lastWeatherCheckProgress = -1;

            // Populate HUD Header & Badges
            document.getElementById('nav3dShipmentNumber').textContent = route.number;
            document.getElementById('nav3dDetailLink').href = route.detail_url || '#';
            document.getElementById('nav3dRouteTitle').innerHTML = `
                <span class="font-semibold text-white">${escapeHtml(route.origin?.city || 'Origin')}</span>
                <i class="fa-solid fa-arrow-right text-cargogold-400 text-[10px]"></i>
                <span class="font-semibold text-white">${escapeHtml(route.destination?.city || 'Destination')}</span>
                <span class="text-steelblue ml-2 hidden sm:inline">&bull; ${escapeHtml(route.carrier_name)}</span>
            `;

            const statusBadge = document.getElementById('nav3dStatusBadge');
            if (route.is_delayed) {
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-500/20 text-rose-300 border border-rose-500/40';
                statusBadge.textContent = `DELAYED (+${route.delay_hours}h)`;
            } else {
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                statusBadge.textContent = route.status_label || 'IN TRANSIT';
            }

            // Exception box
            const exc = route.exception || {};
            const excTag = document.getElementById('nav3dExceptionTag');
            const excDesc = document.getElementById('nav3dExceptionDesc');
            if (exc.has_exception) {
                excTag.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-500/20 text-rose-300 border border-rose-500/40';
                excTag.textContent = exc.type || 'ALERT';
                excDesc.textContent = exc.description || 'Ada kendala operasional pada rute ini.';
            } else {
                excTag.className = 'px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40';
                excTag.textContent = 'Aman';
                excDesc.textContent = 'Tidak ada kendala operasional. Perjalanan berjalan sesuai SLA.';
            }

            // Reset controls
            document.getElementById('nav3dPitchSlider').value = this.pitch;
            document.getElementById('nav3dPitchLabel').textContent = `${this.pitch}°`;
            document.getElementById('nav3dPlayIcon').className = 'fa-solid fa-pause';
            this.updateModeUI();
            this.updateFollowUI();

            // Reveal modal
            this.modalEl.classList.remove('hidden');
            document.body.style.overflow = 'hidden';

            // Initialize 3D Map
            setTimeout(() => {
                this.initMap();
                this.startLoop();
            }, 60);
        },

        close() {
            this.stopLoop();
            if (this.mapInstance) {
                try { this.mapInstance.remove(); } catch (e) {}
                this.mapInstance = null;
            }
            if (this.fallbackMap) {
                try { this.fallbackMap.remove(); } catch (e) {}
                this.fallbackMap = null;
            }
            this.vehicleMarker = null;
            if (this.modalEl) {
                this.modalEl.classList.add('hidden');
            }
            document.body.style.overflow = '';
        },

        initMap() {
            const canvas = document.getElementById('nav3dMapCanvas');
            canvas.innerHTML = '';
            canvas.style.transform = '';

            if (this.mapInstance) {
                try { this.mapInstance.remove(); } catch (e) {}
                this.mapInstance = null;
            }

            const startPt = this.getInterpolatedPoint(this.progress);
            const defaultZoom = this.getDefaultZoom();

            if (typeof maplibregl !== 'undefined') {
                try {
                    const map = new maplibregl.Map({
                        container: 'nav3dMapCanvas',
                        style: this.getStyleDefinition(this.tileStyle),
                        center: [startPt.lng, startPt.lat],
                        zoom: defaultZoom,
                        pitch: this.pitch,
                        bearing: startPt.bearing,
                        maxPitch: 85,
                        antialias: true,
                    });

                    map.on('load', () => {
                        this.addRouteLayersToMapLibre(map);
                    });

                    // Detect user drag so follow mode pauses gently if they inspect manually
                    map.on('dragstart', () => {
                        this.followCamera = false;
                        this.updateFollowUI();
                    });

                    // Add Vehicle Marker
                    const el = document.createElement('div');
                    el.id = 'nav3dVehicleDom';
                    el.innerHTML = getVehicleSvg(this.activeMode, 64);

                    this.vehicleMarker = new maplibregl.Marker({
                        element: el,
                        anchor: 'center',
                        rotationAlignment: 'viewport',
                        pitchAlignment: 'viewport',
                    })
                        .setLngLat([startPt.lng, startPt.lat])
                        .addTo(map);

                    this.mapInstance = map;
                    this.updateTelemetryHud(startPt);
                    return;
                } catch (err) {
                    console.warn('MapLibre WebGL unavailable, switching to tilted Leaflet 3D fallback:', err);
                }
            }

            // Fallback: Tilted 3D CSS Perspective Leaflet if WebGL unavailable
            this.initLeafletFallback(canvas, startPt, defaultZoom);
        },

        initLeafletFallback(canvas, startPt, zoom) {
            const inner = document.createElement('div');
            inner.id = 'nav3dFallbackLeaflet';
            inner.style.cssText = 'width:130%;height:140%;margin-left:-15%;margin-top:-15%;transform:perspective(950px) rotateX(58deg);transition:transform 0.3s ease;';
            canvas.appendChild(inner);

            const lMap = L.map(inner, { zoomControl: false, attributionControl: false }).setView([startPt.lat, startPt.lng], zoom);
            L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { maxZoom: 18 }).addTo(lMap);
            L.polyline(this.pathPoints, { color: '#38bdf8', weight: 6, opacity: 0.9 }).addTo(lMap);

            const icon = L.divIcon({
                className: '',
                html: getVehicleSvg(this.activeMode, 56),
                iconSize: [56, 56],
                iconAnchor: [28, 28],
            });
            this.vehicleMarker = L.marker([startPt.lat, startPt.lng], { icon }).addTo(lMap);
            this.fallbackMap = lMap;
            this.updateTelemetryHud(startPt);
        },

        getDefaultZoom() {
            if (!this.currentRoute || !this.currentRoute.origin || !this.currentRoute.destination) return 5.5;
            const totalKm = haversineKm(
                this.currentRoute.origin.lat, this.currentRoute.origin.lng,
                this.currentRoute.destination.lat, this.currentRoute.destination.lng
            );
            if (totalKm > 6000) return 4.2;
            if (totalKm > 2500) return 5.2;
            if (totalKm > 800) return 6.2;
            return 7.5;
        },

        addRouteLayersToMapLibre(map) {
            const coords = this.pathPoints.map(p => [p[1], p[0]]);
            const routeGeoJson = {
                type: 'Feature',
                geometry: { type: 'LineString', coordinates: coords },
            };

            if (!map.getSource('ct-route-src')) {
                map.addSource('ct-route-src', { type: 'geojson', data: routeGeoJson });

                // Outer Neon Glow
                map.addLayer({
                    id: 'ct-route-glow',
                    type: 'line',
                    source: 'ct-route-src',
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: {
                        'line-color': this.currentRoute.is_delayed ? '#f43f5e' : '#0ea5e9',
                        'line-width': 12,
                        'line-opacity': 0.35,
                        'line-blur': 4,
                    },
                });

                // Core Bright Corridor Line
                map.addLayer({
                    id: 'ct-route-core',
                    type: 'line',
                    source: 'ct-route-src',
                    layout: { 'line-join': 'round', 'line-cap': 'round' },
                    paint: {
                        'line-color': this.currentRoute.is_delayed ? '#fb7185' : '#38bdf8',
                        'line-width': 5,
                        'line-opacity': 0.95,
                    },
                });

                // Center Gold Guide Dash
                map.addLayer({
                    id: 'ct-route-dash',
                    type: 'line',
                    source: 'ct-route-src',
                    paint: {
                        'line-color': '#facc15',
                        'line-width': 2,
                        'line-dasharray': [2, 3],
                        'line-opacity': 0.9,
                    },
                });
            }

            // Add Origin & Destination Blinking Pin Markers
            const statusTheme = getRouteStatusTheme(this.currentRoute);
            (this.currentRoute.waypoints || []).forEach((wp, idx) => {
                const isOrigin = idx === 0;
                const isDest = idx === (this.currentRoute.waypoints.length - 1);
                const pinEl = document.createElement('div');
                const wpCls = wp.type === 'EXCEPTION' ? 'ct-status-red' : statusTheme.cssClass;
                const color = wp.type === 'EXCEPTION' ? '#f43f5e' : statusTheme.hex;
                pinEl.innerHTML = `
                    <div style="display:flex;flex-direction:column;align-items:center;">
                        <div style="padding:2px 7px;border-radius:6px;background:rgba(6,12,29,0.92);border:1px solid ${color};color:#fff;font-size:10px;font-weight:700;white-space:nowrap;box-shadow:0 4px 10px rgba(0,0,0,0.5);">
                            ${isOrigin ? 'ORIGIN: ' : (isDest ? 'TUJUAN: ' : '')}${escapeHtml(wp.city || wp.label)}
                        </div>
                        ${createBlinkingDotHtml(wpCls, wp.city || wp.label)}
                    </div>
                `;
                new maplibregl.Marker({ element: pinEl, anchor: 'bottom' })
                    .setLngLat([wp.lng, wp.lat])
                    .addTo(map);
            });
        },

        getInterpolatedPoint(t) {
            const clamped = Math.max(0, Math.min(1, t));
            const maxIdx = this.pathPoints.length - 1;
            const exactIdx = clamped * maxIdx;
            const idx = Math.floor(exactIdx);
            const nextIdx = Math.min(idx + 1, maxIdx);
            const frac = exactIdx - idx;

            const p1 = this.pathPoints[idx];
            const p2 = this.pathPoints[nextIdx];
            const lat = p1[0] + (p2[0] - p1[0]) * frac;
            const lng = p1[1] + (p2[1] - p1[1]) * frac;

            // Look ahead slightly for smoother bearing angle
            const lookIdx = Math.min(idx + 3, maxIdx);
            const prevIdx = Math.max(0, lookIdx - 3);
            const bearing = computeBearing(
                this.pathPoints[prevIdx][0], this.pathPoints[prevIdx][1],
                this.pathPoints[lookIdx][0], this.pathPoints[lookIdx][1]
            );

            return { lat, lng, bearing, progress: clamped };
        },

        startLoop() {
            this.stopLoop();
            this.lastTimestamp = performance.now();
            const tick = (now) => {
                const dt = Math.min(0.1, (now - this.lastTimestamp) / 1000);
                this.lastTimestamp = now;

                if (this.playing) {
                    this.progress += dt * 0.032 * this.speedMultiplier;
                    if (this.progress >= 1) {
                        this.progress = 0; // Loop smoothly
                    }
                    document.getElementById('nav3dScrubber').value = Math.round(this.progress * 1000);
                    this.renderFrame();
                }

                this.rafId = requestAnimationFrame(tick);
            };
            this.rafId = requestAnimationFrame(tick);
        },

        stopLoop() {
            if (this.rafId) {
                cancelAnimationFrame(this.rafId);
                this.rafId = null;
            }
        },

        renderFrame() {
            const pt = this.getInterpolatedPoint(this.progress);

            if (this.mapInstance && this.vehicleMarker) {
                this.vehicleMarker.setLngLat([pt.lng, pt.lat]);

                // Rotate marker if camera is unlocked; point straight ahead when locked in 1st-person follow mode
                const dom = document.getElementById('nav3dVehicleDom');
                if (dom) {
                    const relAngle = this.followCamera ? 0 : (pt.bearing - this.mapInstance.getBearing());
                    dom.style.transform = `rotate(${relAngle}deg)`;
                }

                if (this.followCamera) {
                    this.mapInstance.jumpTo({
                        center: [pt.lng, pt.lat],
                        bearing: pt.bearing,
                        pitch: this.pitch,
                    });
                }
            } else if (this.fallbackMap && this.vehicleMarker) {
                this.vehicleMarker.setLatLng([pt.lat, pt.lng]);
                if (this.followCamera) {
                    this.fallbackMap.panTo([pt.lat, pt.lng], { animate: false });
                }
            }

            this.updateTelemetryHud(pt);
        },

        updateTelemetryHud(pt) {
            const pct = Math.round(pt.progress * 100);
            document.getElementById('nav3dProgressText').textContent = `${pct}%`;
            document.getElementById('nav3dProgressBar').style.width = `${pct}%`;
            document.getElementById('nav3dHeading').innerHTML = `<i class="fa-regular fa-compass text-cyan-400 mr-1"></i>${Math.round(pt.bearing)}&deg;`;
            document.getElementById('nav3dLiveCoords').textContent = `${pt.lat.toFixed(3)}, ${pt.lng.toFixed(3)}`;

            // Remaining distance to destination
            if (this.currentRoute?.destination) {
                const remKm = Math.round(haversineKm(pt.lat, pt.lng, this.currentRoute.destination.lat, this.currentRoute.destination.lng));
                document.getElementById('nav3dDistLeft').innerHTML = `<i class="fa-solid fa-route text-cargogold-400 mr-1"></i>${remKm.toLocaleString()} km tersisa`;
                document.getElementById('nav3dNextWaypoint').textContent = `Menuju: ${this.currentRoute.destination.name || this.currentRoute.destination.city}`;
            }

            // Refresh weather every ~15% progress
            if (Math.abs(pt.progress - this.lastWeatherCheckProgress) > 0.15 || this.lastWeatherCheckProgress < 0) {
                this.lastWeatherCheckProgress = pt.progress;
                fetchLiveWeather(pt.lat, pt.lng).then(w => {
                    document.getElementById('nav3dWeatherTemp').textContent = `${w.temp}°C`;
                    document.getElementById('nav3dWeatherWind').textContent = `${w.wind} km/h`;
                    document.getElementById('nav3dWeatherCond').textContent = w.condition;
                });
            }
        },

        scrubTo(fraction) {
            this.progress = Math.max(0, Math.min(1, fraction));
            this.renderFrame();
        },

        togglePlay() {
            this.playing = !this.playing;
            document.getElementById('nav3dPlayIcon').className = this.playing ? 'fa-solid fa-pause' : 'fa-solid fa-play';
        },

        cycleSpeed() {
            const speeds = [1, 2, 5];
            const idx = speeds.indexOf(this.speedMultiplier);
            this.speedMultiplier = speeds[(idx + 1) % speeds.length];
            document.getElementById('nav3dSpeedToggle').textContent = `${this.speedMultiplier}x`;
        },

        toggleFollow() {
            this.followCamera = !this.followCamera;
            this.updateFollowUI();
            if (this.followCamera) this.renderFrame();
        },

        updateFollowUI() {
            const btn = document.getElementById('nav3dFollowBtn');
            if (!btn) return;
            if (this.followCamera) {
                btn.className = 'px-3 py-2 rounded-xl bg-oceanblue/60 border border-cyan-400/50 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer';
            } else {
                btn.className = 'px-3 py-2 rounded-xl bg-deepnavy border border-steelblue/30 text-slate-400 hover:text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer';
            }
        },

        setPitch(deg) {
            this.pitch = deg;
            document.getElementById('nav3dPitchLabel').textContent = `${deg}°`;
            if (this.mapInstance) {
                this.mapInstance.setPitch(deg);
            } else if (this.fallbackContainer) {
                // fallback handled
            }
        },

        toggleFlatView() {
            const nextPitch = this.pitch > 40 ? 0 : 72;
            document.getElementById('nav3dPitchSlider').value = nextPitch;
            this.setPitch(nextPitch);
        },

        setMode(mode) {
            this.activeMode = mode;
            if (this.currentRoute) {
                this.pathPoints = buildSmoothGeoPoints(this.currentRoute.waypoints, mode);
            }
            const dom = document.getElementById('nav3dVehicleDom');
            if (dom) {
                dom.innerHTML = getVehicleSvg(mode, 64);
            }
            if (this.mapInstance && this.mapInstance.getSource('ct-route-src')) {
                this.mapInstance.getSource('ct-route-src').setData({
                    type: 'Feature',
                    geometry: { type: 'LineString', coordinates: this.pathPoints.map(p => [p[1], p[0]]) },
                });
            }
            this.updateModeUI();
            this.renderFrame();
        },

        updateModeUI() {
            const meta = getModeMeta(this.activeMode);
            document.getElementById('nav3dModeIcon').className = meta.iconClass;
            document.getElementById('nav3dModeBadge').textContent = meta.label;
            document.getElementById('nav3dSpeedBadge').innerHTML = meta.speedLabel;

            const activeBtn = 'nav3d-mode-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 bg-oceanblue text-cargogold-400 border border-cargogold-500/40 shadow';
            const idleBtn = 'nav3d-mode-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-slate-400 hover:text-white';

            document.getElementById('nav3dBtnSea').className = this.activeMode === 'sea' ? activeBtn : idleBtn;
            document.getElementById('nav3dBtnAir').className = this.activeMode === 'air' ? activeBtn : idleBtn;
            document.getElementById('nav3dBtnLand').className = this.activeMode === 'land' ? activeBtn : idleBtn;
        },

        setTileStyle(tileKey) {
            this.tileStyle = tileKey;
            const active = 'px-2.5 py-1 rounded-lg transition bg-oceanblue text-white';
            const idle = 'px-2.5 py-1 rounded-lg transition text-slate-400 hover:text-white';
            document.getElementById('nav3dTileDark').className = tileKey === 'dark' ? active : idle;
            document.getElementById('nav3dTileSat').className = tileKey === 'satellite' ? active : idle;
            document.getElementById('nav3dTileStreet').className = tileKey === 'streets' ? active : idle;

            if (this.mapInstance) {
                this.mapInstance.setStyle(this.getStyleDefinition(tileKey));
                this.mapInstance.once('style.load', () => {
                    this.addRouteLayersToMapLibre(this.mapInstance);
                });
            }
        },
    };

    window.CargoTraceMaps = {
        renderRoutesOnLeaflet,
        getVehicleSvg,
        getModeMeta,
        getRouteStatusTheme,
        createBlinkingDotHtml,
        fetchLiveWeather,
    };
    window.CargoTraceNav3D = Nav3D;
})();
