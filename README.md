# GameStuff

A marketplace for trading, auctioning and collecting CS2 and Dota 2 items.

A school and portfolio project, not a live service. Keep PayMongo on test keys: GSCoins are not real money. Trading real items for money is against Steam's terms, so do not run it for the public.

## Screenshots

Made with demo accounts and sample items.

![Home page](docs/screenshots/market.jpg)
![Market for a signed-in user](docs/screenshots/dashboard.jpg)
![Auction page](docs/screenshots/auction.jpg)
![Watchlist](docs/screenshots/watchlist.jpg)
![Wallet](docs/screenshots/wallet.jpg)

## What it does

- Buy and sell items at a fixed price, or by auction with live bidding
- Steam sign-in, inventory and trade offers through two bots
- GSCoins wallet with PayMongo test top-ups and cash-out requests that an admin reviews
- Watchlist with a notice before a watched auction ends
- Chat, notifications, seller ratings, reports and two-factor sign-in
- Admin pages for accounts, listings, reports, cash-outs and announcements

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

## How it fits together

| Service | Port | Talks to |
|---|---|---|
| `GameStuff` (Laravel) | 8000 | `ChatServer` through `app/Services/ChatServer.php`; the bots through their HTTP ports |
| `ChatServer/chat.js` | 3000 | browsers and bots over Socket.IO |
| `BNSBot/bot1.js` | 3001 | reports to `/api/bot/...` |
| `AUCBot/bot2.js` | 3002 | reports to `/api/auction-bot/...` |

Calls between the services carry the shared `INTERNAL_API_TOKEN` (`shared/internal-token.js`, `RequireInternalToken` middleware).

Where to look in `GameStuff/`: `routes/web.php` and `routes/api.php` for entry points, `app/Http/Controllers` for the logic, `app/Models` for data (`User` is the most connected), `app/Console/Commands` for scheduled jobs, `tests/Feature` for behaviour.

## Code graph

[graphify](https://github.com/safishamsi/graphify) keeps a searchable map of the code in `graphify-out/`. It is not committed, so each copy builds its own. In an AI coding assistant with the graphify skill, run `/graphify .` once. After changing code, refresh it (no model cost):

```
graphify update .
```

Ask it before searching by hand:

```
graphify query "how does a top-up reach the wallet"
graphify def AuctionItem
graphify callers ChatServer.emit
```

`graphify-out/GRAPH_REPORT.md` is the summary and `graphify-out/graph.html` opens in a browser.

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
