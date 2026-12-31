<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

class ErrorPagesTest extends CoinTestCase
{
    private function assertErrorPage(TestResponse $response, int $status, string $title): void
    {
        $response->assertStatus($status)
            ->assertSee("<title>{$title} - GameStuff</title>", false)
            ->assertSee('class="btn primary" href="' . url('/') . '"', false);
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_an_unknown_address_is_not_found_for_everyone(): void
    {
        foreach ([null, $this->user(), $this->admin()] as $visitor) {
            if ($visitor) {
                $this->actingAs($visitor);
            }
            $this->assertErrorPage($this->get('/no/such/page'), 404, 'Page not found');
            $this->getJson('/no/such/page')->assertNotFound()->assertJsonStructure(['message']);
        }
    }

    public function test_missing_records_and_admin_pages_use_the_error_pages(): void
    {
        $this->actingAs($this->user());

        $this->assertErrorPage($this->get('/auction/999999'), 404, 'Page not found');
        $this->assertErrorPage($this->get('/profile/nobody-here'), 404, 'Page not found');
        $this->assertErrorPage($this->get('/admin/dashboard'), 403, 'No access');
    }

    public function test_the_other_error_pages_work_without_the_database(): void
    {
        config(['app.debug' => false]);
        // 419 and 503 happen before the session is read, so only the 500 route has the web middleware
        Route::get('/test-419', fn () => throw new TokenMismatchException('secret detail'));
        Route::middleware('web')->get('/test-500', fn () => throw new \RuntimeException('secret detail'));
        Route::get('/test-503', fn () => abort(503, 'secret detail'));
        $user = $this->user();

        $default = config('database.default');
        config([
            'database.connections.down' => ['driver' => 'sqlite', 'database' => storage_path('no-such.sqlite')],
            'database.default' => 'down',
        ]);

        try {
            foreach ([[], [Auth::guard()->getName() => $user->id]] as $session) {
                $this->withSession($session);
                foreach ([419 => 'Page expired', 500 => 'Something went wrong', 503 => 'Down for maintenance'] as $status => $title) {
                    $response = $this->get("/test-{$status}");
                    $this->assertErrorPage($response, $status, $title);
                    $response->assertDontSee('secret detail');
                }
            }
        } finally {
            config(['database.default' => $default]); // the test transaction is rolled back on this one
        }
    }

    public function test_json_errors_have_a_text_for_users(): void
    {
        config(['app.debug' => false]);
        Route::get('/test-419', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
        Route::get('/test-404', fn () => User::findOrFail(0));
        Route::get('/test-500', fn () => throw new \RuntimeException('secret detail'));
        Route::get('/test-403', fn () => abort(403, 'Written for users.'));

        foreach ([
            419 => 'Your session has expired. Reload the page and try again.',
            404 => 'This was not found. Reload the page and try again.',
            500 => 'Something went wrong. Please try again later.',
            403 => 'Written for users.',
        ] as $status => $message) {
            $this->getJson("/test-{$status}")->assertStatus($status)->assertExactJson(['message' => $message]);
        }
    }

    public function test_the_home_of_logged_in_users_is_a_real_page(): void
    {
        $route = Route::getRoutes()->match(Request::create(RouteServiceProvider::HOME));

        $this->assertFalse($route->isFallback);
    }
}
