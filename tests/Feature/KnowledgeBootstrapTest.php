<?php

namespace Tests\Feature;

use App\Models\KnowledgeDocument;
use App\Models\User;
use Database\Seeders\DemoAdminSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KnowledgeBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_knowledge_is_initialized_even_if_admin_exists(): void
    {
        config([
            'demo.admin.email' => 'knowledge-admin@example.test',
            'demo.admin.password' => 'test-only-password',
        ]);
        $this->seed(RoleSeeder::class);
        $this->seed(DemoAdminSeeder::class);
        $this->assertDatabaseCount('knowledge_documents', 0);

        $this->artisan('knowledge:bootstrap')->assertSuccessful();

        $count = KnowledgeDocument::where('is_active', true)->count();
        $this->assertGreaterThan(0, $count);
        $this->assertSame(1, User::count());
        $this->assertDatabaseCount('vehicles', 0);
        $this->assertDatabaseCount('appointments', 0);

        $this->artisan('knowledge:bootstrap')->assertSuccessful();
        $this->assertDatabaseCount('knowledge_documents', $count);
    }

    public function test_existing_active_knowledge_is_preserved(): void
    {
        $document = KnowledgeDocument::create([
            'title' => 'Existing knowledge',
            'content' => 'Manually maintained document.',
            'source_type' => 'GENERAL_GUIDE',
            'is_active' => true,
        ]);

        $this->artisan('knowledge:bootstrap')->assertSuccessful();

        $this->assertModelExists($document);
        $this->artisan('knowledge:bootstrap')->assertSuccessful();
        $this->assertDatabaseCount('knowledge_documents', 2);
    }
}
