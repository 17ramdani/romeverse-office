<?php

namespace App\Console\Commands;

use App\Actions\UpdateAgent;
use App\Models\Agent;
use Illuminate\Console\Command;

class MoveAgent extends Command
{
    protected $signature = 'office:move {agent : slug agent, mis. peter} {room : work|pantry|corridor|meeting|lobby|lounge} {--status=} {--task=} {--type= : jenis tugas, mis. backend_api}';

    protected $description = 'Pindahkan agent ke ruang lain (untuk uji coba tanpa Hermes)';

    public function handle(UpdateAgent $action): int
    {
        $agent = Agent::where('slug', $this->argument('agent'))->first();

        if (! $agent) {
            $this->error('Agent tidak ditemukan: '.$this->argument('agent'));

            return self::FAILURE;
        }

        $data = ['room' => $this->argument('room'), 'status' => $this->option('status')];
        if ($this->option('task') !== null) {
            $data['task'] = $this->option('task');
            $data['task_type'] = $this->option('type') ?? $agent->task_type;

            $jobs = app(\App\Services\JobDesk::class);
            if (! $data['task_type'] || ! $jobs->allows($agent, $data['task_type'])) {
                $this->error($data['task_type']
                    ? $jobs->rejectionMessage($agent, $data['task_type'])
                    : 'Sertakan --type=<jenis tugas>. Lihat config/jobdesk.php.');

                return self::FAILURE;
            }
        }

        $agent = $action->handle($agent, $data, 'cli');
        $this->info("{$agent->name} → {$agent->room->name} ({$agent->status}) di ({$agent->pos_x}, {$agent->pos_z})");

        return self::SUCCESS;
    }
}
