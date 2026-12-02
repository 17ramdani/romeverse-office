<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\ApiToken;
use App\Models\Command;
use App\Models\Setting;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\OfficeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HqTest extends TestCase
{
    use RefreshDatabase;

    private string $hq;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OfficeSeeder::class);
        config(['office.api_token' => 'secret-test', 'office.telegram.token' => '', 'office.telegram.webhook_secret' => 'hook-secret']);
        Http::fake();
        $this->withoutVite();
        $this->hq = 'http://'.config('office.hq_domain');
    }

    private function plan(): array
    {
        return [
            'summary' => 'Web kesehatan interaktif',
            'features' => ['Kalkulator BMI'],
            'estimate' => '±1 sesi',
            'steps' => [
                ['agent' => 'raul', 'task_type' => 'backend_api', 'title' => 'API BMI', 'estimate_minutes' => 30],
                ['agent' => 'natt', 'task_type' => 'qa_testing', 'title' => 'Tes BMI'],
            ],
        ];
    }

    public function test_hq_requires_login(): void
    {
        $this->get($this->hq.'/')->assertRedirect(route('hq.login'));
        $this->get($this->hq.'/login')->assertOk()->assertSee('Romeverse HQ');
    }

    public function test_login_and_every_page_renders(): void
    {
        $user = User::factory()->create(['password' => bcrypt('kata-sandi-panjang')]);
        $this->post($this->hq.'/login', ['email' => $user->email, 'password' => 'kata-sandi-panjang'])->assertRedirect(route('hq.dashboard'));

        $c = Command::create(['title' => 'Web kesehatan', 'body' => 'buatkan web kesehatan', 'status' => 'draft', 'source' => 'web']);
        $this->withToken('secret-test')->postJson('/api/hq/commands/'.$c->id.'/plan', $this->plan())->assertCreated();

        foreach (['/', '/perintah', '/perintah/'.$c->id, '/papan', '/papan?per=agent', '/laporan', '/laporan?tab=proyek', '/agent', '/agent/natt', '/pengaturan'] as $url) {
            $this->get($this->hq.$url)->assertOk();
        }
        $this->getJson($this->hq.'/live')->assertOk()->assertJsonStructure(['parts' => ['agents', 'pending', 'feed', 'quota', 'tokens', 'commands']]);
    }

    public function test_command_plan_approve_run_finish_flow(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post($this->hq.'/perintah', ['body' => "Buatkan web kesehatan interaktif\nada kalkulator BMI"])->assertRedirect();
        $c = Command::firstOrFail();
        $this->assertSame('draft', $c->status);
        $this->assertSame('Buatkan web kesehatan interaktif', $c->title);

        // Natt tidak boleh menulis API (job desk)
        $bad = $this->plan();
        $bad['steps'][0]['agent'] = 'natt';
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $bad)->assertUnprocessable();

        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $this->plan())->assertCreated();
        $this->assertSame('waiting', $c->fresh()->status);
        $this->get($this->hq.'/')->assertSee('Menunggu persetujuanmu');

        $this->post($this->hq."/perintah/{$c->id}/setujui")->assertRedirect();
        $this->assertSame('working', $c->fresh()->status);
        $this->assertSame(2, Task::count());

        $next = $this->withToken('secret-test')->getJson('/api/hq/queue/next')->assertOk()->assertJsonPath('task.agent', 'raul')->json('task.id');
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$next}/start")->assertOk();
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$next}/log", ['kind' => 'write', 'message' => 'app/Http/Controllers/BmiController.php'])->assertCreated();
        $this->get($this->hq."/tugas/{$next}")->assertOk()->assertSee('BmiController.php');
        $this->getJson($this->hq."/tugas/{$next}/live")->assertOk()->assertJsonPath('running', true);

        // satu per satu: tugas kedua belum boleh jalan
        $this->withToken('secret-test')->getJson('/api/hq/queue/next')->assertJsonPath('task', null);

        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$next}/finish", [
            'status' => 'done', 'summary' => 'API selesai', 'files' => [['path' => 'routes/api.php', 'add' => 4, 'del' => 0]],
            'tokens_in' => 1000, 'tokens_out' => 200,
        ])->assertOk();

        $qa = $this->withToken('secret-test')->getJson('/api/hq/queue/next')->assertJsonPath('task.agent', 'natt')->json('task.id');
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$qa}/start")->assertOk();
        $this->assertSame('qa', $c->fresh()->status);
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$qa}/finish", ['status' => 'done', 'tests' => ['passed' => 12, 'failed' => 0]])->assertOk();

        $this->assertSame('done', $c->fresh()->status);
        $this->assertDatabaseHas('reports', ['type' => 'project', 'command_id' => $c->id]);
        $this->assertDatabaseHas('token_usages', ['tokens_in' => 1000]);
        $this->get($this->hq.'/laporan?tab=proyek')->assertSee($c->title);
    }

    public function test_quota_wait_and_stop(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Command::create(['title' => 'X', 'body' => 'x', 'status' => 'draft', 'source' => 'web']);
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $this->plan())->assertCreated();
        $this->post($this->hq."/perintah/{$c->id}/setujui");
        $id = Task::orderBy('position')->first()->id;
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/start")->assertOk();

        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/quota-wait", ['resume_at' => now()->addHour()->toIso8601String()])
            ->assertOk()->assertJsonPath('task.status', 'quota_wait');
        $this->assertSame('quota', Agent::where('slug', 'raul')->first()->status);
        $this->withToken('secret-test')->postJson('/api/hq/quota', ['session_pct' => 0, 'weekly_pct' => 40])->assertOk();
        $this->get($this->hq.'/')->assertSee('Menunggu kuota');

        $this->post($this->hq."/tugas/{$id}/hentikan")->assertRedirect();
        $this->assertSame('stopped', $c->fresh()->status);
        $this->assertSame(0, Task::whereIn('status', ['queued', 'running', 'quota_wait'])->count());
    }

    public function test_api_tokens_from_settings_work_and_can_be_revoked(): void
    {
        config(['office.api_token' => '']);
        [$token, $plain] = ApiToken::issue('runner');
        $this->withToken($plain)->getJson('/api/hq/queue/next')->assertOk()->assertJsonPath('task', null);
        $this->withToken('salah')->getJson('/api/hq/queue/next')->assertUnauthorized();
        $token->delete();
        $this->withToken($plain)->getJson('/api/hq/queue/next')->assertStatus(503);
    }

    public function test_telegram_webhook_checks_secret_and_pairs_chat(): void
    {
        config(['office.telegram.token' => 'bot-test']);
        $update = fn ($text, $chat = 777) => ['message' => ['text' => $text, 'chat' => ['id' => $chat, 'type' => 'private'], 'from' => ['first_name' => 'Rome']]];

        $this->postJson('/telegram/webhook', $update('/status'))->assertForbidden();

        Setting::put('telegram.pair', ['code' => 'ABC123', 'expires' => now()->addMinutes(10)->timestamp]);
        $this->postJson('/telegram/webhook', $update('/start abc123'), ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
        $this->assertSame('777', (string) Setting::get('telegram.chat_id'));

        // chat lain tidak bisa memberi perintah
        $this->postJson('/telegram/webhook', $update('buatkan sesuatu', 999), ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
        $this->assertSame(0, Command::count());

        // pesan pendek ("okey") tidak jadi perintah
        $this->postJson('/telegram/webhook', $update('okey'), ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
        $this->assertSame(0, Command::count());

        $this->postJson('/telegram/webhook', $update('Buatkan web kesehatan'), ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret'])->assertOk();
        $this->assertSame('telegram', Command::firstOrFail()->source);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'api.telegram.org/botbot-test/sendMessage'));
    }

    public function test_fase2_project_slug_preview_brief_and_context(): void
    {
        $this->actingAs(User::factory()->create());
        config(['office.preview_url' => 'https://preview.test']);
        $this->post($this->hq.'/perintah', ['body' => 'Buatkan Web Keuangan!']);
        $c = Command::firstOrFail();
        $this->assertSame($c->id.'-buatkan-web-keuangan', $c->slug);

        $plan = $this->plan();
        $plan['project_type'] = 'php';
        $plan['steps'][0]['detail'] = 'Buat api/transaksi.php dengan SQLite';
        $this->withToken('secret-test')->getJson('/api/hq/commands/drafts')->assertJsonPath('commands.0.slug', $c->slug);
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $plan)->assertCreated();
        $this->assertSame('php', $c->fresh()->project_type);

        $this->post($this->hq."/perintah/{$c->id}/setujui");
        $this->assertSame("https://preview.test/{$c->slug}/", $c->fresh()->preview_url);

        $this->withToken('secret-test')->getJson('/api/hq/queue/next')
            ->assertJsonPath('task.brief', 'Buat api/transaksi.php dengan SQLite')
            ->assertJsonPath('task.command.project_type', 'php')
            ->assertJsonPath('task.command.preview_url', "https://preview.test/{$c->slug}/")
            ->assertJsonPath('task.is_qa', false);
        $this->get($this->hq."/perintah/{$c->id}")->assertSee('PHP + SQLite')->assertSee('Buka preview');
    }

    public function test_failed_qa_queues_fix_round_then_stops_after_two(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Command::create(['title' => 'X', 'body' => 'x', 'status' => 'draft', 'source' => 'web']);
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $this->plan())->assertCreated();
        $this->post($this->hq."/perintah/{$c->id}/setujui");

        $run = function (array $finish) {
            $id = $this->withToken('secret-test')->getJson('/api/hq/queue/next')->json('task.id');
            $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/start")->assertOk();
            $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/finish", $finish)->assertOk();

            return Task::find($id);
        };
        $fail = ['status' => 'done', 'tests' => ['passed' => 3, 'failed' => 1, 'failures' => ['form simpan']]];

        $run(['status' => 'done']);                 // Raul
        $run($fail);                                // Natt → putaran 1
        $this->assertSame(4, $c->tasks()->count());
        $fix = $c->tasks()->where('position', 3)->first();
        $this->assertSame('raul', $fix->agent->slug);
        $this->assertStringContainsString('form simpan', $fix->brief);
        $this->assertSame('working', $c->fresh()->status);

        $run(['status' => 'done']);                 // Raul perbaiki
        $run($fail);                                // Natt → putaran 2
        $this->assertSame(6, $c->tasks()->count());
        $run(['status' => 'done']);
        $run($fail);                                // putaran habis → perintah selesai apa adanya
        $this->assertSame(6, $c->tasks()->count());
        $this->assertSame('done', $c->fresh()->status);
        $this->get($this->hq."/perintah/{$c->id}")->assertSee('putaran perbaikan');
    }

    public function test_runner_boot_requeues_and_stopped_task_cannot_finish(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Command::create(['title' => 'X', 'body' => 'x', 'status' => 'draft', 'source' => 'web']);
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/plan", $this->plan())->assertCreated();
        $this->post($this->hq."/perintah/{$c->id}/setujui");
        $id = $this->withToken('secret-test')->getJson('/api/hq/queue/next')->json('task.id');
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/start")->assertOk();

        $this->withToken('secret-test')->postJson('/api/hq/runner/boot')->assertOk()->assertJsonPath('requeued', [$id]);
        $this->assertSame('queued', Task::find($id)->status);

        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/start")->assertOk();
        $this->post($this->hq."/tugas/{$id}/hentikan");
        $this->withToken('secret-test')->getJson("/api/hq/tasks/{$id}")->assertJsonPath('task.status', 'stopped');
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/log", ['kind' => 'info', 'message' => 'x'])->assertStatus(409);
        $this->withToken('secret-test')->postJson("/api/hq/tasks/{$id}/finish", ['status' => 'done'])->assertStatus(409);
        $this->assertSame('stopped', Task::find($id)->status);
    }

    public function test_runner_reports_github_repo(): void
    {
        $this->actingAs(User::factory()->create());
        $c = Command::create(['title' => 'X', 'body' => 'x', 'status' => 'draft', 'source' => 'web']);
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/repo", ['repo_url' => 'https://evil.example/x'])->assertUnprocessable();
        $this->withToken('secret-test')->postJson("/api/hq/commands/{$c->id}/repo", ['repo_url' => 'https://github.com/romeverse-lab/1-x'])->assertOk();
        $this->assertSame('https://github.com/romeverse-lab/1-x', $c->fresh()->repo_url);
        $this->get($this->hq."/perintah/{$c->id}")->assertSee('Kode di GitHub');
    }

    public function test_daily_report_command(): void
    {
        $this->artisan('hq:daily-report')->assertSuccessful();
        $this->assertDatabaseHas('reports', ['type' => 'daily']);
    }
}
