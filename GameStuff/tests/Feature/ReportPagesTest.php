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
}
