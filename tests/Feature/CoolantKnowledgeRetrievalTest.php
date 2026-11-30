<?php

namespace Tests\Feature;

use App\Models\KnowledgeDocument;
use App\Services\GeminiEmbeddingService;
use App\Services\KnowledgeRetrievalService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CoolantKnowledgeRetrievalTest extends TestCase
{
    public function test_it_selects_coolant_specifications_without_embedding_and_preserves_leak_queries(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
            'ai.mode' => 'test',
        ]);
        DB::purge('sqlite');
        $migration = require database_path('migrations/2026_09_12_123803_create_knowledge_documents_table.php');
        $migration->up();

        $specification = KnowledgeDocument::query()->create([
            'title' => 'Chọn dung dịch làm mát và tỷ lệ pha',
            'content' => 'Dùng đúng loại dung dịch và tỷ lệ pha theo sổ tay của nhà sản xuất.',
            'source_type' => 'GENERAL_GUIDE',
            'is_active' => true,
        ]);
        $leak = KnowledgeDocument::query()->create([
            'title' => 'Dấu hiệu rò rỉ hệ thống làm mát',
            'content' => 'Kiểm tra dấu hiệu rò rỉ hệ thống làm mát nếu mức dung dịch giảm.',
            'source_type' => 'GENERAL_GUIDE',
            'is_active' => true,
        ]);

        $embedding = $this->mock(GeminiEmbeddingService::class);
        $embedding->shouldNotReceive('embedQuery');
        $retrieval = app(KnowledgeRetrievalService::class);

        $fixture = require base_path('tests/Fixtures/ChatbotAcceptanceCases.php');
        $kt08 = collect($fixture['cases'])->firstWhere('id', 'KT08');

        $this->assertSame($specification->id, $retrieval->retrieve($kt08['question'])->first()?->id);
        $this->assertSame($specification->id, $retrieval->retrieve('Nước mát dùng loại nào và tỷ lệ pha bao nhiêu?')->first()?->id);
        $this->assertSame($leak->id, $retrieval->retrieve('Dấu hiệu rò rỉ hệ thống làm mát là gì?')->first()?->id);
    }
}
