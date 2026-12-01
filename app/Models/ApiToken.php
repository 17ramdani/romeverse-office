<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = ['name', 'token_hash', 'last4', 'last_used_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /** Buat token baru; teks asli hanya dikembalikan sekali. */
    public static function issue(string $name): array
    {
        $plain = 'rvh_'.Str::random(40);
        $token = static::create(['name' => $name, 'token_hash' => hash('sha256', $plain), 'last4' => substr($plain, -4)]);

        return [$token, $plain];
    }

    public static function findByPlain(string $plain): ?self
    {
        return $plain === '' ? null : static::where('token_hash', hash('sha256', $plain))->first();
    }
}
