<?php

namespace Database\Seeders;

use App\Models\Agent;
use App\Models\Material;
use App\Models\Room;
use Illuminate\Database\Seeder;

/**
 * Mengisi kantor dari config/office.php (hasil baca canvas desain).
 * Aman dijalankan ulang: memakai updateOrCreate per key/slug.
 */
class OfficeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('office.materials') as $m) {
            Material::updateOrCreate(['key' => $m['key']], $m);
        }

        foreach (config('office.rooms') as $r) {
            Room::updateOrCreate(['key' => $r['key']], [
                'code' => $r['code'],
                'name' => $r['name'],
                'theme' => $r['theme'],
                'description' => $r['description'],
                'floor_material_id' => Material::where('key', $r['floor'])->value('id'),
                'x' => $r['x'],
                'z' => $r['z'],
                'width' => $r['width'],
                'depth' => $r['depth'],
                'spots' => $r['spots'],
                'door' => $r['door'] ?? null,
            ]);
        }

        foreach (config('office.agents') as $a) {
            $profile = [
                'name' => $a['name'],
                'role' => $a['role'],
                'short_role' => $a['short_role'],
                'gender' => $a['gender'],
                'color' => $a['color'],
                'appearance' => $a['look'] ?? null,
                'job' => $job = config("jobdesk.agents.{$a['slug']}"),
            ];

            $agent = Agent::where('slug', $a['slug'])->first();

            // Agent yang sudah ada: hanya profil & tampilan yang diperbarui,
            // posisi/ruang/status terakhir (mis. dari Hermes) tidak direset.
            if ($agent) {
                // jenis tugas awal hanya diisi bila belum ada / tidak sesuai job desk baru
                if (! in_array($agent->task_type, $job['task_types'] ?? [], true)) {
                    $profile['task_type'] = $job['initial_task_type'] ?? null;
                }
                $agent->update($profile);

                continue;
            }

            $room = Room::where('key', $a['room'])->firstOrFail();
            [$x, $z] = $room->spots[$a['spot']] ?? [$room->x, $room->z];

            Agent::create($profile + [
                'slug' => $a['slug'],
                'room_id' => $room->id,
                'pos_x' => $x,
                'pos_z' => $z,
                'status' => $a['status'],
                'task' => $a['task'],
                'task_type' => $job['initial_task_type'] ?? null,
            ]);
        }
    }
}
