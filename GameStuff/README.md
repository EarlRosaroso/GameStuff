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

The schedules close expired auctions hourly, unlock tradable items hourly, close incomplete listings every five minutes, and lift expired user restrictions once daily.

## Database

Import `../schema.sql` into MySQL/MariaDB; migrations do not cover the complete current schema. Configure the database in `.env`, then use `php artisan storage:link` if public storage links are needed.

## Tests

Tests are destructive to the database by design: `tests/TestCase.php` loads `../schema.sql` and refuses to run unless `DB_DATABASE` is `gamestuff_test`.

Create an empty `gamestuff_test` database, confirm `DB_CONNECTION=mysql` and `DB_DATABASE=gamestuff_test` in the test environment, and run:

```bash
php artisan test
```
