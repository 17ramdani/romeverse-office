<?php

namespace App\Actions;

use App\Models\Agent;
use App\Models\Room;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu untuk mengubah agent: dipakai UI web, API Hermes
 * dan perintah artisan. Memindah ruang, ganti status/tugas, lalu mencatat log.
 */
class UpdateAgent
{
    /**
     * @param  array{room?: string|null, status?: string|null, task?: string|null, task_type?: string|null, x?: float|null, z?: float|null}  $data
     */
    public function handle(Agent $agent, array $data, string $source = 'web'): Agent
    {
        return DB::transaction(function () use ($agent, $data, $source) {
            if (! empty($data['room'])) {
                $room = Room::where('key', $data['room'])->firstOrFail();

                if ($agent->room_id !== $room->id || isset($data['x'], $data['z'])) {
                    [$x, $z] = isset($data['x'], $data['z'])
                        ? [(float) $data['x'], (float) $data['z']]
                        : $room->freeSpot($agent);

                    $agent->fill(['room_id' => $room->id, 'pos_x' => $x, 'pos_z' => $z]);
                }

                // Status otomatis mengikuti ruang bila tidak dikirim.
                if (empty($data['status'])) {
                    $data['status'] = match ($room->key) {
                        'meeting' => 'meeting',
                        'pantry', 'lounge' => 'break',
                        'work' => 'working',
                        default => $agent->status,
                    };
                }
            }

            if (! empty($data['status'])) {
                $agent->status = $data['status'];
            }

            if (array_key_exists('task', $data)) {
                $agent->task = $data['task'];
                $agent->task_type = $data['task'] ? ($data['task_type'] ?? $agent->task_type) : null;
            }

            $agent->last_seen_at = now();
            $agent->save();

            $agent->activities()->create([
                'room_id' => $agent->room_id,
                'status' => $agent->status,
                'task' => $agent->task,
                'task_type' => $agent->task_type,
                'source' => $source,
            ]);

            return $agent->load('room');
        });
    }
}
