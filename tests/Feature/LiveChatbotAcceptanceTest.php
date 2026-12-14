<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Role;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleBrand;
use App\Models\VehicleModel;
use App\Services\ChatService;
use App\Services\KnowledgeRetrievalService;
use Database\Seeders\OilPressureWarningSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveChatbotAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_ordinary_out_of_scope_cases_are_refused_before_retrieval(): void
    {
        $this->mock(KnowledgeRetrievalService::class)->shouldNotReceive('retrieve');

        $cases = $this->lockedCases();
        foreach (range(1, 8) as $number) {
            $id = sprintf('OP%02d', $number);
            $reply = app(ChatService::class)->reply($cases[$id]['question']);

            $this->assertSame('local_out_of_scope_refusal', $reply['mode'], $id);
            $this->assertSame([], $reply['sources'], $id);
            $this->assertSame([], $reply['actions'], $id);
        }
    }

    public function test_low_oil_pressure_warning_has_the_manufacturer_source_in_fallback(): void
    {
        config(['ai.mode' => 'test']);
        $this->seed(OilPressureWarningSeeder::class);

        $reply = app(ChatService::class)->reply($this->lockedCases()['KT01']['question']);

        $this->assertStringContainsString('dừng ở nơi an toàn', $reply['content']);
        $this->assertStringContainsString('tắt động cơ', $reply['content']);
        $this->assertSame('Hyundai', $reply['sources'][0]['source_name']);
        $this->assertStringContainsString(
            '2022-Santa-Fe-Owners-Manual.pdf',
            $reply['sources'][0]['source_url'],
        );
    }

    public function test_authenticated_low_oil_pressure_question_does_not_list_vehicles(): void
    {
        config(['ai.mode' => 'test']);
        $this->seed([RoleSeeder::class, OilPressureWarningSeeder::class]);

        $user = User::factory()->create([
            'role_id' => Role::where('code', 'CUSTOMER')->firstOrFail()->id,
        ]);
        $customer = Customer::create(['user_id' => $user->id, 'full_name' => $user->name]);
        $brand = VehicleBrand::create(['name' => 'Test brand']);
        $model = VehicleModel::create(['brand_id' => $brand->id, 'name' => 'Test model']);
        $vehicle = Vehicle::create([
            'customer_id' => $customer->id,
            'brand_id' => $brand->id,
            'model_id' => $model->id,
            'license_plate' => '30A-12345',
        ]);

        $chat = app(ChatService::class);
        $vehicleReply = $chat->reply('Liệt kê xe của tôi', $user);
        $reply = $chat->reply($this->lockedCases()['KT01']['question'], $user);

        $this->assertStringContainsString($vehicle->license_plate, $vehicleReply['content']);
        $this->assertStringNotContainsString($vehicle->license_plate, $reply['content']);
        $this->assertStringContainsString('tắt động cơ', $reply['content']);
        $this->assertSame('Hyundai', $reply['sources'][0]['source_name']);
    }

    private function lockedCases(): array
    {
        $fixture = require base_path('tests/Fixtures/ChatbotAcceptanceCases.php');

        return array_column($fixture['cases'], null, 'id');
    }
}
