# GameStuff

A marketplace for trading, auctioning and collecting CS2 and Dota 2 items.

| Folder | What it is |
|---|---|
| `GameStuff` | Laravel 10 web app (PHP 8.1+) |
| `GameStuff/python` | Optional AI search service (FastAPI) |
| `ChatServer` | Socket.IO server for chat, live auctions, item viewers and notifications |
| `BNSBot`, `AUCBot` | Steam trade bots for buy/sell and auctions |
| `schema.sql` | Copy of the database structure, without data; the tests check that it matches the migrations |

## Setup

Requires PHP, Composer, MySQL/MariaDB (for example XAMPP) and Node.js 20.12 or later.

1. Create an empty database named `gamestuff`.
2. Set up the web app:

   ```
   cd GameStuff
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan storage:link
   ```

   Then fill in the database, mail, PayMongo and Steam values in `.env`. `APP_URL` must be the address people open the site with, because Steam sends them back there. `PAYMONGO_WEBHOOK_SECRET` is the secret PayMongo returns when you register the webhook `https://<your-domain>/topup/webhook` for `payment.paid`; without it every webhook is refused.

   Then create the tables:

   ```
   php artisan migrate
   ```

   If you already have a `gamestuff` database, run the same command. It keeps your tables and data. It adds missing tables and runs new migrations; it does not fix other differences from `schema.sql`.
3. Run `npm install` in `ChatServer`, `BNSBot` and `AUCBot`.
4. In `ChatServer`, `BNSBot` and `AUCBot`, copy `.env.example` to `.env`. In each bot folder, add that bot's Steam login.
5. Generate one shared secret and put the same value in `INTERNAL_API_TOKEN` in all four `.env` files (`GameStuff`, `ChatServer`, `BNSBot`, `AUCBot`):

   ```
   node -e "console.log(require('crypto').randomBytes(32).toString('hex'))"
   ```

   Without it the chat server and bots refuse to start, and the web app refuses the bots.

The chat server and bots only accept connections from the same computer.

## Run

Start each in its own terminal:

```
cd GameStuff    && php artisan serve
cd ChatServer   && node chat.js
cd BNSBot       && node bot1.js
cd AUCBot       && node bot2.js
```

The bots ask for a Steam Guard code when they sign in. The site opens at http://127.0.0.1:8000.

Keep `php artisan schedule:work` running in `GameStuff` for scheduled maintenance. The application uses it to close expired auctions every minute, unlock tradable items hourly, close incomplete listings every five minutes, and unban expired users every five minutes.

## Test

Create an empty database named `gamestuff_test` (the tests delete everything in it, build it with the migrations and refuse to run on any other database), then:

```
cd GameStuff
php artisan test
```

To change a table, add a new migration and make the same change in `schema.sql`. A test fails if they differ.

For the chat server and bots, run `node --test tests/services.test.js` in the main folder. It does not log in to Steam. For the text shown by the pages, run `node --test tests/views.test.js`. For the AI search, install its packages (see below) and run `python -m unittest test_search` in `GameStuff/python`.

## AI search

For AI search, install `fastapi uvicorn mysql-connector-python thefuzz requests`, then in `GameStuff/python` run `uvicorn api:app --port 8001`. Before starting it, set the `OPENROUTER_API_KEY` environment variable in that terminal, for example in PowerShell: `$env:OPENROUTER_API_KEY = "your-key-here"`.
