<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrationTest extends TestCase
{
    protected function tearDown(): void
    {
        // Creating tables commits, so the next test needs a new database
        RefreshDatabaseState::$migrated = false;

        parent::tearDown();
    }

    /** A database from before the migrations covered every table: nothing recorded, one user with a notification */
    private function existingDatabase(): void
    {
        // Only the first migration, so that later ones still run on it
        Artisan::call('migrate:fresh', ['--path' => 'database/migrations/2025_12_29_000000_create_all_tables.php']);
        DB::table('migrations')->delete();

        $user = User::factory()->create(['gs_coins' => 500]);
        DB::table('notifications')->insert(['user_id' => $user->id, 'type' => 'test', 'data' => '{}']);
    }

    private function rows(): array
    {
        return [
            DB::table('users')->get(['id', 'email', 'gs_coins'])->all(),
            DB::table('notifications')->get(['id', 'user_id', 'type'])->all(),
        ];
    }

    private function assertMigrateKeepsRows(): void
    {
        $rows = $this->rows();
        $this->assertCount(1, $rows[0]);
        $this->assertCount(1, $rows[1]);

        $this->assertSame(0, Artisan::call('migrate'));

        $this->assertEquals($rows, $this->rows());
        $this->assertMatchesSchema();
    }

    private function structure(): array
    {
        $tables = [];
        foreach (DB::select('show tables') as $row) {
            $table = current((array) $row);
            $create = DB::selectOne("show create table `{$table}`")->{'Create Table'};
            $tables[$table] = preg_replace('/ AUTO_INCREMENT=\d+/', '', $create);
        }

        return $tables;
    }

    private function assertMatchesSchema(): void
    {
        $actual = $this->structure();

        Artisan::call('db:wipe'); // schema.sql would leave a table that it does not know
        DB::unprepared(file_get_contents(base_path('../schema.sql')));

        $this->assertEquals($this->structure(), $actual);
    }

    public function test_migrate_builds_the_same_database_as_schema_sql(): void
    {
        $this->assertSame(0, Artisan::call('migrate:fresh'));

        $this->assertMatchesSchema();
    }

    public function test_migrate_keeps_a_database_without_recorded_migrations(): void
    {
        $this->existingDatabase();

        $this->assertMigrateKeepsRows();
    }

    public function test_migrate_keeps_a_database_with_old_migrations(): void
    {
        $this->existingDatabase();
        DB::table('migrations')->insert([
            ['migration' => '2019_12_14_000001_create_personal_access_tokens_table', 'batch' => 1],
            ['migration' => '2025_09_10_151442_add_gs_coins_to_users_table', 'batch' => 2],
            ['migration' => '2025_11_02_115946_create_top_ups_table', 'batch' => 3],
        ]);

        $this->assertMigrateKeepsRows();
    }

    public function test_migrate_marks_only_steam_accounts_without_a_real_email_as_without_password(): void
    {
        $this->existingDatabase();
        $steam = User::factory()->create(['steam_id' => '76500000000000001', 'email' => '76500000000000001@steam']);
        User::factory()->create(['steam_id' => '76500000000000002', 'email' => 'linked@example.com']);
        User::factory()->create(['email' => 'unlinked@steam']);

        $this->assertSame(0, Artisan::call('migrate'));

        $this->assertSame([$steam->id], DB::table('users')->where('needs_password', 1)->pluck('id')->all());
        $this->assertSame($steam->password, DB::table('users')->where('id', $steam->id)->value('password'));
    }

    public function test_migrate_adds_only_a_missing_table(): void
    {
        $this->existingDatabase();
        DB::statement('drop table auction_bids');

        $this->assertMigrateKeepsRows();
    }

    public function test_migrate_saves_the_first_steam_id_from_the_email(): void
    {
        $this->existingDatabase();
        $replaced = User::factory()->create(['email' => '76500000000000001@steam', 'steam_id' => '76500000000000002']);
        $realEmail = User::factory()->create(['steam_id' => '76500000000000003']);
        DB::table('users')->update(['updated_at' => '2025-01-01 00:00:00']);

        foreach (['first run', 'repeated after it stopped before saving the IDs'] as $run) {
            $this->assertSame(0, Artisan::call('migrate'));

            $this->assertSame('76500000000000001', $replaced->fresh()->original_steam_id, $run);
            $this->assertNull($realEmail->fresh()->original_steam_id, $run);
            $this->assertSame(0, DB::table('users')->where('updated_at', '!=', '2025-01-01 00:00:00')->count(), $run);

            DB::table('users')->update(['original_steam_id' => null]);
            DB::table('migrations')->delete();
        }
    }

    public function test_migrate_keeps_old_cash_outs_without_a_reason_or_reference(): void
    {
        $this->existingDatabase();
        DB::table('cashout_requests')->insert(['user_id' => User::sole()->id, 'gcash_number' => '09123456789', 'amount' => 100, 'status' => 'rejected']);
        $old = (array) DB::table('cashout_requests')->sole();

        foreach (['first run', 'repeated after it stopped before it was recorded'] as $run) {
            $this->assertSame(0, Artisan::call('migrate'));

            $this->assertEquals($old + ['reject_reason' => null, 'gcash_reference' => null], (array) DB::table('cashout_requests')->sole(), $run);
            DB::table('migrations')->delete();
        }
    }

    public function test_migrate_keeps_old_listings_on_sale(): void
    {
        $this->existingDatabase();
        $item = ['user_id' => User::sole()->id, 'steam_asset_id' => '1', 'classid' => '2', 'instanceid' => '3', 'name' => 'AK-47', 'appid' => 730, 'contextid' => '2'];
        DB::table('market_items')->insert($item);
        DB::table('auction_items')->insert($item + ['starting_bid' => 10, 'end_time' => '2027-01-01 00:00:00']);
        $rows = fn () => array_map(fn ($table) => (array) DB::table($table)->sole(), ['market_items', 'auction_items']);
        $old = array_map(fn ($row) => $row + ['takedown_reason' => null], $rows());

        foreach (['first run', 'repeated after it stopped before it was recorded', 'stopped between the tables'] as $run) {
            $this->assertSame(0, Artisan::call('migrate'));

            $this->assertEquals($old, $rows(), $run);
            DB::table('migrations')->delete();
            if ($run !== 'first run') {
                DB::statement('alter table auction_items drop column takedown_reason');
            }
        }
    }
}
