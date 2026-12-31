<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class TextStyleTest extends TestCase
{
    /** The code of every file, without comments and log lines */
    private function files(string $folder): array
    {
        $files = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__ . "/../../{$folder}", \FilesystemIterator::SKIP_DOTS)) as $file) {
            $files[$file->getPathname()] = preg_replace('~\{\{--.*?--\}\}|^\s*(//|\*|/\*)\N*|^\N*\bLog::\N*~ms', '', file_get_contents($file));
        }

        return $files;
    }

    public function test_the_texts_say_gscoins_and_cash_out(): void
    {
        // A word next to a space is text; "cashout" in routes, keys and variables has none on that side
        $wrong = '~\bGS[ -]coins?\b|(?<=[a-z,.] )cashouts?(?=[ .,!?<])|[>\'"]cashouts?(?= [a-z])~i';

        foreach ($this->files('resources/views') + $this->files('app') as $path => $code) {
            preg_match_all($wrong, $code, $matches);
            $this->assertSame([], $matches[0], $path);
        }
    }

    public function test_page_titles_end_with_the_site_name(): void
    {
        $titles = [];
        foreach ($this->files('resources/views') as $path => $code) {
            if (!str_contains($code, '<x-layout')) continue;
            $this->assertSame(1, preg_match('/<x-layout\s[^\n]* - GameStuff\'?"/', $code), $path);
            $titles[] = $path;
        }

        $this->assertNotEmpty($titles);
    }
}
