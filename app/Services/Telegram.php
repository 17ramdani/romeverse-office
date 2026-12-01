<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Command;
use App\Models\Setting;
use App\Models\Task;
use App\Support\Hq;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Bot Telegram HQ (bot terpisah dari Hermes).
 *
 *  - notify(kind, html): notifikasi ke chat Rome yang sudah dipasangkan, sesuai sakelar di Pengaturan
 *  - handle(update):     webhook — pasangkan chat (/start KODE) dan perintah /status /setuju /tolak /stop
 */
class Telegram
{
    public const KINDS = [
        'plan' => ['Rencana menunggu persetujuan', 'Balas /setuju atau /tolak langsung dari chat', true],
        'done' => ['Perintah selesai', 'Ringkasan Peter + link laporan', true],
        'fail' => ['Error atau tes gagal', 'Termasuk tugas yang berhenti sendiri', true],
        'quota' => ['Kuota hampir habis / sudah reset', 'Di bawah 20% dan saat reset', true],
        'daily' => ['Laporan harian', 'Setiap pukul 23:00 WIB', true],
        'act' => ['Setiap aktivitas agent', 'Ramai — tidak disarankan', false],
    ];

    public function token(): string
    {
        return (string) config('office.telegram.token');
    }

    public function chatId(): ?string
    {
        return Setting::get('telegram.chat_id');
    }

    public function enabled(string $kind): bool
    {
        $on = Setting::get('telegram.notify', []);

        return (bool) ($on[$kind] ?? self::KINDS[$kind][2] ?? false);
    }

    public function notify(string $kind, string $html): void
    {
        if ($this->token() === '' || ! $this->chatId() || ! $this->enabled($kind)) {
            return;
        }
        $this->send($this->chatId(), $html);
    }

    public function send(string $chatId, string $html): bool
    {
        if ($this->token() === '') {
            return false;
        }
        try {
            return Http::timeout(6)->asJson()->post("https://api.telegram.org/bot{$this->token()}/sendMessage", [
                'chat_id' => $chatId,
                'text' => Str::limit($html, 3900, '…'),
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
            ])->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram gagal: '.$e->getMessage());

            return false;
        }
    }

    public function botInfo(): ?array
    {
        if ($this->token() === '') {
            return null;
        }
        try {
            $r = Http::timeout(6)->get("https://api.telegram.org/bot{$this->token()}/getMe");

            return $r->successful() ? $r->json('result') : null;
        } catch (Throwable) {
            return null;
        }
    }

    // ------------------------------------------------------------- webhook

    public function handle(array $update): void
    {
        $msg = $update['message'] ?? null;
        $text = trim((string) ($msg['text'] ?? ''));
        $chatId = (string) ($msg['chat']['id'] ?? '');
        if ($text === '' || $chatId === '') {
            return;
        }

        [$cmd, $arg] = array_pad(preg_split('/\s+/', $text, 2), 2, '');
        $cmd = strtolower(Str::before($cmd, '@'));

        // Pasangkan chat: /start KODE (kode dari halaman Pengaturan, berlaku 15 menit)
        if ($cmd === '/start') {
            $pair = Setting::get('telegram.pair');
            $valid = $pair && hash_equals((string) $pair['code'], strtoupper(trim($arg))) && now()->timestamp < $pair['expires'];
            if ($valid) {
                $name = trim(($msg['from']['first_name'] ?? '').' '.($msg['from']['last_name'] ?? '')) ?: 'Rome';
                Setting::put('telegram.chat_id', $chatId);
                Setting::put('telegram.chat_name', $name);
                Setting::put('telegram.linked_at', now()->toIso8601String());
                Setting::put('telegram.pair', null);
                Feed::log('rome', 'menghubungkan Telegram ke HQ', ['source' => 'telegram']);
                $this->send($chatId, "✅ Terhubung ke <b>Romeverse HQ</b>.\nKetik /help untuk daftar perintah.");
            } else {
                $this->send($chatId, $chatId === $this->chatId()
                    ? 'Sudah terhubung. Ketik /help.'
                    : 'Bot ini privat. Buka HQ → Pengaturan → Telegram untuk mendapatkan kode pemasangan.');
            }

            return;
        }

        if ($chatId !== $this->chatId()) {
            $this->send($chatId, 'Bot ini privat.');

            return;
        }

        $flow = app(CommandFlow::class);
        try {
            $reply = match ($cmd) {
                '/status' => $this->statusText(),
                '/setuju' => $this->withCommand($arg, allowDefault: true, fn: fn (Command $c) => $flow->approve($c, 'telegram')
                    ? "✅ Rencana #{$c->id} “".e($c->title).'” disetujui — tim mulai bekerja.' : ''),
                '/tolak' => $this->withCommand($arg, function (Command $c) use ($flow, $arg) {
                    $reason = trim(Str::after($arg, (string) $c->id)) ?: null;
                    $flow->reject($c, $reason, 'telegram');

                    return "🛑 Rencana #{$c->id} ditolak.";
                }),
                '/stop' => $this->withTask($arg, fn (Task $t) => $flow->stopTask($t, 'telegram')
                    ? "⏹ Tugas #{$t->id} “".e($t->title).'” dihentikan.' : ''),
                '/help' => "Perintah:\n/status — status tim & kuota\n/setuju &lt;id&gt; — setujui rencana\n/tolak &lt;id&gt; [alasan] — tolak rencana\n/stop &lt;id&gt; — hentikan tugas\n/perintah &lt;teks&gt; — perintah baru (atau tulis langsung, min. 3 kata)",
                default => $this->fromText($text),
            };
        } catch (\Illuminate\Validation\ValidationException $e) {
            $reply = '⚠️ '.e(collect($e->errors())->flatten()->first());
        }

        if ($reply) {
            $this->send($chatId, $reply);
        }
    }

    /** Teks bebas (bukan /perintah) dianggap perintah baru untuk Peter. */
    private function fromText(string $text): string
    {
        if (preg_match('#^/perintah(?:@\w+)?\s+(.+)$#su', $text, $m)) {
            $text = trim($m[1]);
        } elseif (str_starts_with($text, '/')) {
            return 'Perintah tidak dikenal. Ketik /help.';
        } elseif (str_word_count(preg_replace('/[^\pL\s]/u', ' ', $text)) < 3) {
            // "ok", "oke", "siap", "makasih" → jangan jadi perintah (menghemat kuota Peter).
            return 'Pesan terlalu pendek untuk jadi perintah. Tulis perintah lengkap (min. 3 kata), atau awali dengan /perintah.';
        }
        $c = app(CommandFlow::class)->create($text, 'telegram');

        return "📝 Perintah #{$c->id} diterima: “".e($c->title)."”.\nPeter menyusun rencana — kamu akan diminta menyetujuinya.";
    }

    private function withCommand(string $arg, callable $fn, bool $allowDefault = false): string
    {
        $id = (int) Str::before(trim($arg), ' ');
        $c = $id ? Command::find($id) : null;

        // "/setuju" tanpa nomor (mis. tap link di Telegram): pakai satu-satunya rencana yang menunggu.
        if (! $id && $allowDefault) { // hanya /setuju — /tolak & /stop tetap wajib pakai nomor
            $waiting = Command::where('status', 'waiting')->get();
            if ($waiting->count() === 1) {
                $c = $waiting->first();
            } elseif ($waiting->count() > 1) {
                return 'Ada '.$waiting->count().' rencana menunggu: '.$waiting->map(fn ($w) => "#{$w->id}")->join(', ').'. Tulis nomornya, mis. /setuju '.$waiting->first()->id;
            }
        }

        return $c ? $fn($c) : 'Perintah tidak ditemukan. Contoh: /setuju 12';
    }

    private function withTask(string $arg, callable $fn): string
    {
        $id = (int) trim($arg);
        $t = $id ? Task::with('agent', 'command')->find($id) : null;

        return $t ? $fn($t) : 'Tugas tidak ditemukan. Contoh: /stop 31';
    }

    public function statusText(): string
    {
        $lines = Agent::with('room')->orderBy('id')->get()->map(function (Agent $a) {
            $b = Hq::badge(Hq::AGENT, $a->status);

            return "• <b>{$a->name}</b> — {$b['label']}".($a->task ? ': '.e(Str::limit($a->task, 60)) : '');
        })->join("\n");

        $q = Quota::get();
        $quota = $q ? "\nKuota: sesi {$q['session_pct']}% · mingguan ".($q['weekly_pct'] ?? '?').'%' : '';
        $active = Command::whereIn('status', ['draft', 'waiting', 'working', 'qa'])->count();

        return "👥 <b>Tim</b>\n{$lines}{$quota}\nPerintah aktif: {$active}";
    }
}
