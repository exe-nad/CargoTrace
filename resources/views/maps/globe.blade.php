@extends('layouts.app')

@section('title', 'Global Earth Globe Map')
@section('header', 'Global 3D Earth Globe')
@section('main_class', 'p-0 overflow-hidden relative')

@section('content')
<div class="globe-space-room relative w-full h-[calc(100vh-5rem)] bg-[#030712] overflow-hidden select-none">

    <!-- Subtle Space Starfield Layer behind the Globe -->
    <div class="pointer-events-none absolute inset-0 opacity-70"
         style="background-image: radial-gradient(1.5px 1.5px at 12% 18%, #ffffff, transparent), radial-gradient(1px 1px at 28% 72%, #93c5fd, transparent), radial-gradient(1.5px 1.5px at 45% 24%, #fde047, transparent), radial-gradient(1px 1px at 66% 62%, #ffffff, transparent), radial-gradient(1.5px 1.5px at 82% 20%, #bae6fd, transparent), radial-gradient(1px 1px at 90% 80%, #ffffff, transparent), radial-gradient(1px 1px at 18% 45%, #ffffff, transparent), radial-gradient(1.5px 1.5px at 74% 38%, #fde047, transparent); background-size: 420px 420px;">
    </div>

    <!-- Main 3D MapLibre Globe Container -->
    <div id="globeCanvas" class="w-full h-full relative z-10"></div>

    <!-- Top Floating Mission Control Toolbar -->
    <div class="absolute top-4 left-4 right-4 z-20 flex flex-wrap items-center justify-between gap-3 pointer-events-none">

        <!-- Left Pill: Quick Return & Sidebar Drawer Toggle -->
        <div class="flex items-center gap-2 pointer-events-auto">
            <a href="{{ route('dashboard') }}"
                class="px-3.5 py-2 rounded-xl bg-navyink/90 hover:bg-oceanblue border border-steelblue/40 text-xs font-bold text-slate-100 shadow-xl backdrop-blur-md transition flex items-center gap-2">
                <i class="fa-solid fa-arrow-left text-cargogold-400"></i>
                <span class="hidden sm:inline">Dashboard</span>
            </a>

            <button type="button" onclick="document.getElementById('globeDrawer').classList.toggle('-translate-x-[120%]')"
                class="px-3.5 py-2 rounded-xl bg-navyink/90 hover:bg-oceanblue border border-steelblue/40 text-xs font-bold text-cyan-300 shadow-xl backdrop-blur-md transition flex items-center gap-2 cursor-pointer">
                <i class="fa-solid fa-route text-cargogold-400"></i>
                <span>Daftar Jalur ({{ count($mapRoutes) }})</span>
            </button>

            <!-- Base Globe Imagery Switcher -->
            <div class="hidden md:flex items-center bg-navyink/90 backdrop-blur-md p-1 rounded-xl border border-steelblue/40 shadow-xl">
                <button type="button" id="globeStyle-satellite" onclick="window.CargoTraceGlobeRoom.setStyle('satellite')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition bg-oceanblue text-cargogold-400 border border-cargogold-500/40 shadow cursor-pointer">
                    <i class="fa-solid fa-earth-asia mr-1"></i>Bumi Asli (Satelit)
                </button>
                <button type="button" id="globeStyle-streets" onclick="window.CargoTraceGlobeRoom.setStyle('streets')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-300 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-map mr-1"></i>Geografi
                </button>
                <button type="button" id="globeStyle-dark" onclick="window.CargoTraceGlobeRoom.setStyle('dark')"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition text-slate-300 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-satellite-dish mr-1"></i>Radar
                </button>
            </div>
        </div>

        <!-- Right Pill: Region Presets, Flags & Spin Controls -->
        <div class="flex flex-wrap items-center gap-2 pointer-events-auto">
            <!-- Quick Zoom Regions -->
            <div class="hidden xl:flex items-center gap-1 bg-navyink/90 backdrop-blur-md p-1 rounded-xl border border-steelblue/40 shadow-xl text-[11px] font-bold">
                <span class="text-steelblue px-2 uppercase text-[10px]">Fokus Wilayah:</span>
                <button type="button" onclick="window.CargoTraceGlobeRoom.flyToRegion(112, -1.5, 4.1)" class="px-2.5 py-1 rounded-lg hover:bg-oceanblue text-slate-200 transition cursor-pointer">Indonesia &amp; Asia</button>
                <button type="button" onclick="window.CargoTraceGlobeRoom.flyToRegion(9.5, 48.5, 4.1)" class="px-2.5 py-1 rounded-lg hover:bg-oceanblue text-slate-200 transition cursor-pointer">Eropa</button>
                <button type="button" onclick="window.CargoTraceGlobeRoom.flyToRegion(-95, 37, 3.6)" class="px-2.5 py-1 rounded-lg hover:bg-oceanblue text-slate-200 transition cursor-pointer">Amerika</button>
                <button type="button" onclick="window.CargoTraceGlobeRoom.flyToRegion(40, 18, 1.85)" class="px-2.5 py-1 rounded-lg hover:bg-oceanblue text-cargogold-400 transition cursor-pointer">Globe Penuh</button>
            </div>

            <button type="button" id="globeToggleFlagsBtn" onclick="window.CargoTraceGlobeRoom.toggleFlagsAlways()"
                class="px-3 py-2 rounded-xl text-xs font-bold bg-deepnavy/90 border border-steelblue/40 text-slate-200 hover:border-cargogold-400 shadow-xl backdrop-blur-md transition flex items-center gap-1.5 cursor-pointer"
                title="Tampilkan bendera negara di semua level zoom atau otomatis saat di-zoom">
                <i class="fa-solid fa-flag text-cargogold-400"></i>
                <span class="hidden sm:inline">Bendera Negara</span>
            </button>

            <button type="button" id="globeSpinBtn" onclick="window.CargoTraceGlobeRoom.toggleSpin()"
                class="px-3 py-2 rounded-xl text-xs font-bold bg-oceanblue/80 border border-cyan-400/50 text-white shadow-xl backdrop-blur-md transition flex items-center gap-1.5 cursor-pointer"
                title="Putar Otomatis Bola Dunia">
                <i class="fa-solid fa-rotate"></i>
                <span class="hidden sm:inline">Putar Globe</span>
            </button>
        </div>

    </div>

    <!-- Collapsible Left Drawer: Active Shipments & Track Filter -->
    <div id="globeDrawer" class="absolute top-20 left-4 bottom-16 z-20 w-80 max-w-[calc(100%-2rem)] bg-navyink/92 backdrop-blur-xl border border-steelblue/40 rounded-2xl shadow-2xl flex flex-col overflow-hidden transition-transform duration-300">
        <div class="p-4 border-b border-steelblue/30">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-sm font-black text-white flex items-center gap-2">
                    <i class="fa-solid fa-earth-americas text-cargogold-400"></i>
                    <span>Rute Pengiriman Global</span>
                </h3>
                <button type="button" onclick="document.getElementById('globeDrawer').classList.add('-translate-x-[120%]')"
                    class="text-slate-400 hover:text-white text-sm cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Transport Mode Filter Pills -->
            <div class="flex items-center gap-1.5 flex-wrap">
                <button type="button" id="globeFilter-all" onclick="window.CargoTraceGlobeRoom.setFilterMode('all')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-cargogold-500 text-deepnavy transition cursor-pointer">Semua</button>
                <button type="button" id="globeFilter-sea" onclick="window.CargoTraceGlobeRoom.setFilterMode('sea')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-deepnavy/90 text-slate-300 hover:text-white border border-steelblue/30 transition cursor-pointer"><i class="fa-solid fa-ship mr-1"></i>Laut</button>
                <button type="button" id="globeFilter-air" onclick="window.CargoTraceGlobeRoom.setFilterMode('air')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-deepnavy/90 text-slate-300 hover:text-white border border-steelblue/30 transition cursor-pointer"><i class="fa-solid fa-plane-up mr-1"></i>Udara</button>
                <button type="button" id="globeFilter-land" onclick="window.CargoTraceGlobeRoom.setFilterMode('land')"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-deepnavy/90 text-slate-300 hover:text-white border border-steelblue/30 transition cursor-pointer"><i class="fa-solid fa-truck-moving mr-1"></i>Darat</button>
            </div>
        </div>

        <!-- Scrollable Route Cards -->
        <div class="flex-1 overflow-y-auto p-3 space-y-2.5">
            @forelse($mapRoutes as $r)
                @php
                    $mode = $r['transport_mode'];
                    $mIcon = $mode === 'air' ? 'fa-plane-up text-sky-400' : ($mode === 'land' ? 'fa-truck-moving text-cargogold-400' : 'fa-ship text-cyan-400');
                @endphp
                <div class="p-3 rounded-xl bg-deepnavy/90 hover:bg-oceanblue/25 border border-steelblue/30 hover:border-cargogold-500/50 transition group">
                    <div class="flex items-center justify-between mb-1">
                        <span class="font-mono text-xs font-black text-cargogold-400 flex items-center gap-1.5">
                            <i class="fa-solid {{ $mIcon }}"></i>
                            {{ $r['number'] }}
                        </span>
                        @if($r['is_delayed'])
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-rose-500/20 text-rose-300 border border-rose-500/40">DELAYED</span>
                        @else
                            <span class="px-1.5 py-0.5 rounded text-[9px] font-bold uppercase bg-oceanblue/40 text-cyan-300 border border-cyan-500/30">{{ $r['status_label'] }}</span>
                        @endif
                    </div>

                    <div class="text-xs font-bold text-white flex items-center gap-1.5 mb-1">
                        <span class="truncate">{{ $r['origin']['city'] ?? 'Origin' }}</span>
                        <i class="fa-solid fa-arrow-right text-[9px] text-cargogold-400 flex-shrink-0"></i>
                        <span class="truncate">{{ $r['destination']['city'] ?? 'Dest' }}</span>
                    </div>

                    <div class="text-[10px] text-slate-400 mb-2.5 truncate">
                        {{ $r['carrier_name'] }} &bull; {{ $r['transport_label'] }}
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="window.CargoTraceGlobeRoom.focusRoute('{{ $r['number'] }}')"
                            class="flex-1 py-1.5 px-2 rounded-lg bg-navyink hover:bg-oceanblue/60 text-cyan-300 border border-steelblue/30 text-[10px] font-bold transition cursor-pointer">
                            <i class="fa-solid fa-crosshairs mr-1"></i>Fokus Globe
                        </button>
                        <button type="button" onclick="window.CargoTraceGlobeRoom.openNavByNumber('{{ $r['number'] }}')"
                            class="flex-1 py-1.5 px-2 rounded-lg bg-cargogold-500/20 hover:bg-cargogold-500 hover:text-deepnavy text-cargogold-400 border border-cargogold-500/40 text-[10px] font-bold transition cursor-pointer">
                            <i class="fa-solid fa-cube mr-1"></i>3D Datar
                        </button>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-xs text-slate-400">
                    Belum ada rute pengiriman aktif.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Custom 360-Degree Orbital & Zoom Navigator Widget (Bottom Right) -->
    <div class="absolute bottom-16 right-4 z-20 w-56 bg-navyink/92 backdrop-blur-xl border border-steelblue/45 rounded-2xl p-3.5 shadow-2xl text-white select-none">
        <div class="flex items-center justify-between pb-2 border-b border-steelblue/25 mb-2.5">
            <span class="text-[10px] font-black uppercase tracking-wider text-cargogold-400 flex items-center gap-1.5">
                <i class="fa-solid fa-compass text-xs"></i> Navigator 360&deg;
            </span>
            <button type="button" onclick="window.CargoTraceGlobeRoom.resetNorth()"
                class="text-[10px] px-2 py-0.5 rounded bg-deepnavy hover:bg-oceanblue text-cyan-300 border border-steelblue/30 font-bold transition cursor-pointer" title="Reset Arah Utara">
                Reset N
            </button>
        </div>

        <!-- Compass Dial + Zoom Controls Row -->
        <div class="flex items-center justify-between gap-2 mb-2.5">
            <!-- Rotating Compass Ring -->
            <div onclick="window.CargoTraceGlobeRoom.resetNorth()" title="Klik untuk Reset Utara"
                class="relative w-12 h-12 rounded-full bg-deepnavy border-2 border-steelblue/50 flex items-center justify-center shadow-inner cursor-pointer flex-shrink-0">
                <span class="absolute top-0.5 text-[8px] font-black text-rose-400">N</span>
                <span class="absolute bottom-0.5 text-[8px] font-bold text-slate-500">S</span>
                <span class="absolute left-1 text-[8px] font-bold text-slate-500">W</span>
                <span class="absolute right-1 text-[8px] font-bold text-slate-500">E</span>
                <div id="navCompassNeedle" class="transition-transform duration-100 flex flex-col items-center justify-center">
                    <i class="fa-solid fa-location-arrow text-cargogold-400 text-sm -rotate-45"></i>
                </div>
            </div>

            <!-- Step Rotations & Zoom +/- -->
            <div class="flex-1 space-y-1.5">
                <div class="grid grid-cols-2 gap-1.5">
                    <button type="button" onclick="window.CargoTraceGlobeRoom.rotateBy(-45)"
                        class="py-1.5 rounded-lg bg-deepnavy hover:bg-oceanblue/60 border border-steelblue/30 text-xs font-bold text-slate-200 transition cursor-pointer" title="Putar Kiri 45°">
                        <i class="fa-solid fa-rotate-left text-cyan-400"></i> -45&deg;
                    </button>
                    <button type="button" onclick="window.CargoTraceGlobeRoom.rotateBy(45)"
                        class="py-1.5 rounded-lg bg-deepnavy hover:bg-oceanblue/60 border border-steelblue/30 text-xs font-bold text-slate-200 transition cursor-pointer" title="Putar Kanan 45°">
                        +45&deg; <i class="fa-solid fa-rotate-right text-cyan-400"></i>
                    </button>
                </div>
                <div class="grid grid-cols-3 gap-1">
                    <button type="button" onclick="window.CargoTraceGlobeRoom.zoomIn()"
                        class="py-1 rounded-lg bg-deepnavy hover:bg-oceanblue/60 border border-steelblue/30 text-xs font-black text-white transition cursor-pointer" title="Zoom In">
                        +
                    </button>
                    <button type="button" onclick="window.CargoTraceGlobeRoom.zoomOut()"
                        class="py-1 rounded-lg bg-deepnavy hover:bg-oceanblue/60 border border-steelblue/30 text-xs font-black text-white transition cursor-pointer" title="Zoom Out">
                        &minus;
                    </button>
                    <button type="button" onclick="window.CargoTraceGlobeRoom.toggleTilt3D()"
                        class="py-1 rounded-lg bg-deepnavy hover:bg-oceanblue/60 border border-steelblue/30 text-[10px] font-bold text-cargogold-400 transition cursor-pointer" title="Miringkan Perspektif 3D">
                        <span id="navPitchVal">12&deg;</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Smooth 0-360° Bearing Slider -->
        <div class="mb-2.5">
            <div class="flex items-center justify-between text-[10px] font-mono mb-1">
                <span class="text-slate-400">Putar Sudut 360&deg;:</span>
                <span id="navBearingLabel" class="text-cargogold-400 font-bold">0&deg;</span>
            </div>
            <input type="range" id="navBearingSlider" min="0" max="360" value="0"
                oninput="window.CargoTraceGlobeRoom.setBearing(this.value)"
                class="w-full accent-amber-400 h-1.5 bg-deepnavy rounded-lg cursor-pointer">
        </div>

        <!-- Continuous 360° Orbit Around Zoomed Point Button -->
        <button type="button" id="globeOrbit360Btn" onclick="window.CargoTraceGlobeRoom.toggleOrbit360()"
            class="w-full py-1.5 px-2.5 rounded-lg text-[11px] font-bold bg-oceanblue/40 hover:bg-oceanblue/70 text-cyan-300 border border-steelblue/40 transition flex items-center justify-center gap-1.5 cursor-pointer">
            <i class="fa-solid fa-rotate"></i> Putar 360&deg; Titik Ini
        </button>
    </div>

    <!-- Bottom Live Globe Telemetry & Blinking Status Legend -->
    <div class="absolute bottom-3 left-4 right-4 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
        <div class="pointer-events-auto flex items-center gap-2.5 px-3.5 py-2 rounded-xl bg-navyink/90 backdrop-blur-md border border-steelblue/40 shadow-xl text-[11px] text-slate-200">
            <span id="globeZoomBadge" class="px-2 py-0.5 rounded bg-deepnavy text-cargogold-400 font-mono font-bold border border-steelblue/30">Zoom 1.9x</span>
            <span id="globeFlagStatus" class="font-semibold">
                <i class="fa-solid fa-magnifying-glass-plus text-cyan-400 mr-1"></i> Zoom in sedikit lagi untuk melihat bendera negara
            </span>
        </div>

        <!-- Blinking Status Dots Legend -->
        <div class="pointer-events-auto hidden md:flex items-center gap-3 px-3.5 py-2 rounded-xl bg-navyink/90 backdrop-blur-md border border-steelblue/40 shadow-xl text-[11px] text-slate-200">
            <span class="inline-flex items-center gap-1.5 font-semibold">
                <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping inline-block"></span>
                <span class="text-rose-300">Kendala / Delay</span>
            </span>
            <span class="text-steelblue">&bull;</span>
            <span class="inline-flex items-center gap-1.5 font-semibold">
                <span class="w-2.5 h-2.5 rounded-full bg-cargogold-400 animate-pulse inline-block"></span>
                <span class="text-cargogold-300">Sedang Pengantaran</span>
            </span>
            <span class="text-steelblue">&bull;</span>
            <span class="inline-flex items-center gap-1.5 font-semibold">
                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse inline-block"></span>
                <span class="text-emerald-300">Sudah Sampai</span>
            </span>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('js/cargotrace-globe.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const globeRoutes = {!! json_encode($mapRoutes ?? []) !!};
        const focusNum = {!! json_encode($focusNumber ?? null) !!};
        window.CargoTraceGlobeRoom.init(globeRoutes, focusNum);
    });
</script>
@endpush
