<?php

namespace App\Http\Controllers\Api;

use App\Actions\UpdateAgent;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAgentRequest;
use App\Models\Agent;
use App\Services\JobDesk;
use App\Services\OfficeScene;
use Illuminate\Http\JsonResponse;

class OfficeApiController extends Controller
{
    /** Seluruh scene: bangunan, material, ruang, agent, lanskap. */
    public function scene(OfficeScene $scene): JsonResponse
    {
        return response()->json($scene->payload());
    }

    /** Hanya agent — dipoll halaman 3D tiap beberapa detik. */
    public function agents(OfficeScene $scene): JsonResponse
    {
        return response()->json(['agents' => $scene->agents()]);
    }

    public function agent(Agent $agent): JsonResponse
    {
        $agent->load(['room', 'activities' => fn ($q) => $q->limit(20)->with('room')]);

        return response()->json([
            'agent' => $agent->toScene(),
            'activities' => $agent->activities->map(fn ($a) => [
                'room' => $a->room?->key,
                'status' => $a->status,
                'task' => $a->task,
                'task_type' => $a->task_type,
                'source' => $a->source,
                'at' => $a->created_at->toIso8601String(),
            ]),
        ]);
    }

    /** Semua job desk + aturan kantor + tabel routing jenis tugas → agent. */
    public function jobdesk(JobDesk $jobs): JsonResponse
    {
        return response()->json([
            'owner' => config('jobdesk.owner'),
            'rules' => $jobs->rules(),
            'task_types' => $jobs->taskTypes(),
            'routing' => $jobs->routing(),
            'agents' => Agent::orderBy('id')->get()->map(fn (Agent $a) => [
                'slug' => $a->slug,
                'name' => $a->name,
                'title' => $a->job['title'] ?? $a->role,
                'summary' => $a->job['summary'] ?? null,
                'task_types' => $a->job['task_types'] ?? [],
            ]),
        ]);
    }

    /** Job desk satu agent + system prompt siap pakai untuk Hermes. */
    public function agentJobdesk(Agent $agent, JobDesk $jobs): JsonResponse
    {
        return response()->json($jobs->forAgent($agent));
    }

    /** Untuk Hermes: pindah ruang / ganti status / tugas. Butuh Bearer token. */
    public function update(UpdateAgentRequest $request, Agent $agent, UpdateAgent $action): JsonResponse
    {
        return response()->json(['agent' => $action->handle($agent, $request->validated(), 'api')->toScene()]);
    }
}
