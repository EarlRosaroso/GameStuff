<?php

namespace App\Http\Controllers;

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

        return redirect($openid->authUrl());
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

        // Validate OpenID
        if ($openid->mode && $openid->validate()) {
            $id = $openid->identity;
            if (!preg_match("/^https:\/\/steamcommunity.com\/openid\/id\/(\d+)$/", $id, $matches)) {
                return redirect('/')->with('error', 'Invalid Steam ID.');
            }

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

                $user->steam_id = $steamId;
                $user->save();

                return redirect()->route('user.dashboard')->with('success', 'Steam linked successfully!');
            }

            // Not logged in → prevent login if Steam ID already exists
            if ($existingUser) {
                return redirect('/')->with('error', 'This Steam account is already linked to another user.');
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
            ]);

            Auth::login($user);
            $request->session()->regenerate();
            return redirect()->route('user.dashboard')->with('success', 'Logged in with Steam!');
        }

        return redirect('/')->with('error', 'Steam login failed.');
    }

    private function openId(string $state): LightOpenID
    {
        $openid = app(LightOpenID::class, ['host' => 'http://127.0.0.1:8000']);
        $openid->returnUrl = route('steam.callback', ['state' => $state]); // must be the same in both steps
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