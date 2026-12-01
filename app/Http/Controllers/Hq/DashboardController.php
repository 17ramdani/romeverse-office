<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Services\HqData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(HqData $data): View
    {
        return view('hq.dashboard', $data->dashboard());
    }

    /** Potongan HTML untuk pembaruan live (dipoll tiap 4 detik). */
    public function live(Request $request, HqData $data): JsonResponse
    {
        $d = $data->dashboard();
        $parts = [
            'agents' => view('hq.partials.agent-cards', $d)->render(),
            'pending' => view('hq.partials.pending', $d)->render(),
            'feed' => view('hq.partials.feed', $d)->render(),
            'quota' => view('hq.partials.quota', $d)->render(),
            'tokens' => view('hq.partials.tokens', $d)->render(),
            'commands' => view('hq.partials.active-commands', $d)->render(),
        ];

        return response()->json(['parts' => $parts, 'at' => now()->toIso8601String()]);
    }
}
