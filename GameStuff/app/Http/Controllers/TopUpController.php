<?php

namespace App\Http\Controllers;

use App\Models\TopUp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use GuzzleHttp\Client;

class TopUpController extends Controller
{
    private $secretKey;

    public function __construct()
    {
        $this->secretKey = env('PAYMONGO_SECRET_KEY');
    }

    public function createPayment(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:100|max:10000',
            'coins'  => 'required|numeric'
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $amount = $request->amount;
            $coins = $request->coins;

            // Create top-up record
            $topUp = TopUp::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'gs_coins' => $coins,
                'payment_method' => 'gcash',
                'status' => 'pending'
            ]);

            $client = new Client();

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
                'message' => 'Payment creation failed: ' . $e->getMessage()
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
                // Mark as completed if not already
                if (!$topUp->isCompleted()) {
                    DB::transaction(function () use ($topUp, $paymentStatus) {
                        $topUp->markAsCompleted([
                            'verified_at' => now(),
                            'source' => 'return_url',
                            'payment_status' => $paymentStatus
                        ]);
                    });
                }

                return view('user.payment-success', [
                    'topUp' => $topUp,
                    'coins' => $topUp->gs_coins,
                    'amount' => $topUp->amount
                ]);
            }

            // Show processing page if payment is still pending
            if ($paymentStatus === 'awaiting_payment_method' || $paymentStatus === 'processing') {
                return view('user.payment-processing', [
                    'topUp' => $topUp
                ]);
            }

            // If payment failed, redirect to failed page
            return redirect()->route('topup.payment-failed')
                ->with('error', 'Payment was not successful. Please try again.');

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
        $payload = $request->all();
        Log::info('PayMongo webhook received', $payload);

        try {
            $eventType = $payload['data']['attributes']['type'] ?? null;
            
            if ($eventType === 'payment.paid') {
                $this->handlePaymentPaid($payload);
            }

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Webhook handling failed: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function handlePaymentPaid($payload)
    {
        $paymentIntentId = $payload['data']['attributes']['data']['attributes']['payment_intent_id'] ?? null;
        
        if (!$paymentIntentId) {
            Log::warning('No payment_intent_id found in webhook payload');
            return;
        }

        $topUp = TopUp::where('payment_id', $paymentIntentId)
            ->where('status', 'pending')
            ->first();

        if ($topUp) {
            DB::transaction(function () use ($topUp, $payload) {
                $topUp->markAsCompleted([
                    'webhook_received_at' => now(),
                    'source' => 'webhook',
                    'webhook_type' => 'payment.paid'
                ]);

                Log::info('TopUp completed via webhook', [
                    'top_up_id' => $topUp->id,
                    'user_id' => $topUp->user_id,
                    'coins_added' => $topUp->gs_coins,
                    'new_balance' => $topUp->user->gs_coins
                ]);
            });
        }
    }

    private function verifyPaymentStatus($paymentIntentId)
    {
        try {
            $client = new Client();
            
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