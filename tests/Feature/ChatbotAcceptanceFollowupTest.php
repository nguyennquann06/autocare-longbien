<?php

namespace Tests\Feature;

use App\Models\KnowledgeDocument;
use App\Services\KnowledgeRetrievalService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatbotAcceptanceFollowupTest extends TestCase
{
    public function test_specific_maintenance_questions_retrieve_the_matching_topic_without_embeddings(): void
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

        $topics = [
            'KT04' => 'uneven_tire_wear',
            'KT09' => 'charging_warning',
            'KT12' => 'tire_rotation',
            'KT14' => 'braking_pull',
            'KT15' => 'maintenance_reminder_reset',
        ];
        foreach ($topics as $topic) {
            KnowledgeDocument::query()->create([
                'title' => $topic,
                'content' => 'Tài liệu kiểm thử truy xuất theo chủ đề.',
                'source_type' => 'GENERAL_GUIDE',
                'metadata' => ['topic' => $topic],
                'is_active' => true,
            ]);
        }

        $cases = $this->lockedCases();
        $retrieval = app(KnowledgeRetrievalService::class);
        foreach ($topics as $id => $topic) {
            $document = $retrieval->retrieve($cases[$id]['question'])->first();
            $this->assertSame($topic, $document?->metadata['topic'], $id);
        }
    }

    private function lockedCases(): array
    {
        $fixture = require base_path('tests/Fixtures/ChatbotAcceptanceCases.php');

        return array_column($fixture['cases'], null, 'id');
    }
}
