<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ChatServer
{
    /**
     * Send a real-time event, after the current transaction commits and the response is sent, so nobody waits
     * for the chat server. It is optional: a failure is only logged.
     */
    public static function emit(string $event, array $data): void
    {
        DB::afterCommit(fn () => app()->terminating(function () use ($event, $data) {
            // One request can send many events: do not wait for a stopped server each time
            if (Cache::has('chat-server-down')) {
                return;
            }

            try {
                Http::withHeaders(['X-Internal-Token' => config('services.internal.token')])
                    ->connectTimeout(1)
                    ->timeout(2)
                    ->post(config('services.chat.url') . "/{$event}", $data)
                    ->throw();
            } catch (\Exception $e) {
                if ($e instanceof ConnectionException) {
                    Cache::put('chat-server-down', true, 5);
                }

                Log::error('Failed to emit real-time event', ['event' => $event, 'error' => $e->getMessage()]);
            }
        }));
    }

    /**
     * Short-lived proof of who a browser is, checked by ChatServer/chat.js. Null without a shared secret.
     */
    public static function token(User $user): ?string
    {
        $secret = (string) config('services.internal.token');
        if ($secret === '') {
            return null;
        }

        $payload = rtrim(strtr(base64_encode(json_encode([
            'id' => $user->id,
            'username' => $user->username,
            'exp' => time() + 300,
        ])), '+/', '-_'), '=');

        // Signed with a derived key, so a token says nothing about the shared secret itself
        return $payload . '.' . hash_hmac('sha256', $payload, hash_hmac('sha256', 'chat-token', $secret));
    }
}
