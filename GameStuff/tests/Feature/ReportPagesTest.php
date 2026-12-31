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
        $this->assertSame(3, preg_match_all('/<(?:select|textarea|input)[^>]* name="(?:type|description|image)"[^>]* required/', $main));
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
            $this->assertSame(['bugs' => 'Bugs', 'listing_problem' => 'Listing Problem', 'purchase' => 'Purchase', 'other' => 'Other'], $this->types($main));
            $this->assertStringNotContainsString('name="reported_user_id"', $main);
            $this->assertStringNotContainsString('data-next=', $main);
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
                'harassment' => 'Harassment / Abuse', 'fraud' => 'Fraud / Scamming', 'spam' => 'Spam / Advertising',
                'impersonation' => 'Impersonation', 'inappropriate_content' => 'Inappropriate Content',
                'cheating' => 'Cheating / Exploits', 'threats' => 'Threats / Hate Speech',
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
