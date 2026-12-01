<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\FeedEvent;

/**
 * Catat satu baris aktivitas untuk feed dashboard & riwayat laporan.
 */
class Feed
{
    public static function log(string $actor, string $message, array $ctx = []): FeedEvent
    {
        $room = $ctx['room'] ?? null;
        if ($room === null && $actor !== 'rome') {
            $room = Agent::with('room')->where('slug', $actor)->first()?->room?->name;
        }

        return FeedEvent::create([
            'actor' => $actor,
            'message' => mb_strimwidth($message, 0, 250, '…'),
            'room' => $room ?? ($actor === 'rome' ? 'HQ' : null),
            'source' => $ctx['source'] ?? 'web',
            'command_id' => $ctx['command_id'] ?? null,
            'task_id' => $ctx['task_id'] ?? null,
        ]);
    }
}
