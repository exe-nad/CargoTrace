<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();

        // 1. Core Top Stat Cards (Filtered by customer if role is customer)
        $shipmentsQuery = Shipment::query()->forUser($user);

        $totalShipments = (clone $shipmentsQuery)->count();
        $inTransitCount = (clone $shipmentsQuery)->where('current_status', 'IN_TRANSIT')->count();
        $deliveredCount = (clone $shipmentsQuery)->where('current_status', 'DELIVERED')->count();
        $delayedCount = (clone $shipmentsQuery)->where('is_delayed', true)->count();

        $openExceptionsQuery = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING']);
        if ($user && $user->isCustomer()) {
            $openExceptionsQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }
        $openExceptionsCount = $openExceptionsQuery->count();

        // 2. Chart: Shipments by Status
        $statusCounts = [
            'in_transit' => $inTransitCount,
            'delivered' => $deliveredCount,
            'delayed' => $delayedCount,
            'open_exceptions' => $openExceptionsCount,
        ];

        // 3. Chart: Delay Rate by Carrier
        $carriers = Carrier::withCount(['shipments', 'shipments as delayed_shipments_count' => function ($q) use ($user) {
            $q->where('is_delayed', true);
            if ($user && $user->isCustomer()) {
                $q->where('customer_id', $user->id);
            }
        }])->get();

        $carrierDelayData = [];
        $totalDelayedAllCarriers = 0;
        foreach ($carriers as $carrier) {
            $delayed = $carrier->delayed_shipments_count;
            $carrierDelayData[] = [
                'name' => $carrier->name,
                'delayed_count' => $delayed,
                'total_shipments' => $carrier->shipments_count,
            ];
            $totalDelayedAllCarriers += $delayed;
        }

        // Calculate average delay rate percentage
        $averageDelayRate = $totalShipments > 0 ? round(($delayedCount / $totalShipments) * 100, 1) : 0.0;

        // 4. Map Preview Data (Active & recent shipments with full route coordinates & mode telemetry)
        $mapShipments = (clone $shipmentsQuery)
            ->with(['origin', 'destination', 'currentLocation', 'carrier', 'customer', 'trackingEvents', 'exceptions'])
            ->whereIn('current_status', ['IN_TRANSIT', 'PICKED_UP', 'BOOKED', 'DELIVERED'])
            ->latest()
            ->limit(12)
            ->get()
            ->map(fn ($s) => $s->toMapRoutePayload())
            ->values();

        // 5. Recent Shipments Table (Slide 10 & Mockup)
        $filters = $request->only(['search', 'status', 'carrier_id', 'is_delayed']);
        $recentShipments = $this->shipmentService->getPaginatedShipments($filters, 7, $user);

        // 6. Header Notifications & Unread Count
        $notifications = $user ? $user->notifications()->latest()->limit(5)->get() : collect();
        $unreadNotificationCount = $user ? $user->notifications()->where('is_read', false)->count() : 0;

        // 7. Admin Monitoring: Customer Login History
        $customersList = collect();
        $customerLoginHistory = collect();
        $selectedLoginCustomerId = $request->filled('login_customer_id') ? (int) $request->input('login_customer_id') : null;

        if ($user && $user->isAdmin()) {
            $customersList = User::where('role', 'customer')->orderBy('name')->get();
            $customerLoginHistory = AuditLog::with('user')
                ->whereIn('action', ['LOGIN_SUCCESS', 'API_LOGIN'])
                ->whereHas('user', function ($q) use ($selectedLoginCustomerId) {
                    $q->where('role', 'customer');
                    if ($selectedLoginCustomerId) {
                        $q->where('id', $selectedLoginCustomerId);
                    }
                })
                ->latest('created_at')
                ->limit(8)
                ->get();
        }

        return view('dashboard.index', compact(
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'statusCounts',
            'carrierDelayData',
            'averageDelayRate',
            'mapShipments',
            'recentShipments',
            'notifications',
            'unreadNotificationCount',
            'customersList',
            'customerLoginHistory',
            'selectedLoginCustomerId'
        ));
    }
}
