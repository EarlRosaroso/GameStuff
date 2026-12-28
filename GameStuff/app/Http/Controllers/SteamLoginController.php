<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use App\Models\User;
use LightOpenID;

class SteamLoginController extends Controller
{
    public function redirectToSteam()
    {
        $openid = new \LightOpenID('http://127.0.0.1:8000');
        $openid->returnUrl = route('steam.callback'); // ensure Steam redirects properly
        $openid->identity = 'https://steamcommunity.com/openid';

        return redirect($openid->authUrl());
    }

    // In SteamLoginController, update the handleSteamCallback method:
    public function handleSteamCallback(Request $request)
    {
        $openid = new \LightOpenID('http://127.0.0.1:8000');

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
            $response = Http::withOptions(['verify' => false])
                ->get('https://api.steampowered.com/ISteamUser/GetPlayerSummaries/v2/', [
                    'key' => $key,
                    'steamids' => $steamId,
                ]);

            $player = $response['response']['players'][0] ?? null;

            // Create a new user
            $user = User::create([
                'steam_id' => $steamId,
                'name' => $player['personaname'] ?? 'SteamUser',
                'email' => $steamId . '@steam',
                'password' => bcrypt('steam-auth'),
            ]);

            Auth::login($user);
            return redirect()->route('user.dashboard')->with('success', 'Logged in with Steam!');
        }

        return redirect('/')->with('error', 'Steam login failed.');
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