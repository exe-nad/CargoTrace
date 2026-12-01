@extends('layouts.app')

@section('title', 'Global Shipment Tracking')
@section('header', 'Live Tracking')

@section('content')
<div class="space-y-6">

    <!-- Search Hero Box (Matches User Palette: Deep Navy, Navy Ink, Ocean Blue, Steel Blue, Gold) -->
    <div class="bg-gradient-to-r from-navyink via-slate-900 to-deepnavy rounded-3xl p-8 sm:p-12 text-white shadow-xl shadow-deepnavy/50 border border-steelblue/40 relative overflow-hidden">
        <div class="relative z-10 max-w-2xl">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-oceanblue/50 text-cyan-300 border border-steelblue/50 mb-4">
                <i class="fa-solid fa-satellite text-xs text-cargogold-400"></i> Global Telemetry & Status Visibility
            </span>
            <h2 class="text-3xl font-black tracking-tight text-white mb-2">Track Global Consignment</h2>
            <p class="text-slate-300 text-sm mb-6">Enter any shipment identification number to view full multimodal trajectory, waypoint status, weather conditions, and exception alerts.</p>

            <form action="{{ route('tracking.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <input type="text" name="number" required placeholder="e.g. SHP-2024-001284"
                        class="w-full pl-12 pr-4 py-3.5 bg-deepnavy/90 backdrop-blur-md border border-steelblue/40 rounded-2xl text-white placeholder-slate-400 focus:outline-none focus:border-cargogold-400 focus:ring-2 focus:ring-cargogold-500/30 text-sm font-mono transition">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-4 text-cargogold-400"></i>
                </div>
                <button type="submit" class="px-8 py-3.5 bg-gradient-to-r from-cargogold-600 to-amber-500 hover:brightness-110 text-deepnavy font-black text-sm uppercase tracking-wider rounded-2xl transition shadow-lg shadow-cargogold-600/30 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-location-crosshairs text-base"></i> Track Shipment
                </button>
            </form>
        </div>

        <div class="absolute -right-12 -bottom-12 opacity-10 text-white pointer-events-none hidden lg:block">
            <i class="fa-solid fa-earth-americas text-[280px]"></i>
        </div>
    </div>

    <!-- Global Live Multi-Route Telemetry Map -->
    <div class="bg-navyink/90 rounded-3xl p-6 border border-steelblue/30 shadow-xl shadow-deepnavy/50 backdrop-blur-md">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h3 class="text-lg font-black text-white tracking-tight flex items-center gap-2">
                        <i class="fa-solid fa-map-location-dot text-cargogold-400"></i>
                        <span>Peta Rute Pengiriman Global (Live Tracks)</span>
                    </h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-oceanblue/40 text-cyan-300 border border-steelblue/40">
                        {{ count($mapRoutes ?? []) }} Jalur Aktif
                    </span>
                </div>
                <p class="text-xs text-slate-300 mt-1">
                    <span class="text-cargogold-400 font-semibold">Klik 1x jalur/titik</span> untuk bubble status, kendala &amp; cuaca &bull;
                    <span class="text-cyan-400 font-semibold">Double-click jalur</span> untuk masuk <b>Mode Navigasi 3D Datar</b> (Kapal / Pesawat / Truk).
                </p>
            </div>

            <!-- Interactive Legend & Globe Room Launch Button -->
            <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-deepnavy/90 border border-rose-500/40 text-rose-300">
                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span> Kendala
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-deepnavy/90 border border-cargogold-500/40 text-cargogold-300">
                    <span class="w-2 h-2 rounded-full bg-cargogold-400 animate-pulse"></span> Pengantaran
                </span>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-deepnavy/90 border border-emerald-500/40 text-emerald-300">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span> Sampai
                </span>
                <a href="{{ route('maps.globe') }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-cargogold-600 to-amber-500 hover:brightness-110 text-deepnavy font-black text-xs shadow-md transition">
                    <i class="fa-solid fa-earth-asia"></i> Buka Ruang Globe 3D
                </a>
            </div>
        </div>

        <div class="relative w-full h-[460px] rounded-2xl overflow-hidden border border-steelblue/40 shadow-inner z-10 cursor-pointer">
            <div id="trackingGlobalMap" class="w-full h-full"></div>
            <a href="{{ route('maps.globe') }}"
               class="pointer-events-auto absolute bottom-3 left-3 z-[400] px-3 py-1.5 rounded-xl bg-navyink/90 hover:bg-cargogold-500 hover:text-deepnavy text-cyan-300 border border-steelblue/50 text-xs font-bold shadow-xl backdrop-blur-md transition flex items-center gap-2">
                <i class="fa-solid fa-earth-americas text-cargogold-400"></i>
                <span>Klik area peta untuk masuk Ruang Globe Bumi 3D</span>
            </a>
        </div>
    </div>

    <!-- Active In-Transit Highlights (Aligned to Ocean & Navy Palette) -->
    <div class="bg-navyink/90 rounded-2xl p-6 border border-steelblue/30 shadow-xl shadow-deepnavy/50">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-base font-bold text-white tracking-wide">Active High-Priority Consignments</h3>
                <p class="text-xs text-duskblue">Currently in-transit across global routes</p>
            </div>
            <a href="{{ route('shipments.index', ['status' => 'IN_TRANSIT']) }}" class="text-xs text-cargogold-400 font-bold hover:text-cargogold-300 hover:underline">
                View all in-transit &rarr;
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($activeShipments as $s)
                @php
                    $mode = $s->getTransportMode();
                    $modeIcon = $mode === 'air' ? 'fa-plane-up text-sky-400' : ($mode === 'land' ? 'fa-truck-moving text-cargogold-400' : 'fa-ship text-cyan-400');
                    $modeName = $mode === 'air' ? 'Udara' : ($mode === 'land' ? 'Darat' : 'Laut');
                @endphp
                <div class="p-5 rounded-2xl border border-steelblue/30 bg-deepnavy/80 hover:bg-oceanblue/25 hover:border-cargogold-500/50 hover:shadow-lg transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-xs font-bold text-cargogold-400 flex items-center gap-1.5">
                            <i class="fa-solid {{ $modeIcon }}"></i>
                            {{ $s->shipment_number }}
                        </span>
                        @if($s->is_delayed)
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-950/70 text-rose-300 border border-rose-500/30">Delayed</span>
                        @else
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-oceanblue/60 text-cyan-300 border border-cyan-500/30">In Transit</span>
                        @endif
                    </div>

                    <div class="text-xs font-bold text-slate-100 mb-1 flex items-center gap-1.5">
                        <span>{{ $s->origin?->city }}</span>
                        <i class="fa-solid fa-arrow-right text-[10px] text-cargogold-400"></i>
                        <span>{{ $s->destination?->city }}</span>
                    </div>
                    <div class="text-[11px] text-slate-400">
                        Moda: <span class="text-slate-200 font-semibold">{{ $modeName }}</span> &bull; Carrier: <b class="text-slate-300">{{ $s->carrier?->name }}</b>
                    </div>

                    <div class="text-[11px] flex items-center justify-between gap-2 mt-3 pt-3 border-t border-navyink">
                        <div class="flex items-center gap-1.5">
                            <button type="button" onclick="focusGlobalRoute('{{ $s->shipment_number }}')"
                                class="px-2.5 py-1 rounded-lg bg-navyink hover:bg-oceanblue/50 text-cyan-300 border border-steelblue/30 font-semibold transition cursor-pointer" title="Lihat Info Bubble di Peta">
                                <i class="fa-solid fa-location-dot mr-1"></i>Lihat Rute
                            </button>
                            <button type="button" onclick="window.CargoTraceNav3D.openByNumber('{{ $s->shipment_number }}')"
                                class="px-2.5 py-1 rounded-lg bg-cargogold-500/20 hover:bg-cargogold-500 hover:text-deepnavy text-cargogold-400 border border-cargogold-500/40 font-bold transition cursor-pointer" title="Navigasi 3D Datar">
                                <i class="fa-solid fa-cube mr-1"></i>3D Datar
                            </button>
                        </div>
                        <a href="{{ route('tracking.show', $s->shipment_number) }}" class="text-cyan-400 font-bold hover:text-cyan-300 hover:underline flex items-center gap-1 font-mono">
                            Detail <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="col-span-3 py-8 text-center text-xs text-slate-400 font-mono">
                    No active in-transit shipments at this moment.
                </div>
            @endforelse
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    let globalTrackingMap = null;
    let globalRouteRegistry = null;

    function focusGlobalRoute(shipmentNumber) {
        if (!globalTrackingMap || !globalRouteRegistry || !globalRouteRegistry.routeLayers[shipmentNumber]) return;
        const layerInfo = globalRouteRegistry.routeLayers[shipmentNumber];
        document.getElementById('trackingGlobalMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => {
            globalTrackingMap.fitBounds(layerInfo.bounds, { padding: [50, 50], maxZoom: 6 });
            layerInfo.openBubble();
        }, 300);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const routes = {!! json_encode($mapRoutes ?? []) !!};
        globalTrackingMap = L.map('trackingGlobalMap', {
            center: [25.0, 10.0],
            zoom: 2,
            worldCopyJump: true,
        });

        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            attribution: '&copy; Esri, World Imagery',
        }).addTo(globalTrackingMap);

        L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 18,
            opacity: 0.85,
        }).addTo(globalTrackingMap);

        globalRouteRegistry = window.CargoTraceMaps.renderRoutesOnLeaflet(globalTrackingMap, routes, {
            compact: false,
        });

        // Clicking empty map space opens dedicated 3D Earth Globe Room
        globalTrackingMap.on('click', function () {
            window.location.href = "{{ route('maps.globe') }}";
        });
    });
</script>
@endpush
