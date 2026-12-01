<!-- Immersive 3D First-Person Navigation Modal (Google Maps Perspective Style) -->
<div id="nav3dModal" class="hidden fixed inset-0 z-[9999] bg-deepnavy/95 backdrop-blur-md flex flex-col overflow-hidden select-none">

    <!-- Top Navigation HUD Bar -->
    <div class="relative z-30 bg-navyink/90 border-b border-steelblue/40 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 shadow-xl">
        <!-- Left: Shipment & Transport Mode Info -->
        <div class="flex items-center gap-3">
            <div id="nav3dModeIconBox" class="w-11 h-11 rounded-2xl bg-oceanblue/30 border border-steelblue/40 flex items-center justify-center text-cargogold-400 text-lg shadow-inner">
                <i id="nav3dModeIcon" class="fa-solid fa-ship"></i>
            </div>
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span id="nav3dShipmentNumber" class="font-mono text-sm sm:text-base font-black text-cargogold-400 tracking-wide">SHP-000000</span>
                    <span id="nav3dModeBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-oceanblue/40 text-cyan-300 border border-cyan-400/30">
                        Jalur Laut (Kapal Kargo)
                    </span>
                    <span id="nav3dStatusBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300 border border-emerald-500/40">
                        IN TRANSIT
                    </span>
                </div>
                <div id="nav3dRouteTitle" class="text-xs text-slate-300 mt-0.5 flex items-center gap-1.5">
                    <span class="font-semibold text-white">Origin</span>
                    <i class="fa-solid fa-arrow-right text-cargogold-400 text-[10px]"></i>
                    <span class="font-semibold text-white">Destination</span>
                </div>
            </div>
        </div>

        <!-- Center: Interactive Transport Mode Preview Switcher (Sea / Air / Land) -->
        <div class="hidden xl:flex items-center gap-1.5 bg-deepnavy/90 p-1 rounded-xl border border-steelblue/30">
            <span class="text-[10px] uppercase font-bold text-steelblue px-2">Simulasi Armada:</span>
            <button type="button" onclick="window.CargoTraceNav3D.setMode('sea')" id="nav3dBtnSea"
                class="nav3d-mode-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-ship"></i> Kapal Laut
            </button>
            <button type="button" onclick="window.CargoTraceNav3D.setMode('air')" id="nav3dBtnAir"
                class="nav3d-mode-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-plane-up"></i> Pesawat Udara
            </button>
            <button type="button" onclick="window.CargoTraceNav3D.setMode('land')" id="nav3dBtnLand"
                class="nav3d-mode-btn px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                <i class="fa-solid fa-truck-moving"></i> Truck Cargo
            </button>
        </div>

        <!-- Right: Map Style & Close -->
        <div class="flex items-center gap-2">
            <!-- Base Map Tile Switcher -->
            <div class="hidden sm:flex items-center bg-deepnavy/90 p-1 rounded-xl border border-steelblue/30 text-[11px] font-bold">
                <button type="button" onclick="window.CargoTraceNav3D.setTileStyle('dark')" id="nav3dTileDark"
                    class="px-2.5 py-1 rounded-lg transition bg-oceanblue text-white">Radar</button>
                <button type="button" onclick="window.CargoTraceNav3D.setTileStyle('satellite')" id="nav3dTileSat"
                    class="px-2.5 py-1 rounded-lg transition text-slate-400 hover:text-white">Satelit</button>
                <button type="button" onclick="window.CargoTraceNav3D.setTileStyle('streets')" id="nav3dTileStreet"
                    class="px-2.5 py-1 rounded-lg transition text-slate-400 hover:text-white">Jalan</button>
            </div>

            <a id="nav3dDetailLink" href="#" class="px-3 py-2 rounded-xl bg-oceanblue/40 hover:bg-oceanblue/60 text-cyan-200 border border-steelblue/40 text-xs font-bold transition hidden md:inline-flex items-center gap-1.5">
                <i class="fa-solid fa-file-lines text-cargogold-400"></i> Detail
            </a>

            <button type="button" onclick="window.CargoTraceNav3D.close()"
                class="px-3.5 py-2 rounded-xl bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/40 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i> Tutup 3D
            </button>
        </div>
    </div>

    <!-- Main 3D Map Viewport -->
    <div class="relative flex-1 w-full h-full bg-deepnavy overflow-hidden">
        <!-- MapLibre GL Container -->
        <div id="nav3dMapCanvas" class="w-full h-full"></div>

        <!-- Subtle Horizon Atmospheric Glow at Top -->
        <div class="pointer-events-none absolute top-0 inset-x-0 h-20 bg-gradient-to-b from-deepnavy/80 via-deepnavy/30 to-transparent z-10"></div>

        <!-- Google Maps Style Floating Turn-by-Turn Banner (Top Left) -->
        <div class="absolute top-4 left-4 z-20 max-w-sm w-[calc(100%-2rem)] sm:w-80 pointer-events-auto">
            <div class="bg-gradient-to-br from-oceanblue/95 via-navyink/95 to-deepnavy/95 backdrop-blur-xl border border-steelblue/50 rounded-2xl p-4 shadow-2xl text-white">
                <div class="flex items-start gap-3">
                    <div class="w-11 h-11 rounded-xl bg-deepnavy/80 border border-cargogold-500/40 flex items-center justify-center text-cargogold-400 text-xl flex-shrink-0">
                        <i id="nav3dTurnIcon" class="fa-solid fa-location-arrow"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <span class="text-[10px] uppercase font-bold tracking-wider text-cyan-300 block">Navigasi Rute Aktif</span>
                        <h4 id="nav3dNextWaypoint" class="text-sm font-black text-white truncate">Menuju Tujuan...</h4>
                        <div class="flex items-center gap-3 mt-1 text-[11px] text-slate-300 font-mono">
                            <span id="nav3dDistLeft"><i class="fa-solid fa-route text-cargogold-400 mr-1"></i>-- km</span>
                            <span id="nav3dHeading"><i class="fa-regular fa-compass text-cyan-400 mr-1"></i>--°</span>
                        </div>
                    </div>
                </div>

                <!-- Live Progress Bar -->
                <div class="mt-3 pt-2.5 border-t border-steelblue/30">
                    <div class="flex items-center justify-between text-[10px] font-mono mb-1">
                        <span class="text-slate-300">Progres Perjalanan</span>
                        <span id="nav3dProgressText" class="text-cargogold-400 font-bold">0%</span>
                    </div>
                    <div class="w-full h-1.5 rounded-full bg-deepnavy overflow-hidden border border-steelblue/20">
                        <div id="nav3dProgressBar" class="h-full bg-gradient-to-r from-cyan-400 to-cargogold-400 rounded-full transition-all duration-150" style="width: 0%;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Live Weather & Exception Status Card (Top Right) -->
        <div class="absolute top-4 right-4 z-20 hidden md:block w-72 pointer-events-auto space-y-2.5">
            <!-- Weather Card -->
            <div class="bg-navyink/90 backdrop-blur-xl border border-steelblue/40 rounded-2xl p-3.5 shadow-2xl text-white">
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-steelblue flex items-center gap-1.5">
                        <i class="fa-solid fa-cloud-sun text-cargogold-400"></i> Cuaca Jalur Real-Time
                    </span>
                    <span id="nav3dSpeedBadge" class="px-2 py-0.5 rounded bg-deepnavy text-cyan-300 font-mono text-[10px] font-bold border border-steelblue/30">
                        -- km/h
                    </span>
                </div>
                <div class="flex items-center justify-between">
                    <div>
                        <div id="nav3dWeatherTemp" class="text-xl font-black text-white font-mono">--°C</div>
                        <div id="nav3dWeatherCond" class="text-[11px] text-slate-300">Memuat telemetri cuaca...</div>
                    </div>
                    <div class="text-right text-[11px] font-mono text-slate-300">
                        <div>Angin: <span id="nav3dWeatherWind" class="text-cyan-300 font-bold">-- km/h</span></div>
                        <div id="nav3dLiveCoords" class="text-[10px] text-steelblue mt-0.5">0.00, 0.00</div>
                    </div>
                </div>
            </div>

            <!-- Exception / Kendala Card -->
            <div id="nav3dExceptionBox" class="bg-navyink/90 backdrop-blur-xl border border-steelblue/40 rounded-2xl p-3.5 shadow-xl text-xs">
                <div class="flex items-center justify-between mb-1">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-steelblue">Status Kendala</span>
                    <span id="nav3dExceptionTag" class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-500/20 text-emerald-300">Aman</span>
                </div>
                <p id="nav3dExceptionDesc" class="text-[11px] text-slate-300 leading-snug">Tidak ada kendala operasional.</p>
            </div>
        </div>

        <!-- Mobile Mode Switcher Pill (Shown on smaller screens) -->
        <div class="xl:hidden absolute bottom-24 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1 bg-navyink/95 backdrop-blur-xl p-1 rounded-xl border border-steelblue/40 shadow-xl">
            <button type="button" onclick="window.CargoTraceNav3D.setMode('sea')" class="nav3d-mode-btn-mob px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-300"><i class="fa-solid fa-ship mr-1"></i>Laut</button>
            <button type="button" onclick="window.CargoTraceNav3D.setMode('air')" class="nav3d-mode-btn-mob px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-300"><i class="fa-solid fa-plane-up mr-1"></i>Udara</button>
            <button type="button" onclick="window.CargoTraceNav3D.setMode('land')" class="nav3d-mode-btn-mob px-2.5 py-1.5 rounded-lg text-[11px] font-bold text-slate-300"><i class="fa-solid fa-truck-moving mr-1"></i>Darat</button>
        </div>

        <!-- Bottom Interactive Navigation Control Dock -->
        <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20 w-[calc(100%-2rem)] max-w-4xl pointer-events-auto">
            <div class="bg-navyink/95 backdrop-blur-2xl border border-steelblue/40 rounded-2xl px-4 py-3 shadow-2xl flex flex-col sm:flex-row items-center gap-3 sm:gap-5">
                <!-- Play / Pause & Speed -->
                <div class="flex items-center gap-2 w-full sm:w-auto justify-between sm:justify-start">
                    <div class="flex items-center gap-2">
                        <button type="button" id="nav3dPlayBtn" onclick="window.CargoTraceNav3D.togglePlay()"
                            class="w-10 h-10 rounded-xl bg-gradient-to-r from-cargogold-500 to-amber-500 text-deepnavy font-black flex items-center justify-center shadow-lg hover:brightness-110 transition cursor-pointer" title="Play / Pause Perjalanan">
                            <i id="nav3dPlayIcon" class="fa-solid fa-pause"></i>
                        </button>
                        <button type="button" onclick="window.CargoTraceNav3D.cycleSpeed()" id="nav3dSpeedToggle"
                            class="px-3 py-2 rounded-xl bg-deepnavy border border-steelblue/40 text-cyan-300 font-mono text-xs font-bold hover:border-cargogold-400 transition cursor-pointer" title="Kecepatan Simulasi">
                            1x
                        </button>
                        <button type="button" onclick="window.CargoTraceNav3D.toggleFollow()" id="nav3dFollowBtn"
                            class="px-3 py-2 rounded-xl bg-oceanblue/60 border border-cyan-400/50 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer" title="Kunci Kamera Mengikuti Kendaraan">
                            <i class="fa-solid fa-crosshairs text-cargogold-400"></i>
                            <span class="hidden sm:inline">Ikuti</span>
                        </button>
                    </div>

                    <!-- Mobile Pitch Shortcut -->
                    <button type="button" onclick="window.CargoTraceNav3D.toggleFlatView()"
                        class="sm:hidden px-3 py-2 rounded-xl bg-deepnavy border border-steelblue/40 text-cargogold-400 text-xs font-bold">
                        3D Datar
                    </button>
                </div>

                <!-- Route Timeline Scrubber -->
                <div class="flex-1 w-full flex items-center gap-3">
                    <span class="text-[10px] font-mono text-steelblue uppercase whitespace-nowrap hidden md:inline">Origin</span>
                    <input type="range" id="nav3dScrubber" min="0" max="1000" value="250"
                        oninput="window.CargoTraceNav3D.scrubTo(this.value / 1000)"
                        class="w-full accent-amber-400 h-1.5 bg-deepnavy rounded-lg cursor-pointer">
                    <span class="text-[10px] font-mono text-emerald-400 uppercase whitespace-nowrap hidden md:inline">Dest</span>
                </div>

                <!-- Camera Pitch / Tilt Control ("Maps Mendatar") -->
                <div class="hidden sm:flex items-center gap-2 border-l border-steelblue/30 pl-4">
                    <span class="text-[10px] font-bold uppercase text-steelblue whitespace-nowrap">
                        <i class="fa-solid fa-cube text-cargogold-400 mr-1"></i>Sudut Datar:
                    </span>
                    <input type="range" id="nav3dPitchSlider" min="0" max="78" value="72"
                        oninput="window.CargoTraceNav3D.setPitch(Number(this.value))"
                        class="w-20 accent-cyan-400 h-1.5 bg-deepnavy rounded-lg cursor-pointer" title="Kemiringan Peta 3D (0° Atas - 78° Datar Horizon)">
                    <span id="nav3dPitchLabel" class="text-[11px] font-mono text-cyan-300 font-bold w-8 text-right">72°</span>
                </div>
            </div>
        </div>
    </div>
</div>
