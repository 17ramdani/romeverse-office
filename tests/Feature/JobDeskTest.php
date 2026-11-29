<?php

namespace Tests\Feature;

use Database\Seeders\OfficeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobDeskTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficeSeeder::class);
        config(['office.api_token' => 'secret-test']);
    }

    public function test_every_agent_has_a_job_desk(): void
    {
        $this->getJson('/api/jobdesk')
            ->assertOk()
            ->assertJsonCount(5, 'agents')
            ->assertJsonPath('agents.0.title', 'Project Manager')
            ->assertJsonPath('routing.frontend_ui.agents', ['cafu'])
            ->assertJsonPath('routing.backend_api.agents', ['raul', 'enzo']);
    }

    public function test_agent_job_desk_has_hermes_prompt(): void
    {
        $res = $this->getJson('/api/agents/raul/jobdesk')->assertOk();

        $prompt = $res->json('system_prompt');
        $this->assertStringContainsString('Kamu adalah Raul', $prompt);
        $this->assertStringContainsString('database: Database, migrasi & model', $prompt);
        $this->assertStringContainsString('Aturan kantor dari Rome', $prompt);
        $this->assertArrayHasKey('backend_api', $res->json('allowed_task_types'));
    }

    public function test_task_inside_job_desk_is_accepted(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/cafu', ['task' => 'Panel job desk', 'task_type' => 'frontend_ui'])
            ->assertOk()
            ->assertJsonPath('agent.task_type', 'frontend_ui');

        $this->assertDatabaseHas('agent_activities', ['task_type' => 'frontend_ui', 'source' => 'api']);
    }

    public function test_task_outside_job_desk_is_rejected_with_suggestion(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/natt', ['task' => 'Perbaiki bug login', 'task_type' => 'security'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['task_type'])
            ->assertJsonFragment(['task_type' => ['Tugas "Autentikasi, otorisasi & keamanan" di luar job desk Natt. Serahkan ke: Raul.']]);
    }

    public function test_task_without_type_is_rejected(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/peter', ['task' => 'Sesuatu'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['task_type']);
    }

    public function test_moving_room_without_task_still_works(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/peter', ['room' => 'meeting'])
            ->assertOk()
            ->assertJsonPath('agent.room', 'meeting');
    }
}
