<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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

        // migrate:fresh drops every table, so never touch any other database
        $database = DB::selectOne('select database() as name')->name;
        if ($database !== 'gamestuff_test') {
            throw new RuntimeException("Tests only run on gamestuff_test, not on '{$database}'.");
        }

        if (!RefreshDatabaseState::$migrated) {
            Artisan::call('migrate:fresh');
            RefreshDatabaseState::$migrated = true;
        }
    }
}
