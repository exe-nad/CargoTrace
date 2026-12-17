<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    /**
     * Create and record a new shipment exception.
     */
    public function createException(Shipment $shipment, array $data, ?User $actor = null): ShipmentException
    {
        $validTypes = [
            'CUSTOMS_HOLD',
            'WEATHER_DELAY',
            'PORT_CONGESTION',
            'DAMAGED',
            'MISROUTED',
            'DOCUMENTATION_ISSUE',
        ];

        if (!in_array($data['exception_type'], $validTypes, true)) {
            throw ValidationException::withMessages([
                'exception_type' => 'Invalid exception type provided.',
            ]);
        }

        $exception = ShipmentException::create([
            'shipment_id' => $shipment->id,
            'exception_type' => $data['exception_type'],
            'severity' => $data['severity'] ?? 'MEDIUM',
            'status' => 'OPEN',
            'description' => $data['description'],
            'detected_at' => $data['detected_at'] ?? now(),
        ]);

        // Automatically mark shipment as delayed if critical or high
        if (in_array($exception->severity, ['HIGH', 'CRITICAL']) && !$shipment->is_delayed) {
            $shipment->update([
                'is_delayed' => true,
                'delay_severity' => $exception->severity === 'CRITICAL' ? 'HIGH' : $exception->severity,
            ]);
        }

        // Log exception checkpoint on timeline so map & route reflect the incident immediately
        $loc = $shipment->currentLocation ?? $shipment->origin;
        TrackingEvent::create([
            'shipment_id' => $shipment->id,
            'location_id' => $loc?->id,
            'event_type' => 'EXCEPTION',
            'status' => $shipment->current_status,
            'location_name' => $loc?->name ?? 'In Transit Route',
            'latitude' => $loc?->latitude,
            'longitude' => $loc?->longitude,
            'description' => sprintf(
                '[%s - %s] %s',
                str_replace('_', ' ', $exception->exception_type),
                $exception->severity,
                $exception->description
            ),
            'is_exception' => true,
            'event_time' => $exception->detected_at ?? now(),
            'created_by' => $actor?->id ?? auth()->id(),
        ]);

        // Notify customer
        if ($shipment->customer) {
            Notification::create([
                'user_id' => $shipment->customer_id,
                'title' => 'Shipment Alert: ' . str_replace('_', ' ', $exception->exception_type),
                'message' => sprintf(
                    'An exception was flagged for shipment #%s: %s',
                    $shipment->shipment_number,
                    $exception->description
                ),
                'type' => 'danger',
                'link' => route('tracking.show', $shipment->shipment_number),
            ]);
        }

        $this->auditService->log('CREATE_EXCEPTION', $exception, null, $exception->toArray(), $actor);

        return $exception;
    }

    /**
     * Update exception status (e.g. OPEN -> INVESTIGATING -> RESOLVED).
     */
    public function updateStatus(
        ShipmentException $exception,
        string $newStatus,
        ?string $resolutionNotes = null,
        ?User $actor = null,
        bool $normalizeShipment = true
    ): ShipmentException {
        $validStatuses = ['OPEN', 'INVESTIGATING', 'RESOLVED'];

        if (!in_array($newStatus, $validStatuses, true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid exception status.',
            ]);
        }

        $oldValues = $exception->toArray();
        $updates = ['status' => $newStatus];

        if ($newStatus === 'RESOLVED') {
            $updates['resolved_at'] = now();
            $updates['resolved_by'] = $actor?->id ?? auth()->id();
            if ($resolutionNotes) {
                $updates['resolution_notes'] = $resolutionNotes;
            }
        } elseif ($exception->status === 'RESOLVED') {
            $updates['resolved_at'] = null;
            $updates['resolved_by'] = null;
        }

        $exception->update($updates);

        if ($newStatus === 'RESOLVED') {
            $shipment = $exception->shipment;

            // Check if there are other open exceptions remaining on this shipment
            $hasRemainingOpen = ShipmentException::where('shipment_id', $exception->shipment_id)
                ->whereIn('status', ['OPEN', 'INVESTIGATING'])
                ->exists();

            if (!$hasRemainingOpen && $shipment) {
                $canClearDelay = $normalizeShipment
                    || ($shipment->estimated_arrival && $shipment->expected_arrival && $shipment->estimated_arrival->lte($shipment->expected_arrival));

                if ($canClearDelay && ($shipment->is_delayed || $shipment->delay_severity !== 'NONE')) {
                    $shipmentUpdates = [
                        'is_delayed' => false,
                        'delay_hours' => 0,
                        'delay_severity' => 'NONE',
                    ];
                    if ($shipment->expected_arrival && $shipment->estimated_arrival && $shipment->estimated_arrival->gt($shipment->expected_arrival)) {
                        $shipmentUpdates['estimated_arrival'] = $shipment->expected_arrival;
                    }
                    $shipment->update($shipmentUpdates);
                }

                // Append a clean normal checkpoint so timeline & map confirm normal operations resumed
                $loc = $shipment->currentLocation ?? $shipment->origin;
                TrackingEvent::create([
                    'shipment_id' => $shipment->id,
                    'location_id' => $loc?->id,
                    'event_type' => 'CHECKPOINT',
                    'status' => $shipment->current_status,
                    'location_name' => $loc?->name ?? 'Operations Center',
                    'latitude' => $loc?->latitude,
                    'longitude' => $loc?->longitude,
                    'description' => sprintf(
                        'Kendala %s telah diselesaikan (%s). Pengiriman kembali berjalan normal.',
                        str_replace('_', ' ', $exception->exception_type),
                        $resolutionNotes ?? 'Resolved by operations team'
                    ),
                    'is_exception' => false,
                    'event_time' => now(),
                    'created_by' => $actor?->id ?? auth()->id(),
                ]);
            }

            // Notify customer of resolution
            if ($shipment && $shipment->customer) {
                Notification::create([
                    'user_id' => $shipment->customer_id,
                    'title' => 'Exception Resolved: ' . str_replace('_', ' ', $exception->exception_type),
                    'message' => sprintf(
                        'Kendala pada pengiriman #%s telah diselesaikan dan paket kembali normal. Catatan: %s',
                        $shipment->shipment_number,
                        $resolutionNotes ?? 'Resolved by operations team.'
                    ),
                    'type' => 'success',
                    'link' => route('tracking.show', $shipment->shipment_number),
                ]);
            }
        }

        $this->auditService->log('UPDATE_EXCEPTION_STATUS', $exception, $oldValues, $exception->toArray(), $actor);

        return $exception->fresh();
    }
}
