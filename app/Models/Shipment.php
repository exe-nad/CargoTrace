<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use HasFactory;

    // Allowed status transitions as per Slide 6
    public const STATUS_FLOW = [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [], // Terminal status: cannot revert without admin procedure
    ];

    protected $fillable = [
        'shipment_number',
        'customer_id',
        'carrier_id',
        'origin_id',
        'destination_id',
        'current_location_id',
        'cargo_type',
        'total_weight',
        'total_volume',
        'expected_departure',
        'actual_departure',
        'expected_arrival',
        'estimated_arrival',
        'actual_arrival',
        'current_status',
        'is_delayed',
        'delay_hours',
        'delay_severity',
        'group_scenario',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'expected_departure' => 'datetime',
            'actual_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_arrival' => 'datetime',
            'is_delayed' => 'boolean',
            'total_weight' => 'float',
            'total_volume' => 'float',
            'delay_hours' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function currentLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('event_time', 'asc');
    }

    public function latestTrackingEvent(): HasOne
    {
        return $this->hasOne(TrackingEvent::class)->latestOfMany('event_time');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->orderBy('detected_at', 'desc');
    }

    public function openExceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class)->whereIn('status', ['OPEN', 'INVESTIGATING']);
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        $current = $this->current_status;
        $allowed = self::STATUS_FLOW[$current] ?? [];
        return in_array($targetStatus, $allowed, true);
    }

    public function isTerminal(): bool
    {
        return $this->current_status === 'DELIVERED';
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->isCustomer()) {
            return $query->where('customer_id', $user->id);
        }
        return $query;
    }

    public function scopeInTransit(Builder $query): Builder
    {
        return $query->where('current_status', 'IN_TRANSIT');
    }

    public function scopeDelivered(Builder $query): Builder
    {
        return $query->where('current_status', 'DELIVERED');
    }

    public function scopeDelayed(Builder $query): Builder
    {
        return $query->where('is_delayed', true);
    }

    /**
     * Determine primary transport mode ('sea', 'air', 'land') for telemetry visualization.
     */
    public function getTransportMode(): string
    {
        $service = strtolower($this->carrier?->service_type ?? '');
        $carrierName = strtolower($this->carrier?->name ?? '');
        $notes = strtolower($this->notes ?? '');
        $originType = strtolower($this->origin?->type ?? '');
        $destType = strtolower($this->destination?->type ?? '');

        if ((str_contains($service, 'air') && !str_contains($service, 'ocean')) || str_contains($carrierName, 'dhl') || str_contains($notes, 'air freight')) {
            return 'air';
        }

        if (str_contains($service, 'rail') || str_contains($service, 'road') || str_contains($service, 'overland') || str_contains($service, 'truck') || str_contains($service, 'heavy')) {
            return 'land';
        }

        if (str_contains($service, 'ocean') || str_contains($service, 'marine') || str_contains($service, 'sea') || str_contains($notes, 'maritime') || ($originType === 'port' && $destType === 'port')) {
            return 'sea';
        }

        if ($originType === 'port' || $destType === 'port') {
            return 'sea';
        }

        return 'land';
    }

    /**
     * Build rich map route payload for 2D Leaflet map bubbles and 3D First-Person Navigation.
     */
    public function toMapRoutePayload(): array
    {
        $mode = $this->getTransportMode();
        $modeLabels = [
            'sea' => 'Jalur Laut (Kapal Kargo)',
            'air' => 'Jalur Udara (Pesawat Kargo)',
            'land' => 'Jalur Darat (Truck Cargo)',
        ];

        $waypoints = [];

        if ($this->origin) {
            $waypoints[] = [
                'type' => 'ORIGIN',
                'label' => 'Origin: ' . $this->origin->name,
                'lat' => (float) $this->origin->latitude,
                'lng' => (float) $this->origin->longitude,
                'city' => $this->origin->city,
                'time' => $this->expected_departure?->format('M d, Y H:i'),
                'desc' => 'Titik keberangkatan kargo.',
            ];
        }

        foreach ($this->trackingEvents as $event) {
            if ($event->latitude && $event->longitude) {
                $waypoints[] = [
                    'type' => $event->is_exception ? 'EXCEPTION' : 'WAYPOINT',
                    'label' => $event->location_name ?? $event->event_type,
                    'lat' => (float) $event->latitude,
                    'lng' => (float) $event->longitude,
                    'city' => $event->location_name ?? 'En Route',
                    'time' => $event->event_time?->format('M d, Y H:i'),
                    'status' => $event->status,
                    'desc' => $event->description,
                ];
            }
        }

        if ($this->destination) {
            $waypoints[] = [
                'type' => 'DESTINATION',
                'label' => 'Destination: ' . $this->destination->name,
                'lat' => (float) $this->destination->latitude,
                'lng' => (float) $this->destination->longitude,
                'city' => $this->destination->city,
                'time' => $this->estimated_arrival?->format('M d, Y H:i'),
                'desc' => 'Titik tujuan akhir pengiriman.',
            ];
        }

        $openExc = $this->exceptions->whereIn('status', ['OPEN', 'INVESTIGATING'])->first();
        $openExcCount = $this->exceptions->whereIn('status', ['OPEN', 'INVESTIGATING'])->count();

        $currentLoc = $this->currentLocation ?? $this->origin;

        return [
            'id' => $this->id,
            'number' => $this->shipment_number,
            'status' => $this->current_status,
            'status_label' => str_replace('_', ' ', $this->current_status),
            'is_delayed' => (bool) $this->is_delayed,
            'delay_hours' => (float) $this->delay_hours,
            'delay_severity' => $this->delay_severity,
            'cargo_type' => $this->cargo_type,
            'carrier_name' => $this->carrier?->name ?? 'Assigned Carrier',
            'carrier_service' => $this->carrier?->service_type ?? 'Freight',
            'customer_name' => $this->customer?->company_name ?? $this->customer?->name ?? 'Consignee',
            'transport_mode' => $mode,
            'transport_label' => $modeLabels[$mode],
            'origin' => $this->origin ? [
                'name' => $this->origin->name,
                'city' => $this->origin->city,
                'country' => $this->origin->country,
                'lat' => (float) $this->origin->latitude,
                'lng' => (float) $this->origin->longitude,
                'time' => $this->expected_departure?->format('M d, Y H:i'),
            ] : null,
            'destination' => $this->destination ? [
                'name' => $this->destination->name,
                'city' => $this->destination->city,
                'country' => $this->destination->country,
                'lat' => (float) $this->destination->latitude,
                'lng' => (float) $this->destination->longitude,
                'time' => $this->estimated_arrival?->format('M d, Y H:i'),
            ] : null,
            'current' => $currentLoc ? [
                'name' => $currentLoc->name,
                'city' => $currentLoc->city,
                'lat' => (float) $currentLoc->latitude,
                'lng' => (float) $currentLoc->longitude,
            ] : null,
            'waypoints' => $waypoints,
            'exception' => [
                'has_exception' => $openExcCount > 0 || $this->is_delayed,
                'count' => $openExcCount,
                'type' => $openExc ? str_replace('_', ' ', $openExc->exception_type) : ($this->is_delayed ? 'TRANSIT DELAY' : 'NONE'),
                'severity' => $openExc ? $openExc->severity : ($this->is_delayed ? $this->delay_severity : 'NONE'),
                'description' => $openExc?->description ?? ($this->is_delayed ? "Keterlambatan estimasi +{$this->delay_hours} jam dari SLA." : 'Tidak ada kendala operasional. Perjalanan lancar.'),
            ],
            'detail_url' => route('tracking.show', $this->shipment_number),
        ];
    }
}
