<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Material;
use App\Models\Room;
use Illuminate\Support\Carbon;

/**
 * Merakit seluruh data scene 3D dalam satu payload JSON.
 * Frontend (resources/js/office) hanya membaca payload ini.
 */
class OfficeScene
{
    public function payload(): array
    {
        $now = Carbon::now(config('office.timezone'));

        return [
            'name' => config('office.name'),
            'clock' => [
                'timezone' => config('office.timezone'),
                'now' => $now->toIso8601String(),
                'hour' => (int) $now->format('G'),
                'is_night' => $this->isNight($now),
                'night' => config('office.night'),
            ],
            'building' => config('office.building'),
            'materials' => Material::orderBy('id')->get()->keyBy('key')->map(fn (Material $m) => [
                'name' => $m->name,
                'hex' => $m->hex,
                'usage' => $m->usage,
                'roughness' => $m->roughness,
                'metalness' => $m->metalness,
                'opacity' => $m->opacity,
                'is_palette' => $m->is_palette,
            ]),
            'rooms' => Room::with('floorMaterial')->orderBy('id')->get()->map(fn (Room $r) => [
                'key' => $r->key,
                'code' => $r->code,
                'name' => $r->name,
                'theme' => $r->theme,
                'description' => $r->description,
                'floor' => $r->floorMaterial?->key,
                'x' => $r->x,
                'z' => $r->z,
                'width' => $r->width,
                'depth' => $r->depth,
                'door' => $r->door,
                'spots' => $r->spots,
            ])->values(),
            'agents' => $this->agents(),
            'statuses' => config('office.statuses'),
            'task_types' => config('jobdesk.task_types'),
            'rules' => config('jobdesk.rules'),
            'landscape' => config('office.landscape'),
            'lighting' => config('office.lighting'),
        ];
    }

    public function agents(): array
    {
        return Agent::with('room')->orderBy('id')->get()->map->toScene()->values()->all();
    }

    public function isNight(Carbon $time): bool
    {
        ['start' => $start, 'end' => $end] = config('office.night');
        $h = (int) $time->format('G');

        return $h >= $start || $h < $end;
    }
}
