<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;

class InfoPagesTest extends CoinTestCase
{
    private const PAGES = ['terms' => 'Terms of Service', 'privacy' => 'Privacy Policy', 'contact' => 'Contact', 'help' => 'Help'];

    /** The text without tags and extra spaces, in lower case */
    private function text(string $html): string
    {
        return strtolower(trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html)))));
    }

    public function test_everyone_can_open_the_pages_from_the_footer(): void
    {
        foreach ([[null, '/'], [$this->user(), '/user/profile'], [$this->admin(), '/admin/dashboard']] as [$visitor, $home]) {
            if ($visitor) {
                $this->actingAs($visitor);
            }
            foreach ([$home, '/no/such/page'] as $url) {
                preg_match('~<footer.*?</footer>~s', $this->get($url)->getContent(), $footer);
                preg_match_all('~<a href="([^"]+)">([^<]+)</a>~', $footer[0] ?? '', $links);
                $this->assertSame(array_values(self::PAGES), $links[2], $url);
                $this->assertSame(array_map('route', array_keys(self::PAGES)), $links[1], $url);
            }
            foreach (self::PAGES as $name => $title) {
                $html = $this->get(route($name))->assertOk()->assertSee("<title>{$title} - GameStuff</title>", false)
                    ->assertSee("<h1>{$title}</h1>", false)->assertSee('<footer', false)->getContent();
                $this->assertSame(1, substr_count($html, '<h1'), $name);
            }
        }
    }

    public function test_one_contact_address_is_used_everywhere(): void
    {
        foreach (['terms', 'privacy', 'contact'] as $name) {
            $this->get(route($name))->assertSee('href="mailto:gamestuff.support@gmail.com"', false);
        }
        foreach ([...File::allFiles(resource_path()), ...File::allFiles(app_path())] as $file) {
            $this->assertDoesNotMatchRegularExpression('/support@gamestuff\.app|gamestuffcs@/', $file->getContents(), $file->getPathname());
        }
    }

    public function test_privacy_and_help_name_their_topics(): void
    {
        $topics = [
            'privacy' => ['email address', 'steam id', 'gcash number', 'chats', 'reports', 'how to ask for deletion'],
            'help' => ['gscoins', 'top-ups', 'cash-outs', 'trade locks', 'auctions', 'steam trade offers'],
        ];
        foreach ($topics as $name => $words) {
            preg_match('~<main.*</main>~s', $this->get(route($name))->getContent(), $main);
            foreach ($words as $word) {
                $this->assertStringContainsString($word, $this->text($main[0]));
            }
        }
    }

    public function test_sign_up_and_top_up_use_the_terms_page(): void
    {
        $link = '<a href="' . route('terms') . '" target="_blank">';
        $terms = $this->get(route('terms'))->assertSee('<h2>1. ', false)->getContent();
        $signUp = $this->get('/register')->assertSee($link, false)->assertSee('<h3>1. ', false)->getContent();

        $this->assertSame(1, preg_match('~id="termsText"[^>]*>(.*?)<p class="muted">~s', $signUp, $dialog));
        $this->assertStringContainsString('11. contact information', $this->text($dialog[1]));
        $this->assertStringContainsString($this->text($dialog[1]), $this->text($terms));

        $this->actingAs($this->user())->get('/topup')->assertSee($link, false);
    }
}
