<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Http;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Ask a trade bot to send an offer. Throws when no offer was sent.
     */
    protected function requestOffer(string $botUrl, array $payload)
    {
        try {
            // throw(): the bot answers 4xx/5xx when it did not send the offer
            return Http::withHeaders(['X-Internal-Token' => config('services.internal.token')])
                ->post("{$botUrl}/send-offer", $payload)->throw()->json();
        } catch (ConnectionException $e) {
            // On a timeout the bot may still send the offer, so the caller must keep waiting for its report
            if (!str_contains($e->getMessage(), 'cURL error 28')) {
                throw $e;
            }

            return null;
        }
    }
}

