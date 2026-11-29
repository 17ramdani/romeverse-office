<?php

namespace App\Http\Controllers;

use App\Actions\UpdateAgent;
use App\Http\Requests\UpdateAgentRequest;
use App\Models\Agent;
use App\Services\OfficeScene;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class OfficeController extends Controller
{
    public function show(OfficeScene $scene): View
    {
        return view('office', ['scene' => $scene->payload()]);
    }

    /** Dipakai panel di halaman 3D (sesi web + CSRF). */
    public function updateAgent(UpdateAgentRequest $request, Agent $agent, UpdateAgent $action): JsonResponse
    {
        return response()->json(['agent' => $action->handle($agent, $request->validated(), 'web')->toScene()]);
    }
}
