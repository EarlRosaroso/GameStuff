<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\User;
use LightOpenID;
use Illuminate\Support\Str;

class SteamLoginController extends Controller
{
    public function redirectToSteam()
    {
        // Proves in the callback that this browser started the login
        $state = Str::random(40);
        session(['steam_state' => $state]);

        $openid = $this->openId($state);
        $openid->identity = 'https://steamcommunity.com/openid';

        $url = $this->askSteam(fn () => $openid->authUrl());

        return $url ? redirect($url) : redirect('/')->with('error', 'Steam login failed.');
    }

    // In SteamLoginController, update the handleSteamCallback method:
    public function handleSteamCallback(Request $request)
    {
        $expected = $request->session()->pull('steam_state');
        $state = $request->query('state');
        if (!$expected || !is_string($state) || !hash_equals($expected, $state)) {
            return redirect('/')->with('error', 'Steam login failed.');
        }

        $openid = $this->openId($state);

        // Handle cancel
        if ($openid->mode === 'cancel') {
            return redirect('/')->with('error', 'Steam login cancelled.');
        }

        // validate() asks the server named in this value, so it must be Steam's; $request has a trimmed copy
        $claimedId = $openid->data['openid_claimed_id'] ?? null;
        if (is_string($claimedId) && preg_match('~^https://steamcommunity\.com/openid/id/(\d+)\z~', $claimedId, $matches) && $this->askSteam(fn () => $openid->validate())) {
            $steamId = $matches[1];

            // Check if Steam ID is already linked to another user
            $existingUser = User::where('steam_id', $steamId)->first();
            if (Auth::check()) {
                // User logged in → linking Steam
                $user = Auth::user();
                if ($existingUser && $existingUser->id !== $user->id) {
                    return redirect()->route('user.dashboard')
                        ->with('error', 'This Steam account is already linked to another user.');
                }

                $user->original_steam_id ??= $user->steam_id;
                $user->steam_id = $steamId;
                $user->save();

                return redirect()->route('user.dashboard')->with('success', 'Steam linked successfully!');
            }

            // Not logged in → returning user, same steps as the password login
            if ($existingUser) {
                if ($existingUser->two_factor_enabled && !$this->isDeviceTrusted($existingUser, $request)) {
                    return app(LoginController::class)->startTwoFactor($request, $existingUser);
                }

                Auth::login($existingUser);
                $request->session()->regenerate();

                return redirect()->route($existingUser->is_admin ? 'admin.dashboard' : 'user.dashboard');
            }

            // Holds the first Steam ID of a user who linked another Steam account
            if (User::where('original_steam_id', $steamId)->exists()) {
                return redirect()->route('login')
                    ->with('error', 'This Steam account was replaced by another one. Sign in with the Steam account you linked last.');
            }

            // Fetch Steam profile data
            $key = config('services.steam.api_key');
            // Only the name is needed from it, so sign-up still works when Steam does not answer
            $player = rescue(fn () => Http::get('https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v2/', [
                'key' => $key,
                'steamids' => $steamId,
            ])->json('response.players.0'));

            // Usernames are unique, part of the profile URL and without HTML; Steam names are not
            $username = trim(str_replace(['<', '>', '/', '\\'], '', $player['personaname'] ?? ''));
            if ($username === '' || User::where('username', $username)->exists()) {
                $username = trim("{$username}_{$steamId}", '_');
            }

            // Create a new user
            $user = User::create([
                'steam_id' => $steamId,
                'username' => $username,
                'email' => $steamId . '@steam',
                'password' => Str::random(40), // nobody knows it, so it cannot be used to log in
                'needs_password' => true,
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('user.dashboard')->with('success', 'Logged in with Steam!');
        }

        return redirect('/')->with('error', 'Steam login failed.');
    }

    private function askSteam(callable $question)
    {
        try {
            // The library has no time limit, so stop here if Steam already hangs
            Http::timeout(5)->head('https://steamcommunity.com/openid');

            return $question();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    private function openId(string $state): LightOpenID
    {
        $url = rtrim(config('app.url'), '/'); // not the Host header, which the visitor controls
        $openid = app(LightOpenID::class, ['host' => $url]);
        $openid->returnUrl = $url . route('steam.callback', ['state' => $state], false); // must be the same in both steps
        $openid->verify_peer = true; // the library does not check certificates by default
        $openid->cainfo = ini_get('openssl.cafile') ?: null; // its fallback without cURL cannot work without a path

        return $openid;
    }

    // Add these methods to SteamLoginController:
    protected function isDeviceTrusted($user, Request $request)
    {
        $trustedDevices = $user->trusted_devices ?? [];
        $deviceId = $this->getDeviceId($request);
        
        foreach ($trustedDevices as $device) {
            if ($device['device_id'] === $deviceId) {
                // Check if device is still valid (30 days)
                if (strtotime($device['trusted_until']) > time()) {
                    return true;
                }
            }
        }
        
        return false;
    }

    protected function getDeviceId(Request $request)
    {
        $components = [
            $request->userAgent(),
            $request->ip(),
            $request->header('Accept-Language'),
        ];
        
        return hash('sha256', implode('|', $components));
    }
}