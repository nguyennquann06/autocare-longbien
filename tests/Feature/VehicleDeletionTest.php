<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleDeletionTest extends TestCase
{
    use RefreshDatabase;

    private Vehicle $vehicle;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $user = User::factory()->create([
            'role_id' => Role::where('code', 'CUSTOMER')->firstOrFail()->id,
        ]);
        $customer = Customer::create(['user_id' => $user->id, 'full_name' => $user->name]);
        $brand = VehicleBrand::create(['name' => 'Test brand']);
        $model = VehicleModel::create(['brand_id' => $brand->id, 'name' => 'Test model']);
        $this->vehicle = Vehicle::create([
            'customer_id' => $customer->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'license_plate' => '30A-12345',
        ]);

        $this->actingAs($user);
    }

    public function test_vehicle_with_an_appointment_is_kept(): void
    {
        $appointment = Appointment::create([
            'appointment_code' => 'TEST-APPOINTMENT',
            'customer_id' => $this->vehicle->customer_id,
            'vehicle_id' => $this->vehicle->id,
            'contact_name' => 'Test customer',
            'contact_phone' => '0900000000',
            'appointment_date' => now()->toDateString(),
            'appointment_time' => '09:00:00',
        ]);

        $this->delete(route('vehicles.destroy', $this->vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($this->vehicle);
        $this->assertModelExists($appointment);
    }

    public function test_vehicle_with_a_service_order_is_kept(): void
    {
        $order = ServiceOrder::create([
            'order_code' => 'TEST-SERVICE-ORDER',
            'customer_id' => $this->vehicle->customer_id,
            'vehicle_id' => $this->vehicle->id,
        ]);

        $this->delete(route('vehicles.destroy', $this->vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHas('error');

        $this->assertModelExists($this->vehicle);
        $this->assertModelExists($order);
    }

    public function test_vehicle_without_history_can_be_deleted(): void
    {
        $this->delete(route('vehicles.destroy', $this->vehicle))
            ->assertRedirect(route('vehicles.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($this->vehicle);
    }
}
