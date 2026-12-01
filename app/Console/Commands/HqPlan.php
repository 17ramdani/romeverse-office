<?php

namespace App\Console\Commands;

use App\Models\Command;
use App\Services\CommandFlow;
use Illuminate\Console\Command as ArtisanCommand;

/**
 * Isi rencana Peter secara manual (untuk uji coba Fase 1, sebelum runner Claude Code ada).
 *
 *   php artisan hq:plan 1 --demo
 *   php artisan hq:plan 1 --file=rencana.json
 */
class HqPlan extends ArtisanCommand
{
    protected $signature = 'hq:plan {id : id perintah} {--file= : file JSON rencana} {--demo : pakai rencana contoh}';

    protected $description = 'Kirim rencana Peter untuk sebuah perintah (uji coba tanpa runner)';

    public function handle(CommandFlow $flow): int
    {
        $command = Command::find($this->argument('id'));
        if (! $command) {
            $this->error('Perintah tidak ditemukan.');

            return self::FAILURE;
        }

        if ($this->option('file')) {
            $data = json_decode((string) @file_get_contents($this->option('file')), true);
            if (! is_array($data)) {
                $this->error('File JSON tidak valid.');

                return self::FAILURE;
            }
        } else {
            $data = [
                'summary' => "Rencana contoh untuk “{$command->title}”: Enzo menyiapkan data, Raul membuat API, Cafu membuat halaman, lalu Natt menguji.",
                'project_type' => 'static',
                'features' => ['Struktur data & migrasi', 'Endpoint API', 'Halaman interaktif', 'Tes end-to-end'],
                'estimate' => '±1 sesi 5 jam',
                'estimate_tokens' => 300000,
                'steps' => [
                    ['agent' => 'enzo', 'task_type' => 'queue_job', 'title' => 'Siapkan job & struktur data', 'estimate_minutes' => 20],
                    ['agent' => 'raul', 'task_type' => 'backend_api', 'title' => 'Endpoint API utama', 'estimate_minutes' => 40],
                    ['agent' => 'cafu', 'task_type' => 'frontend_ui', 'title' => 'Halaman & komponen', 'estimate_minutes' => 50],
                    ['agent' => 'natt', 'task_type' => 'qa_testing', 'title' => 'Tes end-to-end', 'estimate_minutes' => 25],
                ],
            ];
        }

        $flow->storePlan($command, $data, 'cli');
        $this->info("Rencana untuk #{$command->id} terkirim — buka HQ untuk menyetujui.");

        return self::SUCCESS;
    }
}
