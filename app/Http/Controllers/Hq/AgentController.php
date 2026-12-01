<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Support\Hq;
use Illuminate\View\View;

class AgentController extends Controller
{
    public function index(?Agent $agent = null): View
    {
        $all = Agent::with('room')->orderBy('id')->get();
        $agent ??= $all->firstWhere('slug', 'raul') ?? $all->first();
        $tz = config('office.timezone');

        $done = $agent->tasks()->where('status', 'done')->get();
        $firstPass = $done->where('attempts', '<=', 1)->count();
        $avg = $done->filter(fn ($t) => $t->started_at && $t->finished_at)
            ->avg(fn ($t) => $t->started_at->diffInSeconds($t->finished_at) / 60);

        $job = $agent->job ?? [];
        $types = config('jobdesk.task_types');
        $desk = [
            ['Tanggung jawab', '#f3efe8', $job['responsibilities'] ?? []],
            ['Boleh dikerjakan', '#5cc08a', collect($job['task_types'] ?? [])->map(fn ($k) => $types[$k] ?? $k)->all()],
            ['Larangan', '#ef6b64', $job['forbidden'] ?? []],
            ['KPI', '#c79a6a', $job['kpi'] ?? []],
        ];

        $task = $agent->currentTask();
        $status = $task?->status === 'quota_wait' ? 'quota' : $agent->status;

        return view('hq.agents', [
            'all' => $all,
            'agent' => $agent,
            'badge' => Hq::badge(Hq::AGENT, $status),
            'title' => $job['title'] ?? $agent->role,
            'stats' => [
                [$done->count(), 'tugas selesai'],
                [$done->count() ? round($firstPass / $done->count() * 100).'%' : '—', 'lulus percobaan pertama'],
                [$avg ? round($avg).' mnt' : '—', 'rata-rata per tugas'],
                [Hq::tokens($agent->tokensSince(now($tz)->startOfDay())), 'token hari ini'],
                [Hq::tokens($agent->tokensSince(now($tz)->startOfMonth())), 'token bulan ini'],
            ],
            'desk' => $desk,
            'summary' => $job['summary'] ?? null,
        ]);
    }
}
