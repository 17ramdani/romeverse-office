<?php

namespace App\Http\Controllers;

use App\Services\Telegram;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, Telegram $telegram): JsonResponse
    {
        $secret = (string) config('office.telegram.webhook_secret');
        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Telegram-Bot-Api-Secret-Token'))) {
            return response()->json(['ok' => false], 403);
        }

        $telegram->handle($request->all());

        return response()->json(['ok' => true]);
    }
}
