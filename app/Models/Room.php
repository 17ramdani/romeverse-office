<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = ['key', 'code', 'name', 'theme', 'description', 'floor_material_id', 'x', 'z', 'width', 'depth', 'spots', 'door'];

    protected function casts(): array
    {
        return [
            'x' => 'float',
            'z' => 'float',
            'width' => 'float',
            'depth' => 'float',
            'spots' => 'array',
            'door' => 'array',
        ];
    }

    public function floorMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'floor_material_id');
    }

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class);
    }

    /**
     * Titik kosong pertama di ruang ini (tidak dipakai agent lain).
     *
     * @return array{0: float, 1: float}
     */
    public function freeSpot(?Agent $except = null): array
    {
        $taken = $this->agents()
            ->when($except, fn ($q) => $q->whereKeyNot($except->getKey()))
            ->get(['pos_x', 'pos_z'])
            ->map(fn (Agent $a) => [(float) $a->pos_x, (float) $a->pos_z]);

        foreach ($this->spots as $spot) {
            $used = $taken->contains(fn ($t) => abs($t[0] - $spot[0]) < 0.3 && abs($t[1] - $spot[1]) < 0.3);
            if (! $used) {
                return [(float) $spot[0], (float) $spot[1]];
            }
        }

        // Semua titik terisi: berdiri di tengah ruang dengan sedikit geser.
        $n = $taken->count();

        return [$this->x + (($n % 3) - 1) * 0.8, $this->z + (intdiv($n, 3) % 3 - 1) * 0.8];
    }
}
