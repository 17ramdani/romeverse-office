<?php

namespace App\Console\Commands;

use Illuminate\Console\Command as ArtisanCommand;
use Illuminate\Support\Facades\Http;

/** Daftarkan webhook bot Telegram HQ ke https://<APP_URL>/telegram/webhook. */
class HqTelegramWebhook extends ArtisanCommand
{
    protected $signature = 'hq:telegram-webhook {--remove : hapus webhook}';

    protected $description = 'Daftarkan (atau hapus) webhook bot Telegram HQ';

    public function handle(): int
    {
        $token = (string) config('office.telegram.token');
        $secret = (string) config('office.telegram.webhook_secret');
        if ($token === '' || $secret === '') {
            $this->error('Isi TELEGRAM_BOT_TOKEN dan TELEGRAM_WEBHOOK_SECRET di .env dulu, lalu php artisan config:clear.');

            return self::FAILURE;
        }

        $api = "https://api.telegram.org/bot{$token}";
        if ($this->option('remove')) {
            $r = Http::post("{$api}/deleteWebhook");
            $this->line($r->json('description') ?? $r->body());

            return $r->successful() ? self::SUCCESS : self::FAILURE;
        }

        $url = rtrim((string) config('app.url'), '/').'/telegram/webhook';
        $r = Http::post("{$api}/setWebhook", ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message']]);
        $this->line(($r->json('ok') ? '✓ ' : '✗ ').($r->json('description') ?? $r->body()));
        $this->line("URL: {$url}");

        return $r->json('ok') ? self::SUCCESS : self::FAILURE;
    }
}
