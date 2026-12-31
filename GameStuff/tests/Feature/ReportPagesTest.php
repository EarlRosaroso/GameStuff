<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReportPagesTest extends CoinTestCase
{
    /** The content of the page, which must be on the shared layout */
    private function page(string $url, User $user): string
    {
        $main = strstr($this->actingAs($user)->get($url)->assertOk()
            ->assertSee('css/app.css')->assertSee('class="side-nav"', false)
            ->assertDontSee('<style', false)->assertDontSee('googleapis')->getContent(), '<main');
        $this->assertSame(1, substr_count($main, '<h1>'));
        $this->assertDoesNotMatchRegularExpression('/ style="|class="fa[srb]? |console\.log|innerHTML|alert\(/', $main);
        $this->assertStringContainsString('action="' . route('reports.store') . '" id="reportForm" enctype="multipart/form-data"', $main);
        preg_match_all('/<(?:select|textarea|input)[^>]* name="(\w+)"[^>]* required/', $main, $required);
        $this->assertSame(['type', 'description'], $required[1]);
        $this->assertStringContainsString('2 MB at most', $main);

        return $main;
    }

    private function types(string $main): array
    {
        preg_match_all('/<option value="(\w+)"[^>]*>([^<]*)</', $main, $options);

        return array_combine($options[1], $options[2]);
    }

    public function test_the_general_report_page(): void
    {
        foreach ([['/reports', $this->user()], ['/reports/create/general', $this->admin()]] as [$url, $user]) {
            $main = $this->page($url, $user);
            $this->assertSame(['bugs' => 'Bugs', 'listing_problem' => 'Listing problem', 'purchase' => 'Purchase', 'other' => 'Other'], $this->types($main));
            $this->assertStringNotContainsString('name="reported_user_id"', $main);
            $this->assertStringContainsString('data-next="' . route('reports.index') . '"', $main);
            $this->assertSame($url === '/reports', str_contains($main, 'You have not sent any reports yet.'));
        }
    }

    public function test_the_report_user_page(): void
    {
        $other = $this->user();
        $other->update(['username' => '<b onclick="x">Tom & "Jerry"\'']);
        $other->profile()->create(['profile_code' => 'A1', 'profile_picture' => 'theirs.png']);

        foreach ([$this->user(), $this->admin()] as $user) {
            $main = $this->page("/reports/create/user?reported_user_id={$other->id}", $user);
            $this->assertSame([
                'harassment' => 'Harassment / abuse', 'fraud' => 'Fraud / scamming', 'spam' => 'Spam / advertising',
                'impersonation' => 'Impersonation', 'inappropriate_content' => 'Inappropriate content',
                'cheating' => 'Cheating / exploits', 'threats' => 'Threats / hate speech',
            ], $this->types($main));
            $this->assertSame(1, substr_count($main, 'reported_user_id'));
            $this->assertStringContainsString('name="reported_user_id" value="' . $other->id . '"', strstr($main, '<form'));
            $this->assertStringContainsString('You are about to report <strong>' . e($other->username) . '</strong>', $main);
            $this->assertStringNotContainsString('<b onclick', $main);
            $this->assertStringContainsString('storage/theirs.png', $main);
            $this->assertStringContainsString('False reports may be penalised', $main);
            $this->assertStringContainsString('data-next="' . route('user.dashboard') . '"', $main);
        }
    }

    public function test_an_unknown_user_cannot_be_reported(): void
    {
        $this->actingAs($this->user())->from('/reports');
        foreach (['', '?reported_user_id=0'] as $query) {
            $this->get("/reports/create/user$query")->assertRedirect('/reports')->assertSessionHas('error', 'User not found.');
        }
        $this->followingRedirects()->get('/reports/create/user')->assertSee('<p>User not found.</p>', false);
    }

    public function test_a_report_is_stored_and_the_admins_are_told(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        [$user, $other, $admin] = [$this->user(), $this->user(), $this->admin()];
        $send = fn (array $data, array $headers = []) => $this->actingAs($user)->post('/reports', $data + [
            'image' => UploadedFile::fake()->createWithContent('proof.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
        ], $headers);
        $stored = function (string $type, ?int $reported) use ($user, $admin) {
            $report = Report::where('user_id', $user->id)->latest('id')->first();
            $this->assertSame([$type, "About $type", $reported, 0], [$report->type, $report->description, $report->reported_user_id, (int) $report->status]);
            $this->assertStringStartsWith('reports/', $report->image_url);
            Storage::disk('local')->assertExists($report->image_url);
            $this->assertSame([], Storage::disk('public')->allFiles());
            $this->assertSame($report->id, Notification::where(['user_id' => $admin->id, 'type' => 'user_report'])->latest('id')->first()->data['report_id']);

            return $report->id;
        };

        $answer = $send(['type' => 'fraud', 'description' => 'About fraud', 'reported_user_id' => $other->id], ['X-Requested-With' => 'XMLHttpRequest']);
        $answer->assertOk()->assertExactJson(['success' => true, 'message' => 'Report submitted successfully.', 'report_id' => $stored('fraud', $other->id)]);

        $send(['type' => 'bugs', 'description' => 'About bugs'])->assertRedirect(route('reports.index'));
        $stored('bugs', null);
        $this->get('/reports')->assertSee('<p class="notice" role="status">Report submitted successfully.</p>', false);
    }

    public function test_the_image_is_optional(): void
    {
        $this->actingAs($user = $this->user())->post('/reports', ['type' => 'bugs', 'description' => 'x'])->assertSessionHas('success');
        $this->assertNull(Report::where('user_id', $user->id)->sole()->image_url);
    }

    public function test_users_and_admins_see_only_their_own_reports(): void
    {
        $other = $this->user();
        $other->update(['username' => '<b>Tom']);
        $report = fn (User $user, array $data = []) => Report::create($data + ['user_id' => $user->id, 'type' => 'bugs', 'description' => 'x', 'status' => 0]);
        $report($other, ['description' => 'Not yours']);

        foreach ([$this->user(), $this->admin()] as $user) {
            $this->travelTo('2026-03-09 12:00');
            $report($user, ['type' => 'old_<i>type', 'description' => '<b>' . str_repeat('x', 200), 'status' => 1]);
            $this->travelTo('2026-03-10 12:00');
            $report($user, ['type' => 'fraud', 'reported_user_id' => $other->id]);

            $main = $this->page("/reports?user_id={$other->id}", $user);
            preg_match_all('/<li class="news-item">.*?<strong>([^<]*)<.*?class="tag">([^<]*)<.*?· ([^<]*)</s', $main, $rows, PREG_SET_ORDER);
            $this->assertSame([
                ['Fraud / scamming', 'Open', 'Mar 10, 2026 12:00 PM'], ['Old &lt;i&gt;type', 'Closed', 'Mar 9, 2026 12:00 PM'],
            ], array_map(fn ($row) => array_slice($row, 1), $rows));
            $this->assertSame(1, substr_count($main, '<p>Reported user: &lt;b&gt;Tom</p>'));
            $this->assertStringContainsString('<p>&lt;b&gt;' . str_repeat('x', 147) . '...</p>', $main);
            $this->assertStringNotContainsString('Not yours', $main);
            $this->assertStringNotContainsString('aria-label="Pages"', $main);

            for ($i = 0; $i < 19; $i++) {
                $report($user);
            }
            $this->assertSame(20, substr_count($this->page('/reports', $user), 'class="news-item"'));
            $main = $this->page('/reports?page=2', $user);
            $this->assertSame([1, 1], [substr_count($main, 'class="news-item"'), substr_count($main, 'Old &lt;i&gt;type')]);
            $this->assertStringContainsString('Page 2 of 2', $main);
            $this->assertStringContainsString('This page does not exist', $this->page('/reports?page=3', $user));
        }
    }

    public function test_closing_a_report_tells_the_reporter_once(): void
    {
        [$user, $admin] = [$this->user(), $this->admin()];
        $report = Report::create(['user_id' => $user->id, 'type' => 'bugs', 'description' => 'x', 'status' => 0]);
        $this->actingAs($admin)->post("/reports/{$report->id}/resolve")->assertSessionHas('success');
        $this->post("/reports/{$report->id}/resolve")->assertSessionHas('error', 'Report is already resolved.');

        $message = "Your report #{$report->id} (Bugs) was closed.";
        $notification = Notification::where('user_id', $user->id)->sole();
        $this->assertSame(['report_closed', $report->id, $message, false],
            [$notification->type, $notification->data['report_id'], $notification->data['message'], $notification->is_read]);
        $this->actingAs($user)->get('/notifications')
            ->assertSeeInOrder(['href="' . route('reports.index') . '"', '<strong>Report closed</strong>', "<p>$message</p>"], false);
        $this->getJson('/api/notifications')->assertJsonPath('0.message', $message);
    }

    public function test_a_refused_report_shows_why_and_keeps_the_text(): void
    {
        $this->actingAs($this->user())->from('/reports');
        $this->post('/reports', [], ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*']) // as fetch sends it
            ->assertStatus(422)->assertJsonValidationErrors(['type', 'description']);

        $main = strstr($this->followingRedirects()->post('/reports', ['type' => 'purchase', 'description' => '<b>x', 'reported_user_id' => 0])->getContent(), '<main');
        $this->assertStringContainsString('<p>The selected reported user id is invalid.</p>', $main);
        $this->assertStringContainsString('<option value="purchase" selected>', $main);
        $this->assertStringContainsString('>&lt;b&gt;x</textarea>', $main);
    }

    public function test_reports_have_a_limit_per_user(): void
    {
        Storage::fake('local');
        [$user, $other] = [$this->user(), $this->user()];
        $ajax = ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*']; // as fetch sends it
        $send = fn (User $from, array $headers = []) => $this->actingAs($from)->from('/reports')->post('/reports', [
            'type' => 'purchase', 'description' => '<b>x', 'image' => UploadedFile::fake()->create('proof.gif', 1, 'image/gif'),
        ], $headers);
        $stored = fn () => [Report::where('user_id', $user->id)->count(), count(Storage::disk('local')->allFiles())];

        $this->freezeTime();
        for ($i = 0; $i < 10; $i++) {
            $send($user, $ajax)->assertOk();
        }
        $send($user, $ajax)->assertStatus(429)->assertHeader('Retry-After', 3600)
            ->assertExactJson(['errors' => ['form' => ['You have sent too many reports. Please try again in 60 minutes.']]]);

        // Without the script the form comes back with the text
        $this->travel(3541)->seconds();
        $error = 'You have sent too many reports. Please try again in 1 minute.';
        $send($user)->assertRedirect('/reports')->assertHeader('Retry-After', 59)->assertSessionHas('error', $error);
        $main = $this->page('/reports', $user);
        $this->assertStringContainsString("<p>$error</p>", $main);
        $this->assertStringContainsString('<option value="purchase" selected>', $main);
        $this->assertStringContainsString('>&lt;b&gt;x</textarea>', $main);
        $this->assertSame([10, 10], $stored());

        // Neither the other actions nor the other users are limited
        $this->postJson('/messages/store')->assertStatus(422);
        $this->postJson('/user/rate')->assertStatus(422);
        $send($other, $ajax)->assertOk();

        $this->travel(60)->seconds();
        $send($user, $ajax)->assertOk();
        $this->assertSame([11, 12], $stored()); // one image is from the other user
    }

    public function test_only_the_types_of_the_forms_are_accepted(): void
    {
        Storage::fake('local');
        $other = $this->user();
        $send = fn ($type) => $this->post('/reports', [
            'type' => $type, 'description' => 'x', 'image' => UploadedFile::fake()->create('proof.gif', 1, 'image/gif'),
        ], ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*']);

        $this->actingAs($refused = $this->user());
        foreach (['hacked', 'Bugs', '', ['bugs']] as $type) {
            $send($type)->assertStatus(422)->assertJsonValidationErrors('type');
        }
        $this->assertSame(0, Report::where('user_id', $refused->id)->count());
        $this->assertSame([], Storage::disk('local')->allFiles());

        $admin = $this->admin();
        foreach (['/reports', "/reports/create/user?reported_user_id={$other->id}"] as $url) {
            $user = $this->user(); // each has its own limit
            foreach ($this->types($this->page($url, $user)) as $type => $label) {
                $send($type)->assertOk();
                $this->assertSame($type, Report::where('user_id', $user->id)->latest('id')->first()->type);
                $this->assertSame($label, Notification::where('user_id', $admin->id)->latest('id')->first()->data['report_type']);
            }
        }

        Report::create(['user_id' => $other->id, 'type' => 'old_type', 'description' => 'x', 'status' => 0]); // from before this rule
        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('<td data-label="Type">Old type</td>', false);
    }
}
