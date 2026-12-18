<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_view_another_customers_shipment(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $customerB = User::factory()->create(['role' => 'customer']);

        $carrier = Carrier::create(['code' => 'CAR1', 'name' => 'FastShip']);
        $origin = Location::create(['code' => 'L1', 'name' => 'Port A', 'city' => 'City A', 'country' => 'USA', 'latitude' => 10, 'longitude' => 20]);
        $dest = Location::create(['code' => 'L2', 'name' => 'Port B', 'city' => 'City B', 'country' => 'USA', 'latitude' => 30, 'longitude' => 40]);

        $shipmentB = Shipment::create([
            'shipment_number' => 'SHP-CUST-B',
            'customer_id' => $customerB->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Goods',
            'total_weight' => 100,
            'total_volume' => 1,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(2),
            'estimated_arrival' => Carbon::now()->addDays(2),
            'current_status' => 'IN_TRANSIT',
        ]);

        // Customer A attempts to view Customer B's shipment
        $response = $this->actingAs($customerA)->get('/shipments/' . $shipmentB->id);
        $response->assertStatus(403);
    }

    public function test_customer_can_view_own_shipment(): void
    {
        $customerA = User::factory()->create(['role' => 'customer']);
        $carrier = Carrier::create(['code' => 'CAR2', 'name' => 'CargoPro']);
        $origin = Location::create(['code' => 'L3', 'name' => 'Port C', 'city' => 'City C', 'country' => 'USA', 'latitude' => 10, 'longitude' => 20]);
        $dest = Location::create(['code' => 'L4', 'name' => 'Port D', 'city' => 'City D', 'country' => 'USA', 'latitude' => 30, 'longitude' => 40]);

        $shipmentA = Shipment::create([
            'shipment_number' => 'SHP-CUST-A',
            'customer_id' => $customerA->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Goods',
            'total_weight' => 100,
            'total_volume' => 1,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(2),
            'estimated_arrival' => Carbon::now()->addDays(2),
            'current_status' => 'IN_TRANSIT',
        ]);

        $response = $this->actingAs($customerA)->get('/shipments/' . $shipmentA->id);
        $response->assertStatus(200);
        $response->assertSee('SHP-CUST-A');
    }

    public function test_non_admin_cannot_access_audit_logs(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $operator = User::factory()->create(['role' => 'operator']);

        $this->actingAs($customer)->get('/audit-logs')->assertStatus(403);
        $this->actingAs($operator)->get('/audit-logs')->assertStatus(403);
    }

    public function test_customer_only_sees_own_exception_count_and_not_global_exceptions(): void
    {
        $customerClean = User::factory()->create(['role' => 'customer']);
        $customerAffected = User::factory()->create(['role' => 'customer']);

        $carrier = Carrier::create(['code' => 'CAR-EX', 'name' => 'OceanLine']);
        $origin = Location::create(['code' => 'EX-O', 'name' => 'Port O', 'city' => 'Origin', 'country' => 'ID', 'latitude' => 1, 'longitude' => 101]);
        $dest = Location::create(['code' => 'EX-D', 'name' => 'Port D', 'city' => 'Dest', 'country' => 'SG', 'latitude' => 2, 'longitude' => 103]);

        $cleanShipment = Shipment::create([
            'shipment_number' => 'SHP-CLEAN-01',
            'customer_id' => $customerClean->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Textiles',
            'total_weight' => 100,
            'total_volume' => 2,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(3),
            'estimated_arrival' => Carbon::now()->addDays(3),
            'current_status' => 'IN_TRANSIT',
        ]);

        $affectedShipment = Shipment::create([
            'shipment_number' => 'SHP-AFFECT-01',
            'customer_id' => $customerAffected->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Electronics',
            'total_weight' => 200,
            'total_volume' => 3,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(3),
            'estimated_arrival' => Carbon::now()->addDays(5),
            'current_status' => 'IN_TRANSIT',
            'is_delayed' => true,
        ]);

        ShipmentException::create([
            'shipment_id' => $affectedShipment->id,
            'exception_type' => 'CUSTOMS_HOLD',
            'severity' => 'HIGH',
            'status' => 'OPEN',
            'description' => 'Pending manifest review at destination customs.',
            'detected_at' => Carbon::now(),
        ]);

        // Clean customer should see 0 open incidents and must NOT see the other customer's exception
        $cleanRes = $this->actingAs($customerClean)->get('/exceptions');
        $cleanRes->assertStatus(200);
        $cleanRes->assertViewHas('totalOpen', 0);
        $cleanRes->assertDontSee('Pending manifest review at destination customs.');

        // Affected customer sees their 1 open incident
        $affectedRes = $this->actingAs($customerAffected)->get('/exceptions');
        $affectedRes->assertStatus(200);
        $affectedRes->assertViewHas('totalOpen', 1);
        $affectedRes->assertSee('Pending manifest review at destination customs.');
    }

    public function test_operator_can_report_and_resolve_exception_to_restore_normal_status(): void
    {
        $operator = User::factory()->create(['role' => 'operator']);
        $customer = User::factory()->create(['role' => 'customer']);

        $carrier = Carrier::create(['code' => 'CAR-OP', 'name' => 'FastCargo']);
        $origin = Location::create(['code' => 'OP-O', 'name' => 'Origin Hub', 'city' => 'Jakarta', 'country' => 'ID', 'latitude' => -6.1, 'longitude' => 106.8]);
        $dest = Location::create(['code' => 'OP-D', 'name' => 'Dest Hub', 'city' => 'Surabaya', 'country' => 'ID', 'latitude' => -7.2, 'longitude' => 112.7]);

        $shipment = Shipment::create([
            'shipment_number' => 'SHP-OP-FLOW',
            'customer_id' => $customer->id,
            'carrier_id' => $carrier->id,
            'origin_id' => $origin->id,
            'destination_id' => $dest->id,
            'cargo_type' => 'Machinery',
            'total_weight' => 500,
            'total_volume' => 5,
            'expected_departure' => Carbon::now(),
            'expected_arrival' => Carbon::now()->addDays(2),
            'estimated_arrival' => Carbon::now()->addDays(2),
            'current_status' => 'IN_TRANSIT',
            'is_delayed' => false,
        ]);

        // 1. Operator reports a HIGH severity exception
        $this->actingAs($operator)->post('/exceptions', [
            'shipment_id' => $shipment->id,
            'exception_type' => 'WEATHER_DELAY',
            'severity' => 'HIGH',
            'description' => 'Badai gelombang tinggi di selat.',
        ])->assertRedirect();

        $shipment->refresh();
        $this->assertTrue((bool) $shipment->is_delayed);

        $exception = ShipmentException::where('shipment_id', $shipment->id)->first();
        $this->assertNotNull($exception);
        $this->assertSame('OPEN', $exception->status);

        // 2. Operator resolves and normalizes the shipment
        $this->actingAs($operator)->post("/exceptions/{$exception->id}/status", [
            'status' => 'RESOLVED',
            'normalize_shipment' => '1',
            'resolution_notes' => 'Cuaca kembali tenang dan kapal melanjutkan rute normal.',
        ])->assertRedirect();

        $exception->refresh();
        $shipment->refresh();

        $this->assertSame('RESOLVED', $exception->status);
        $this->assertFalse((bool) $shipment->is_delayed);
        $this->assertSame('NONE', $shipment->delay_severity);

        // Counter reflects 0 open and 1 resolved
        $res = $this->actingAs($operator)->get('/exceptions');
        $res->assertViewHas('totalOpen', 0);
        $res->assertViewHas('totalResolved', 1);
    }

    public function test_admin_can_monitor_selected_customer_login_history(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $targetCustomer = User::factory()->create([
            'role' => 'customer',
            'name' => 'David Miller',
            'email' => 'david.livecoding@example.com',
            'password' => bcrypt('password123'),
        ]);
        $otherCustomer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Other Customer',
            'email' => 'other@example.com',
            'password' => bcrypt('password123'),
        ]);

        // Both customers log in through /login
        $this->post('/login', ['email' => $targetCustomer->email, 'password' => 'password123'])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => $otherCustomer->email, 'password' => 'password123'])->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');

        // Admin views filtered customer login history on /audit-logs
        $auditRes = $this->actingAs($admin)->get('/audit-logs?customer_id=' . $targetCustomer->id);
        $auditRes->assertStatus(200);
        $auditRes->assertSee('Riwayat Login Customer (Live Monitoring)');
        $auditRes->assertSee('david.livecoding@example.com');
        $auditRes->assertViewHas('customerLoginSuccessCount', 1);
        $auditRes->assertViewHas('customerLoginLogs', function ($logs) use ($targetCustomer) {
            return $logs->count() === 2 && $logs->every(fn ($log) => $log->user_id === $targetCustomer->id);
        });

        // Admin also sees customer login history directly on /dashboard
        $dashRes = $this->actingAs($admin)->get('/dashboard?login_customer_id=' . $targetCustomer->id);
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Riwayat Login Customer Terbaru');
        $dashRes->assertSee('david.livecoding@example.com');
        $dashRes->assertViewHas('customerLoginHistory', function ($logs) use ($targetCustomer) {
            return $logs->count() === 1 && $logs->every(fn ($log) => $log->user_id === $targetCustomer->id);
        });
    }
}
