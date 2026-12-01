<?php

namespace App\Console\Commands;

use App\Models\Command;
use App\Models\Report;
use App\Models\Task;
use App\Models\TokenUsage;
use App\Services\Telegram;
use App\Support\Hq;
use Illuminate\Console\Command as ArtisanCommand;

/**
 * Ringkasan harian (dijadwalkan 23:00 WIB). Fase 2: Peter menulis ringkasan
 * lewat POST /api/hq/reports; kalau belum ada, ringkasan ini dibuat otomatis.
 */
class HqDailyReport extends ArtisanCommand
{
    protected $signature = 'hq:daily-report';

    protected $description = 'Buat ringkasan harian & kirim ke Telegram';

    public function handle(Telegram $telegram): int
    {
        $tz = config('office.timezone');
        $from = now($tz)->startOfDay();
        $date = $from->toDateString();

        $report = Report::where('type', 'daily')->whereDate('date', $date)->latest()->first();
        if (! $report) {
            $done = Task::with('agent')->where('status', 'done')->where('finished_at', '>=', $from)->get();
            $tokens = (int) TokenUsage::where('created_at', '>=', $from)->selectRaw('COALESCE(SUM(tokens_in+tokens_out),0) t')->value('t');
            $active = Command::whereIn('status', ['draft', 'waiting', 'working', 'qa'])->get();
            $finished = Command::where('status', 'done')->where('finished_at', '>=', $from)->get();

            $lines = [];
            $lines[] = $finished->isNotEmpty()
                ? 'Selesai hari ini: '.$finished->pluck('title')->join(', ', ' dan ').'.'
                : 'Belum ada perintah yang selesai hari ini.';
            $lines[] = "{$done->count()} tugas selesai, ".Hq::tokens($tokens).' token terpakai.';
            if ($active->isNotEmpty()) {
                $lines[] = 'Masih berjalan: '.$active->map(fn ($c) => "{$c->title} (".Hq::COMMAND[$c->status][0].')')->join(', ').'.';
            }

            $report = Report::create([
                'type' => 'daily', 'date' => $date,
                'title' => $finished->isNotEmpty() ? "{$finished->count()} perintah selesai" : 'Ringkasan hari ini',
                'body' => implode(' ', $lines),
                'stats' => ['tasks_done' => $done->count(), 'tokens' => $tokens, 'active' => $active->count()],
            ]);
        }

        $telegram->notify('daily', "🗒 <b>Laporan harian</b> · ".now($tz)->locale('id')->translatedFormat('l, j M')."\n<b>".e($report->title)."</b>\n".e($report->body));
        $this->info('Laporan harian: '.$report->title);

        return self::SUCCESS;
    }
}
