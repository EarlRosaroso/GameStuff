<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayMongoService
{
    private $secretKey;
    private $publicKey;
    private $baseUrl = 'https://api.paymongo.com/v1';

    public function __construct()
    {
        $this->secretKey = trim(config('services.paymongo.secret_key'));
        $this->publicKey = trim(config('services.paymongo.public_key'));
        
        Log::info('PayMongo Service Initialized', [
            'secret_key_set' => !empty($this->secretKey),
            'secret_key_prefix' => $this->secretKey ? substr($this->secretKey, 0, 10) . '...' : 'NOT SET'
        ]);
    }

    /**
     * Create a payment intent
     */
    public function createPaymentIntent($amount, $description = 'GSCoins Purchase')
    {
        try {
            if (empty($this->secretKey)) {
                Log::error('PayMongoService: Secret key is empty!');
                return ['errors' => [['detail' => 'PayMongo secret key is not configured']]];
            }

            Log::info('Creating payment intent', [
                'amount' => $amount,
                'description' => $description
            ]);

            $amountInCentavos = $amount * 100;

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->withBasicAuth($this->secretKey, '')
            ->timeout(30)
            ->post($this->baseUrl . '/payment_intents', [
                'data' => [
                    'attributes' => [
                        'amount' => $amountInCentavos,
                        'payment_method_allowed' => ['gcash'],
                        'currency' => 'PHP',
                        'description' => $description,
                        'capture_type' => 'automatic'
                    ]
                ]
            ]);

            Log::info('PayMongo API Response Status: ' . $response->status());

            if ($response->successful()) {
                $result = $response->json();
                Log::info('Payment intent created successfully', [
                    'payment_intent_id' => $result['data']['id']
                ]);
                return $result;
            }

            Log::error('PayMongo API Error - Status: ' . $response->status() . ' - Body: ' . $response->body());
            return $response->json();

        } catch (\Exception $e) {
            Log::error('PayMongo API Exception: ' . $e->getMessage());
            return ['errors' => [['detail' => 'Service exception: ' . $e->getMessage()]]];
        }
    }

    /**
     * Create GCash payment source and get redirect URL
     */
    public function createGcashSource($paymentIntentId, $returnUrl, $amount, $description)
    {
        try {
            if (empty($this->secretKey)) {
                throw new \Exception('PayMongo secret key is not configured');
            }

            Log::info('Creating GCash source', [
                'payment_intent_id' => $paymentIntentId,
                'return_url' => $returnUrl,
                'amount' => $amount
            ]);

            $amountInCentavos = $amount * 100;

            // Create GCash source
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->withBasicAuth($this->secretKey, '')
            ->timeout(30)
            ->post($this->baseUrl . '/sources', [
                'data' => [
                    'attributes' => [
                        'type' => 'gcash',
                        'amount' => $amountInCentavos,
                        'currency' => 'PHP',
                        'redirect' => [
                            'success' => $returnUrl,
                            'failed' => $returnUrl . '?status=failed'
                        ]
                    ]
                ]
            ]);

            Log::info('GCash source creation response status: ' . $response->status());
            Log::info('GCash source creation response body: ' . $response->body());

            if ($response->successful()) {
                $sourceData = $response->json();
                
                if (isset($sourceData['data']['attributes']['redirect']['checkout_url'])) {
                    $redirectUrl = $sourceData['data']['attributes']['redirect']['checkout_url'];
                    
                    Log::info('GCash source created successfully', [
                        'source_id' => $sourceData['data']['id'],
                        'redirect_url' => $redirectUrl
                    ]);
                    
                    return [
                        'success' => true,
                        'redirect_url' => $redirectUrl,
                        'source_id' => $sourceData['data']['id']
                    ];
                } else {
                    Log::error('GCash source missing checkout URL', ['source_data' => $sourceData]);
                    return [
                        'success' => false,
                        'error' => 'GCash source created but no checkout URL returned'
                    ];
                }
            }

            $errorBody = $response->body();
            Log::error('GCash source creation failed - Status: ' . $response->status() . ' - Body: ' . $errorBody);
            
            return [
                'success' => false,
                'error' => 'Failed to create GCash source: ' . $errorBody
            ];

        } catch (\Exception $e) {
            Log::error('GCash source creation exception: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Retrieve payment intent
     */
    public function retrievePaymentIntent($paymentIntentId)
    {
        try {
            if (empty($this->secretKey)) {
                Log::error('PayMongoService: Secret key is empty for retrieval!');
                return null;
            }

            Log::info('Retrieving payment intent', ['payment_intent_id' => $paymentIntentId]);

            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->withBasicAuth($this->secretKey, '')
            ->get($this->baseUrl . "/payment_intents/{$paymentIntentId}");

            if ($response->successful()) {
                return $response->json();
            }

            Log::error('PayMongo Retrieve Error: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('PayMongo Retrieve Exception: ' . $e->getMessage());
            return null;
        }
    }

    // Add this method to your PayMongoService as an alternative
public function createGcashPaymentMethod($paymentIntentId, $returnUrl)
{
    try {
        if (empty($this->secretKey)) {
            throw new \Exception('PayMongo secret key is not configured');
        }

        Log::info('Creating GCash payment method and attaching', [
            'payment_intent_id' => $paymentIntentId
        ]);

        // Step 1: Create payment method
        $paymentMethodResponse = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
        ->withBasicAuth($this->secretKey, '')
        ->post($this->baseUrl . '/payment_methods', [
            'data' => [
                'attributes' => [
                    'type' => 'gcash'
                ]
            ]
        ]);

        if (!$paymentMethodResponse->successful()) {
            throw new \Exception('Failed to create payment method: ' . $paymentMethodResponse->body());
        }

        $paymentMethodData = $paymentMethodResponse->json();
        $paymentMethodId = $paymentMethodData['data']['id'];

        // Step 2: Attach payment method to payment intent
        $attachResponse = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
        ->withBasicAuth($this->secretKey, '')
        ->post($this->baseUrl . "/payment_intents/{$paymentIntentId}/attach", [
            'data' => [
                'attributes' => [
                    'payment_method' => $paymentMethodId,
                    'return_url' => $returnUrl
                ]
            ]
        ]);

        Log::info('Attach response status: ' . $attachResponse->status());
        Log::info('Attach response body: ' . $attachResponse->body());

        if ($attachResponse->successful()) {
            $attachData = $attachResponse->json();
            
            // Get the next action URL
            if (isset($attachData['data']['attributes']['next_action']['redirect']['url'])) {
                $redirectUrl = $attachData['data']['attributes']['next_action']['redirect']['url'];
                
                Log::info('GCash payment method attached successfully', [
                    'redirect_url' => $redirectUrl
                ]);
                
                return [
                    'success' => true,
                    'redirect_url' => $redirectUrl
                ];
            }
        }

        throw new \Exception('Failed to attach payment method: ' . $attachResponse->body());

    } catch (\Exception $e) {
        Log::error('GCash payment method creation exception: ' . $e->getMessage());
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

/**
 * Create payment from chargeable source
 */
public function createPaymentFromSource($sourceId, $amount)
{
    try {
        if (empty($this->secretKey)) {
            throw new \Exception('PayMongo secret key is not configured');
        }

        Log::info('Creating payment from source', [
            'source_id' => $sourceId,
            'amount' => $amount
        ]);

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
        ->withBasicAuth($this->secretKey, '')
        ->post($this->baseUrl . '/payments', [
            'data' => [
                'attributes' => [
                    'amount' => $amount,
                    'currency' => 'PHP',
                    'source' => [
                        'id' => $sourceId,
                        'type' => 'source'
                    ]
                ]
            ]
        ]);

        Log::info('Create payment from source response: ' . $response->status());
        Log::info('Create payment from source body: ' . $response->body());

        if ($response->successful()) {
            return $response->json();
        }

        Log::error('Failed to create payment from source: ' . $response->body());
        return null;

    } catch (\Exception $e) {
        Log::error('Create payment from source exception: ' . $e->getMessage());
        return null;
    }
}
}