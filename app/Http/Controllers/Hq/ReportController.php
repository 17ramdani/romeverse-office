<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Command;
use App\Models\FeedEvent;
use App\Models\Report;
use App\Models\Task;
use App\Models\TokenUsage;
use App\Support\Hq;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $tz = config('office.timezone');
        $tab = $request->query('tab') === 'proyek' ? 'proyek' : 'harian';
        $who = $request->query('agent', 'all');
        $date = rescue(fn () => Carbon::parse($request->query('tanggal', now($tz)->toDateString()), $tz), now($tz), false)->startOfDay();
        $from = $date->copy();
        $to = $date->copy()->endOfDay();

        $rows = FeedEvent::whereBetween('created_at', [$from, $to])
            ->when($who !== 'all', fn ($q) => $q->where('actor', $who))
            ->latest('id')->limit(300)->get();

        if ($tab === 'harian') {
            $report = Report::where('type', 'daily')->whereDate('date', $date->toDateString())->latest()->first();
            $done = Task::where('status', 'done')->whereBetween('finished_at', [$from, $to])->count();
            $tokens = (int) TokenUsage::whereBetween('created_at', [$from, $to])->selectRaw('COALESCE(SUM(tokens_in+tokens_out),0) t')->value('t');
            $summary = [
                'label' => 'Ringkasan harian · '.$date->locale('id')->translatedFormat('l, j M'),
                'title' => $report?->title ?? 'Belum ada ringkasan Peter',
                'text' => $report?->body ?? 'Ringkasan otomatis dibuat setiap pukul 23:00 WIB. Sementara itu, angka di bawah dihitung langsung dari aktivitas hari ini.',
                'stats' => [
                    [$done, 'tugas selesai'],
                    [Command::whereIn('status', ['draft', 'waiting', 'working', 'qa'])->count(), 'perintah aktif'],
                    [Task::where('status', 'quota_wait')->count(), 'menunggu kuota'],
                    [Task::where('status', 'failed')->whereBetween('updated_at', [$from, $to])->count(), 'tugas gagal'],
                    [Hq::tokens($tokens), 'token terpakai'],
                ],
            ];
        } else {
            $report = Report::with('command')->where('type', 'project')->latest()->first();
            $s = $report?->stats ?? [];
            $summary = [
                'label' => 'Ringkasan proyek · '.($report?->title ?? '—'),
                'title' => $report ? 'Selesai, siap dipakai' : 'Belum ada proyek selesai',
                'text' => $report?->body ?? 'Laporan proyek muncul otomatis setiap kali sebuah perintah selesai.',
                'stats' => $report ? [
                    [$s['tasks'] ?? '—', 'tugas'], [$s['duration'] ?? '—', 'durasi'], [$s['tests'] ?? '—', 'tes lulus'],
                    [$s['agents'] ?? '—', 'agent'], [Hq::tokens((int) ($s['tokens'] ?? 0)), 'token terpakai'],
                ] : [],
            ];
        }

        $projects = Report::with('command')->where('type', 'project')->latest()->limit(20)->get();
        $agentFilter = collect([['all', 'Semua', '#c79a6a']])
            ->merge(Agent::orderBy('id')->get()->map(fn ($a) => [$a->slug, $a->name, $a->color]))
            ->map(fn ($f) => ['key' => $f[0], 'label' => $f[1], 'color' => $f[2], 'on' => $who === $f[0]]);

        return view('hq.reports', compact('tab', 'who', 'date', 'rows', 'summary', 'projects', 'agentFilter'));
    }
}
