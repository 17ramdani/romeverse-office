<?php

namespace Tests\Feature;

use App\Models\Agent;
use Database\Seeders\OfficeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficeSeeder::class);
        config(['office.api_token' => 'secret-test']);
    }

    public function test_scene_contains_design_data(): void
    {
        $this->getJson('/api/office')
            ->assertOk()
            ->assertJsonPath('building.width', 28)
            ->assertJsonPath('building.depth', 16)
            ->assertJsonCount(6, 'rooms')
            ->assertJsonCount(5, 'agents')
            ->assertJsonPath('materials.oak.hex', '#c59a6c')
            ->assertJsonPath('agents.0.look.outfit', 'blazer')
            ->assertJsonPath('agents.4.look.hair', 'ponytail');
    }

    public function test_public_office_renders_without_login(): void
    {
        $this->withoutVite()->get('/')->assertOk()->assertSee('Romeverse')->assertDontSee('Simpan &amp; pindahkan', false);
    }

    public function test_public_office_cannot_move_agents(): void
    {
        $this->patchJson('/office/agents/peter', ['room' => 'meeting'])->assertNotFound();
    }

    public function test_hermes_needs_token(): void
    {
        $this->patchJson('/api/agents/peter', ['room' => 'meeting'])->assertUnauthorized();
    }

    public function test_hermes_moves_agent_to_free_spot(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/natt', ['room' => 'meeting', 'task' => 'Review QA', 'task_type' => 'qa_testing'])
            ->assertOk()
            ->assertJsonPath('agent.room', 'meeting')
            ->assertJsonPath('agent.status', 'meeting')
            ->assertJsonPath('agent.task', 'Review QA');

        $this->withToken('secret-test')->patchJson('/api/agents/peter', ['room' => 'meeting'])->assertOk();

        $natt = Agent::where('slug', 'natt')->first();
        $peter = Agent::where('slug', 'peter')->first();
        $this->assertFalse($natt->pos_x === $peter->pos_x && $natt->pos_z === $peter->pos_z);
        $this->assertDatabaseCount('agent_activities', 2);
    }

    public function test_invalid_room_is_rejected(): void
    {
        $this->withToken('secret-test')
            ->patchJson('/api/agents/peter', ['room' => 'rooftop'])
            ->assertUnprocessable();
    }
}
