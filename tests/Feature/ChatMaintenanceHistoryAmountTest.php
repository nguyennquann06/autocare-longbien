<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Services\CustomerContextService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatMaintenanceHistoryAmountTest extends TestCase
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

    public function test_history_shows_the_discounted_invoice_total_when_available(): void
    {
        $order = $this->completedOrder();
        $invoice = Invoice::create([
            'invoice_code' => 'TEST-INVOICE',
            'service_order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'subtotal' => 2500000,
            'discount_amount' => 400000,
            'total_amount' => 2100000,
            'issued_at' => now(),
        ]);

        $answer = app(CustomerContextService::class)
            ->answer(auth()->user(), 'Lịch sử bảo dưỡng của tôi');

        $this->assertStringContainsString('Tổng hóa đơn 2.100.000 đ', $answer['content']);
        $this->assertStringNotContainsString('2.500.000 đ', $answer['content']);
        $this->assertContains([
            'type' => 'INVOICE',
            'id' => $invoice->id,
            'title' => $invoice->invoice_code,
        ], $answer['sources']);

        $invoiceAnswer = app(CustomerContextService::class)
            ->answer(auth()->user(), 'Hóa đơn gần nhất của tôi');
        $this->assertStringContainsString('2.100.000 đ', $invoiceAnswer['content']);
    }

    public function test_history_labels_the_service_order_total_when_no_invoice_exists(): void
    {
        $this->completedOrder();

        $answer = app(CustomerContextService::class)
            ->answer(auth()->user(), 'Lịch sử bảo dưỡng của tôi');

        $this->assertStringContainsString('Tổng phiếu bảo dưỡng 2.500.000 đ', $answer['content']);
        $this->assertCount(1, $answer['sources']);
    }

    private function completedOrder(): ServiceOrder
    {
        return ServiceOrder::create([
            'order_code' => 'TEST-SERVICE-ORDER',
            'customer_id' => $this->vehicle->customer_id,
            'vehicle_id' => $this->vehicle->id,
            'status' => 'COMPLETED',
            'completed_at' => now(),
            'total_amount' => 2500000,
        ]);
    }
}
