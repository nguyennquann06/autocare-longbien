<?php

namespace Tests\Feature;

use App\Services\ChatService;
use App\Services\KnowledgeRetrievalService;
use Database\Seeders\OilPressureWarningSeeder;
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

    private function lockedCases(): array
    {
        $fixture = require base_path('tests/Fixtures/ChatbotAcceptanceCases.php');

        return array_column($fixture['cases'], null, 'id');
    }
}
