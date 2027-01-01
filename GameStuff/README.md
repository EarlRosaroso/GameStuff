# GameStuff Web Application

This directory contains the Laravel 10 web application for the GameStuff marketplace. The repository-level [`README.md`](../README.md) has full setup and service-run instructions.

## Development

Start the app from this directory:

```bash
php artisan serve
```

Scheduled maintenance is defined in `app/Console/Kernel.php`. Keep this running during local development:

```bash
php artisan schedule:work
```

The schedules close expired auctions every minute, unlock tradable items hourly, close incomplete listings every five minutes, and lift expired user restrictions every five minutes.

## Database

Create an empty MySQL/MariaDB database, configure it in `.env` and run `php artisan migrate`. On an existing database the same command keeps your tables and data. It adds missing tables and runs new migrations; it does not fix other differences from `../schema.sql`. Use `php artisan storage:link` if public storage links are needed.

To change a table, add a new migration and make the same change in `../schema.sql`. A test fails if they differ.

## Tests

Tests are destructive to the database by design: `tests/TestCase.php` runs `migrate:fresh`, which drops every table, and refuses to run unless `DB_DATABASE` is `gamestuff_test`.

Create an empty `gamestuff_test` database, confirm `DB_CONNECTION=mysql` and `DB_DATABASE=gamestuff_test` in the test environment, and run:

```bash
php artisan test
```
