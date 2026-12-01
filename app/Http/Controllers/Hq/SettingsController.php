<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Setting;
use App\Services\Telegram;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(Telegram $telegram): View
    {
        $pair = Setting::get('telegram.pair');
        $linked = Setting::get('telegram.linked_at');

        return view('hq.settings', [
            'bot' => cache()->remember('hq.telegram.bot', 600, fn () => $telegram->botInfo()),
            'hasToken' => $telegram->token() !== '',
            'chatName' => Setting::get('telegram.chat_name'),
            'chatId' => $telegram->chatId(),
            'linkedAt' => $linked ? Carbon::parse($linked)->timezone(config('office.timezone')) : null,
            'pair' => $pair && now()->timestamp < $pair['expires'] ? $pair : null,
            'kinds' => collect(Telegram::KINDS)->map(fn ($k, $key) => ['key' => $key, 'label' => $k[0], 'hint' => $k[1], 'on' => $telegram->enabled($key)]),
            'tokens' => ApiToken::latest()->get(),
            'mainToken' => (string) config('office.api_token') !== '',
            'newToken' => session('new_token'),
        ]);
    }

    public function toggle(string $kind): RedirectResponse
    {
        abort_unless(array_key_exists($kind, Telegram::KINDS), 404);
        $on = Setting::get('telegram.notify', []);
        $on[$kind] = ! app(Telegram::class)->enabled($kind);
        Setting::put('telegram.notify', $on);

        return redirect()->route('hq.settings')->withFragment('telegram');
    }

    public function pair(): RedirectResponse
    {
        Setting::put('telegram.pair', ['code' => strtoupper(Str::random(6)), 'expires' => now()->addMinutes(15)->timestamp]);

        return redirect()->route('hq.settings')->withFragment('telegram');
    }

    public function unlink(): RedirectResponse
    {
        foreach (['telegram.chat_id', 'telegram.chat_name', 'telegram.linked_at'] as $k) {
            Setting::put($k, null);
        }

        return redirect()->route('hq.settings')->withFragment('telegram')->with('flash', 'Telegram diputus.');
    }

    public function createToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        [, $plain] = ApiToken::issue($data['name']);

        return redirect()->route('hq.settings')->withFragment('token')->with('new_token', $plain);
    }

    public function revokeToken(ApiToken $token): RedirectResponse
    {
        $token->delete();

        return redirect()->route('hq.settings')->withFragment('token')->with('flash', "Token “{$token->name}” dicabut.");
    }

    public function account(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:12'],
        ]);
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('hq.settings')->withFragment('akun')->with('flash', 'Akun disimpan.');
    }
}
