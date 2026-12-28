<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Runs before DatabaseTransactions opens its transaction, because creating tables would commit it.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        // schema.sql drops tables, so never touch any other database
        $database = DB::selectOne('select database() as name')->name;
        if ($database !== 'gamestuff_test') {
            throw new RuntimeException("Tests only run on gamestuff_test, not on '{$database}'.");
        }

        // The migrations are incomplete; users is the last table in schema.sql
        if (!Schema::hasTable('users')) {
            DB::unprepared(file_get_contents(base_path('../schema.sql')));
        }
    }
}
