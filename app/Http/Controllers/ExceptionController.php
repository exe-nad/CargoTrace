<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(
        protected ExceptionService $exceptionService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $baseQuery = ShipmentException::with(['shipment.carrier', 'shipment.customer', 'resolver']);

        if ($user && $user->isCustomer()) {
            $baseQuery->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        // Dynamic live counters across user's visible exceptions
        $totalOpen = (clone $baseQuery)->where('status', 'OPEN')->count();
        $totalInvestigating = (clone $baseQuery)->where('status', 'INVESTIGATING')->count();
        $totalResolved = (clone $baseQuery)->where('status', 'RESOLVED')->count();

        $query = clone $baseQuery;

        if ($request->filled('shipment_id')) {
            $query->where('shipment_id', (int) $request->shipment_id);
        }

        if ($request->filled('type')) {
            $query->where('exception_type', $request->type);
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->severity);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exceptions = $query->latest('detected_at')->paginate(15)->withQueryString();

        $availableShipments = ($user && $user->canManageShipments())
            ? Shipment::with(['carrier', 'origin', 'destination'])
                ->orderByRaw("CASE WHEN current_status = 'DELIVERED' THEN 1 ELSE 0 END")
                ->latest()
                ->get()
            : collect();

        return view('exceptions.index', compact(
            'exceptions',
            'totalOpen',
            'totalInvestigating',
            'totalResolved',
            'availableShipments'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->canManageShipments()) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'shipment_id' => ['required', 'exists:shipments,id'],
            'exception_type' => ['required', 'in:CUSTOMS_HOLD,WEATHER_DELAY,PORT_CONGESTION,DAMAGED,MISROUTED,DOCUMENTATION_ISSUE'],
            'severity' => ['required', 'in:LOW,MEDIUM,HIGH,CRITICAL'],
            'description' => ['required', 'string', 'max:1000'],
            'detected_at' => ['nullable', 'date'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $this->exceptionService->createException($shipment, $validated, $user);

        return back()->with('success', 'Exception logged and priority alert registered.');
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->canManageShipments()) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:OPEN,INVESTIGATING,RESOLVED'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
            'normalize_shipment' => ['nullable', 'boolean'],
        ]);

        $exception = ShipmentException::findOrFail($id);
        $normalize = $request->has('normalize_shipment')
            ? $request->boolean('normalize_shipment')
            : ($validated['status'] === 'RESOLVED');

        $this->exceptionService->updateStatus(
            $exception,
            $validated['status'],
            $validated['resolution_notes'] ?? null,
            $user,
            $normalize
        );

        $msg = $validated['status'] === 'RESOLVED'
            ? sprintf('Kendala #%d berhasil diselesaikan (RESOLVED) dan status pengiriman diperbarui.', $exception->id)
            : sprintf('Exception #%d status updated to %s.', $exception->id, $validated['status']);

        return back()->with('success', $msg);
    }
}
