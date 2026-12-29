<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\TopUp;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;

class TopUpTest extends CoinTestCase
{
    private array $payMongoRequests = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.paymongo.webhook_secret' => 'test-webhook-secret',
            'services.paymongo.secret_key' => 'sk_test_dummy',
        ]);
        $this->fakePayMongo(); // no answers queued: any call to PayMongo fails
    }

    private function fakePayMongo(array ...$answers): void
    {
        $stack = HandlerStack::create(new MockHandler(
            array_map(fn ($answer) => new Response(200, [], json_encode(['data' => $answer])), $answers)
        ));
        $stack->push(Middleware::history($this->payMongoRequests));
        $this->app->instance(Client::class, new Client(['handler' => $stack]));
    }

    private function pendingTopUp(User $user): TopUp
    {
        return TopUp::create([
            'user_id' => $user->id, 'amount' => 100, 'gs_coins' => 100,
            'status' => 'pending', 'payment_id' => 'pi_test_' . $user->id,
        ]);
    }

    private function body(TopUp $topUp, array $payment = [], bool $live = false): string
    {
        return json_encode(['data' => ['id' => 'evt_1', 'attributes' => [
            'type' => 'payment.paid',
            'livemode' => $live,
            'data' => ['attributes' => $payment + [
                'amount' => 10000, 'currency' => 'PHP', 'payment_intent_id' => $topUp->payment_id,
            ]],
        ]]]);
    }

    private function sign(string $body, string $part = 'te', string $secret = 'test-webhook-secret'): string
    {
        $parts = ['te' => '', 'li' => ''];
        $parts[$part] = hash_hmac('sha256', "1700000000.{$body}", $secret);

        return "t=1700000000,te={$parts['te']},li={$parts['li']}";
    }

    private function webhook(string $body, ?string $signature)
    {
        $server = ['CONTENT_TYPE' => 'application/json'];
        if ($signature !== null) {
            $server['HTTP_PAYMONGO_SIGNATURE'] = $signature;
        }

        return $this->call('POST', '/topup/webhook', [], [], [], $server, $body);
    }

    public function test_only_official_packages_are_accepted(): void
    {
        $user = $this->user();

        foreach ([99, 150, 10000, '100.5', null] as $amount) {
            $this->actingAs($user)->postJson('/topup/create-payment', ['amount' => $amount])->assertStatus(422);
        }

        $this->assertSame(0, TopUp::where('user_id', $user->id)->count());
    }

    public function test_the_server_decides_the_coins(): void
    {
        $user = $this->user();
        $this->fakePayMongo(
            ['id' => 'pi_1'],
            ['id' => 'pm_1'],
            ['attributes' => ['next_action' => ['redirect' => ['url' => 'https://pay.test']]]],
        );

        $this->actingAs($user)->postJson('/topup/create-payment', ['amount' => 100, 'coins' => 999999])
            ->assertOk()->assertJson(['redirect_url' => 'https://pay.test']);

        $this->assertSame(100, TopUp::where('user_id', $user->id)->sole()->gs_coins);
        $sent = json_decode($this->payMongoRequests[0]['request']->getBody(), true);
        $this->assertSame(10000, $sent['data']['attributes']['amount']);
    }

    public function test_webhook_without_a_valid_signature_is_refused(): void
    {
        $user = $this->user();
        $topUp = $this->pendingTopUp($user);
        $body = $this->body($topUp);

        $this->webhook($body, null)->assertStatus(401);
        $this->webhook($body, 'garbage')->assertStatus(401);
        $this->webhook($body, $this->sign($body, 'te', 'wrong-secret'))->assertStatus(401);
        $this->webhook($body . ' ', $this->sign($body))->assertStatus(401);
        $this->webhook($body, $this->sign($body, 'li'))->assertStatus(401); // test event signed as live

        config(['services.paymongo.webhook_secret' => null]);
        $this->webhook($body, $this->sign($body, 'te', ''))->assertStatus(401);

        $this->assertCoins($user, 0, 0);
        $this->assertTrue($topUp->fresh()->isPending());
    }

    public function test_signed_webhook_credits_once_without_login(): void
    {
        foreach (['te' => false, 'li' => true] as $part => $live) {
            config(['services.paymongo.secret_key' => $live ? 'sk_live_dummy' : 'sk_test_dummy']);
            $user = $this->user(5);
            $topUp = $this->pendingTopUp($user);
            $body = $this->body($topUp, [], $live);

            $this->webhook($body, $this->sign($body, $part))->assertOk();
            $this->webhook($body, $this->sign($body, $part))->assertOk();

            $this->assertGuest();
            $this->assertCoins($user, 105, 0);
            $this->assertTrue($topUp->fresh()->isCompleted());
        }
    }

    public function test_webhook_from_the_other_mode_is_refused(): void
    {
        $user = $this->user();
        $topUp = $this->pendingTopUp($user);

        foreach (['sk_live_dummy' => false, 'sk_test_dummy' => true] as $key => $live) {
            config(['services.paymongo.secret_key' => $key]);
            $body = $this->body($topUp, [], $live);
            $this->webhook($body, $this->sign($body, $live ? 'li' : 'te'))->assertStatus(401);
        }

        $this->assertCoins($user, 0, 0);
        $this->assertTrue($topUp->fresh()->isPending());
    }

    public function test_webhook_with_another_amount_or_currency_credits_nothing(): void
    {
        $user = $this->user();
        $topUp = $this->pendingTopUp($user);

        foreach ([['amount' => 100], ['currency' => 'USD']] as $payment) {
            $body = $this->body($topUp, $payment);
            $this->webhook($body, $this->sign($body))->assertOk();
        }

        $this->assertCoins($user, 0, 0);
        $this->assertTrue($topUp->fresh()->isPending());
    }

    public function test_return_page_and_webhook_credit_once(): void
    {
        $user = $this->user();
        $topUp = $this->pendingTopUp($user);
        $stale = TopUp::find($topUp->id); // loaded while still pending, like a racing request
        $body = $this->body($topUp);
        $this->fakePayMongo(['attributes' => ['status' => 'succeeded']]);

        $this->webhook($body, $this->sign($body))->assertOk();
        $this->actingAs($user)->get("/topup/payment-success/{$topUp->id}")->assertOk();
        $this->assertFalse($stale->markAsCompleted());

        $this->assertCoins($user, 100, 0);
    }

    public function test_return_page_credits_nothing_unless_the_payment_succeeded(): void
    {
        $user = $this->user(5);
        $topUp = $this->pendingTopUp($user);

        foreach (['processing', 'awaiting_next_action', 'awaiting_payment_method'] as $status) {
            $this->fakePayMongo(['attributes' => ['status' => $status]]);

            $response = $this->actingAs($user)->get("/topup/payment-success/{$topUp->id}");

            $status === 'awaiting_payment_method'
                ? $response->assertRedirect(route('topup.payment-failed'))
                : $response->assertOk()->assertViewIs('user.payment-pending')->assertSee('Waiting for GCash Payment');
            $this->assertCoins($user, 5, 0);
            $this->assertTrue($topUp->fresh()->isPending());
        }
    }

    public function test_return_page_does_not_say_payment_failed_when_status_cannot_be_checked(): void
    {
        $user = $this->user(5);
        $topUp = $this->pendingTopUp($user);

        $cases = [
            [], // empty MockHandler: PayMongo call throws, verifyPaymentStatus returns 'unknown'
            [['attributes' => []]],
            [['attributes' => ['status' => 'some_new_status']]],
        ];

        foreach ($cases as $answers) {
            $this->fakePayMongo(...$answers);

            $response = $this->actingAs($user)->get("/topup/payment-success/{$topUp->id}");

            $response->assertOk()
                ->assertViewIs('user.payment-pending')
                ->assertViewHas('statusUnknown', true)
                ->assertSee('Unable to Check Payment')
                ->assertSee("We couldn't check your payment status yet.", false)
                ->assertSee('Check Status')
                ->assertSee('window.location.reload()', false);

            // The page itself: the script of the shared header has its own "failed" texts
            $this->assertSame(1, preg_match('/<main\b.*?<\/main>/s', $response->getContent(), $main));
            $body = strtolower($main[0]);
            $this->assertStringNotContainsString('failed', $body);
            $this->assertStringNotContainsString('not charged', $body);
            $this->assertCoins($user, 5, 0);
            $this->assertTrue($topUp->fresh()->isPending());
        }
    }

    public function test_only_the_webhook_is_a_csrf_exception(): void
    {
        // CSRF is skipped while testing, so check the list itself
        $except = (new \ReflectionProperty(VerifyCsrfToken::class, 'except'))
            ->getValue($this->app->make(VerifyCsrfToken::class));

        $this->assertSame([ltrim(route('topup.webhook', [], false), '/')], $except);
        $this->assertNotContains('auth', app('router')->getRoutes()->getByName('topup.webhook')->gatherMiddleware());
    }
}
