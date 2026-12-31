<?php

namespace App\Http\Controllers;

use App\Models\AuctionTransaction;
use App\Models\CashOutRequest;
use App\Models\MarketTransaction;
use App\Models\TopUp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use GuzzleHttp\Client;

class TopUpController extends Controller
{
    private $secretKey;

    public function __construct()
    {
        $this->secretKey = config('services.paymongo.secret_key');
    }

    public function showPage()
    {
        return view('user.topup-page', ['activity' => $this->recentActivity(Auth::id())]);
    }

    /**
     * The user's 5 newest top-ups, cash-outs and trades. Coins only get a sign once they really moved.
     */
    private function recentActivity($userId)
    {
        $entry = fn ($record, $title, $detail, $coins, $sign) => [
            'title' => $title,
            'detail' => $detail,
            'coins' => $coins,
            'sign' => $sign,
            'pending' => $record->status === 'pending',
            'date' => $record->created_at,
        ];

        $topUps = TopUp::where('user_id', $userId)->latest()->limit(5)->get()
            ->map(fn ($topUp) => $entry($topUp, 'Top-up', ucfirst($topUp->status), $topUp->gs_coins, $topUp->isCompleted() ? '+' : ''));

        $cashOuts = CashOutRequest::where('user_id', $userId)->latest()->limit(5)->get()
            ->map(fn ($cashOut) => $entry($cashOut, 'Cash-out', $cashOut->status === 'rejected' ? 'Rejected, coins returned' : ucfirst($cashOut->status),
                $cashOut->amount, $cashOut->status === 'completed' ? '-' : ''));

        $trades = fn ($model, $item) => $model::where(fn ($query) => $query->where('buyer_id', $userId)->orWhere('seller_id', $userId))
            ->whereIn('status', ['completed', 'pending'])
            ->with(["{$item}:id,name", 'buyer:id,username', 'seller:id,username'])
            ->latest()->limit(5)->get()
            ->map(function ($trade) use ($entry, $item, $userId) {
                $sold = $trade->seller_id === $userId;
                $person = ($sold ? $trade->buyer : $trade->seller)?->username ?? 'a deleted user';
                $pending = $trade->status === 'pending';

                return $entry($trade, ($sold ? 'Sold ' : 'Bought ') . ($trade->$item?->name ?? 'a deleted item'),
                    ($pending ? 'Pending, ' . ($sold ? 'to ' : 'from ') : ($sold ? 'To ' : 'From ')) . $person,
                    $trade->price, $pending ? '' : ($sold ? '+' : '-'));
            });

        return collect()
            ->concat($topUps)
            ->concat($cashOuts)
            ->concat($trades(MarketTransaction::class, 'item'))
            ->concat($trades(AuctionTransaction::class, 'auctionItem'))
            ->sortByDesc('date')
            ->take(5);
    }

    public function createPayment(Request $request)
    {
        $request->validate([
            'amount' => ['required', Rule::in([100, 200, 500, 1000, 2000])],
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $amount = (int) $request->amount;
            $coins = $amount; // 1 PHP = 1 GSCoin

            // Create top-up record
            $topUp = TopUp::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'gs_coins' => $coins,
                'payment_method' => 'gcash',
                'status' => 'pending'
            ]);

            $client = app(Client::class);

            // 1️⃣ Create PaymentIntent - SIMPLIFIED without problematic fields
            $piRes = $client->request('POST', 'https://api.paymongo.com/v1/payment_intents', [
                'body' => json_encode([
                    'data' => [
                        'attributes' => [
                            'amount' => $amount * 100, // Convert to centavos
                            'currency' => 'PHP',
                            'payment_method_allowed' => ['gcash'],
                            'capture_type' => 'automatic',
                            'description' => "Top-up for {$coins} GSCoins - GameStuff",
                        ]
                    ]
                ]),
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey),
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ]);

            $pi = json_decode($piRes->getBody()->getContents(), true);
            $paymentIntentId = $pi['data']['id'] ?? null;

            if (!$paymentIntentId) {
                throw new \Exception('PaymentIntent creation failed: ' . json_encode($pi));
            }

            // Update top-up with payment ID
            $topUp->update(['payment_id' => $paymentIntentId]);

            // 2️⃣ Create PaymentMethod for GCash
            $pmRes = $client->request('POST', 'https://api.paymongo.com/v1/payment_methods', [
                'body' => json_encode([
                    'data' => [
                        'attributes' => [
                            'type' => 'gcash',
                            'billing' => [
                                'name' => $user->username ?? 'Customer',
                                'email' => $user->email
                            ]
                        ]
                    ]
                ]),
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey),
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ]);

            $pm = json_decode($pmRes->getBody()->getContents(), true);
            $paymentMethodId = $pm['data']['id'] ?? null;

            if (!$paymentMethodId) {
                throw new \Exception('PaymentMethod creation failed: ' . json_encode($pm));
            }

            // 3️⃣ Attach PaymentMethod to PaymentIntent
            $returnUrl = route('topup.payment-success', ['top_up' => $topUp->id]);

            $attachRes = $client->request('POST', "https://api.paymongo.com/v1/payment_intents/{$paymentIntentId}/attach", [
                'body' => json_encode([
                    'data' => [
                        'attributes' => [
                            'payment_method' => $paymentMethodId,
                            'return_url' => $returnUrl
                        ]
                    ]
                ]),
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey),
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json'
                ]
            ]);

            $attach = json_decode($attachRes->getBody()->getContents(), true);
            
            // Get the checkout URL from the response
            $checkoutUrl = $attach['data']['attributes']['next_action']['redirect']['url'] ?? null;

            if (!$checkoutUrl) {
                // Alternative location for checkout URL
                $checkoutUrl = $attach['data']['attributes']['next_action']['redirect']['checkout_url'] ?? null;
                
                if (!$checkoutUrl) {
                    Log::error('No checkout URL found in response:', $attach);
                    throw new \Exception('Could not retrieve payment checkout URL. Please try again.');
                }
            }

            DB::commit();

            Log::info('GCash payment initialized successfully', [
                'top_up_id' => $topUp->id,
                'payment_intent' => $paymentIntentId,
                'checkout_url' => $checkoutUrl
            ]);

            return response()->json([
                'success' => true,
                'redirect_url' => $checkoutUrl,
                'top_up_id' => $topUp->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('TopUp creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'The payment could not be started. Please try again.'
            ], 500);
        }
    }

    public function paymentSuccess($topUpId)
    {
        try {
            $topUp = TopUp::where('id', $topUpId)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            // Verify payment status
            $paymentStatus = $this->verifyPaymentStatus($topUp->payment_id);

            if ($paymentStatus === 'succeeded') {
                // Does nothing if the webhook already completed it
                $topUp->markAsCompleted([
                    'verified_at' => now(),
                    'source' => 'return_url',
                    'payment_status' => $paymentStatus
                ]);

                return view('user.payment-success', [
                    'topUp' => $topUp,
                    'coins' => $topUp->gs_coins,
                    'amount' => $topUp->amount
                ]);
            }

            // Show pending page if payment is still in progress
            if (in_array($paymentStatus, ['processing', 'awaiting_next_action'], true)) {
                return view('user.payment-pending');
            }

            if ($paymentStatus === 'awaiting_payment_method') {
                return redirect()->route('topup.payment-failed')
                    ->with('error', 'Payment was not successful. Please try again.');
            }

            // Failed lookup or unrecognized status shouldn't claim the payment failed
            return view('user.payment-pending', ['statusUnknown' => true]);

        } catch (\Exception $e) {
            Log::error('Payment success handling failed: ' . $e->getMessage());
            return redirect()->route('topup.page')
                ->with('error', 'Payment verification failed. Please contact support if coins are not added.');
        }
    }

    public function paymentFailed()
    {
        return view('user.topup-failed');
    }

    public function handleWebhook(Request $request)
    {
        // Only trust the raw body, because that is what the signature covers
        $payload = json_decode($request->getContent(), true);

        if (!$this->hasValidSignature($request, $payload)) {
            Log::warning('PayMongo webhook rejected: invalid signature', ['ip' => $request->ip()]);
            return response()->json(['status' => 'error', 'message' => 'Invalid signature'], 401);
        }

        Log::info('PayMongo webhook received', [
            'event_id' => $payload['data']['id'] ?? null,
            'type' => $payload['data']['attributes']['type'] ?? null,
        ]);

        try {
            $eventType = $payload['data']['attributes']['type'] ?? null;
            
            if ($eventType === 'payment.paid') {
                $this->handlePaymentPaid($payload);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Webhook handling failed: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Webhook handling failed.'], 500);
        }
    }

    /**
     * Header format: t=<timestamp>,te=<test signature>,li=<live signature>
     * https://docs.paymongo.com/docs/developer-tools-webhook-setup-management
     */
    private function hasValidSignature(Request $request, $payload)
    {
        $secret = config('services.paymongo.webhook_secret');

        if (!$secret) {
            return false;
        }

        $parts = [];
        foreach (explode(',', (string) $request->header('Paymongo-Signature')) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$key] = $value;
        }

        $expected = hash_hmac('sha256', ($parts['t'] ?? '') . '.' . $request->getContent(), $secret);
        $isLive = ($payload['data']['attributes']['livemode'] ?? false) === true;

        // A test payment is not real money, so it must not credit coins on a live app
        if ($isLive !== str_starts_with((string) config('services.paymongo.secret_key'), 'sk_live_')) {
            return false;
        }

        return hash_equals($expected, $parts[$isLive ? 'li' : 'te'] ?? '');
    }

    private function handlePaymentPaid($payload)
    {
        $payment = $payload['data']['attributes']['data']['attributes'] ?? [];
        $paymentIntentId = $payment['payment_intent_id'] ?? null;
        
        if (!$paymentIntentId) {
            Log::warning('No payment_intent_id found in webhook payload');
            return;
        }

        $topUp = TopUp::where('payment_id', $paymentIntentId)
            ->where('status', 'pending')
            ->first();

        if (!$topUp) {
            return;
        }

        // PayMongo amounts are in centavos
        if (($payment['amount'] ?? null) !== (int) round($topUp->amount * 100) || ($payment['currency'] ?? null) !== 'PHP') {
            Log::error('Webhook payment does not match the top-up', ['top_up_id' => $topUp->id]);
            return;
        }

        $completed = $topUp->markAsCompleted([
            'webhook_received_at' => now(),
            'source' => 'webhook',
            'webhook_type' => 'payment.paid'
        ]);

        if ($completed) {
            Log::info('TopUp completed via webhook', [
                'top_up_id' => $topUp->id,
                'user_id' => $topUp->user_id,
                'coins_added' => $topUp->gs_coins,
                'new_balance' => $topUp->user->gs_coins
            ]);
        }
    }

    private function verifyPaymentStatus($paymentIntentId)
    {
        try {
            $client = app(Client::class);
            
            $response = $client->get("https://api.paymongo.com/v1/payment_intents/{$paymentIntentId}", [
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode($this->secretKey),
                ]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            return $data['data']['attributes']['status'] ?? 'unknown';

        } catch (\Exception $e) {
            Log::error('Payment status verification failed: ' . $e->getMessage());
            return 'unknown';
        }
    }

    public function getTransaction($topUpId)
    {
        try {
            $topUp = TopUp::where('id', $topUpId)
                ->where('user_id', Auth::id())
                ->firstOrFail();

            return response()->json([
                'success' => true,
                'topUp' => [
                    'id' => $topUp->id,
                    'amount' => $topUp->amount,
                    'coins' => $topUp->gs_coins,
                    'status' => $topUp->status,
                    'payment_method' => $topUp->payment_method,
                    'created_at' => $topUp->created_at->toISOString(),
                    'completed_at' => $topUp->completed_at?->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction not found'
            ], 404);
        }
    }
}