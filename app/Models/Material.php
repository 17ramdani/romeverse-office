<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = ['key', 'name', 'hex', 'usage', 'roughness', 'metalness', 'opacity', 'is_palette'];

    protected function casts(): array
    {
        return [
            'roughness' => 'float',
            'metalness' => 'float',
            'opacity' => 'float',
            'is_palette' => 'boolean',
        ];
    }
}
