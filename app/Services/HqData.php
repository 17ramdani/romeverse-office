<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Command;
use App\Models\FeedEvent;
use App\Models\TokenUsage;
use App\Support\Hq;

/**
 * Data dashboard HQ (dipakai halaman & endpoint live).
 */
class HqData
{
    public function dashboard(): array
    {
        $tz = config('office.timezone');
        $now = now($tz);
        $today = $now->copy()->startOfDay();
        $week = $now->copy()->startOfWeek();

        $agents = Agent::with('room')->orderBy('id')->get()->map(function (Agent $a) use ($today) {
            $task = $a->currentTask();
            $status = $task?->status === 'quota_wait' ? 'quota' : $a->status;
            $badge = Hq::badge(Hq::AGENT, $status);

            return [
                'slug' => $a->slug, 'name' => $a->name, 'role' => $a->role, 'color' => $a->color,
                'badge' => $badge,
                'task' => $a->task ?: 'Tidak ada tugas aktif',
                'pct' => $task ? $task->progressPct() : 0,
                'bar' => $status === 'quota' ? '#e8c75a' : '#c79a6a',
                'room' => $a->room?->name ?? '—',
                'last' => Hq::ago($a->last_seen_at ?? $a->updated_at),
                'tokens' => Hq::tokens($a->tokensSince($today)),
                'tokens_raw' => $a->tokensSince($today),
                'task_id' => $task?->id,
            ];
        });

        $usageToday = TokenUsage::where('created_at', '>=', $today)
            ->selectRaw('COALESCE(SUM(tokens_in),0) as i, COALESCE(SUM(tokens_out),0) as o')->first();
        $weekTotal = (int) TokenUsage::where('created_at', '>=', $week)->selectRaw('COALESCE(SUM(tokens_in + tokens_out),0) as t')->value('t');
        $max = max(1, $agents->max('tokens_raw'));

        return [
            'greeting' => match (true) {
                $now->hour < 4 => 'Selamat malam', $now->hour < 11 => 'Selamat pagi', $now->hour < 15 => 'Selamat siang', $now->hour < 18 => 'Selamat sore', default => 'Selamat malam',
            },
            'dateLabel' => $now->locale('id')->translatedFormat('l, j F').' · '.$now->format('H:i').' WIB',
            'agents' => $agents,
            'pending' => Command::with('plan')->where('status', 'waiting')->oldest('updated_at')->first(),
            'feed' => FeedEvent::latest('id')->limit(8)->get(),
            'quota' => Quota::get(),
            'tokenToday' => ['in' => (int) $usageToday->i, 'out' => (int) $usageToday->o, 'week' => $weekTotal],
            'tokenRows' => $agents->map(fn ($a) => ['name' => $a['name'], 'color' => $a['color'], 'v' => $a['tokens'], 'pct' => (int) round($a['tokens_raw'] / $max * 100)]),
            'commands' => Command::with(['tasks', 'plan'])->whereIn('status', ['draft', 'waiting', 'working', 'qa'])->latest()->limit(4)->get(),
        ];
    }

    /** Warna & huruf avatar kecil berdasarkan slug ("rome" untuk Rome). */
    public static function person(string $slug): array
    {
        static $agents;
        $agents ??= Agent::all()->keyBy('slug');
        $a = $agents[$slug] ?? null;

        return [
            'name' => $a?->name ?? ($slug === 'rome' ? 'Rome' : ucfirst($slug)),
            'initial' => strtoupper(substr($a?->name ?? $slug, 0, 1)),
            'color' => $a?->color ?? '#c79a6a',
            'ink' => Hq::AGENT_INK[$slug] ?? '#121416',
        ];
    }
}
