# Baby Angelic Pharmacy POS v2

Redevelopment of the POS as a tablet app with a Laravel API.

- `backend/` Laravel 10. The original web system plus the API under `/api/v1` (Sanctum tokens).
- `frontend/` React Native (Expo SDK 58, Expo Router) app for Android tablets and iPads. Also runs in a browser.

## Run it

```bash
docker compose up -d                       # app on http://localhost:8807, backend on :8806, MySQL on :3308
docker compose exec backend php artisan test

cd frontend
cp .env.example .env                       # set EXPO_PUBLIC_API_URL to the server address
npm install
npx expo start                             # press w for the browser, or open on a tablet
npm test && npm run typecheck && npx expo lint
```

On a tablet, `EXPO_PUBLIC_API_URL` must be the shop PC's address on the Wi-Fi
(for example `http://192.168.1.10:8806/api/v1`), not `localhost`.

Test logins come from `backend/database/seeders/UserSeeder.php`.

## Status

| Phase | State |
|---|---|
| 1. API (login, products, scan, sales, admin modules, exports) | done, tested |
| 2. Till in the app: login, POS, Transaction, receipt printing | done, tested in the browser |
| 4. Admin modules in the app: Dashboard, Inventory, Users, Category | done, tested in the browser |
| 3. Offline selling, sync, PIN login, per-tablet receipt numbers | done, tested in the browser with the server stopped |
| 5. Build for tablets (Android cleartext setting, EAS build), shop trial | not started |

## Offline mode

1. An admin logs in once on each tablet with email and password. That registers the tablet (receipt prefix `T1`, `T2`, ...) and downloads the products and cashiers.
2. Give each cashier a till PIN in Manage Users. The login screen then offers the cashier list and a PIN, and works with no connection.
3. With no connection, sales are saved on the tablet and numbered `T1-000123`. The top bar shows how many are waiting.
4. The tablet tries to sync every 30 seconds, after each sale, and when the status in the top bar is tapped.
5. An offline sale is never refused. Anything odd (oversold, price changed) is written on the sale as a review note, shown in Transaction.

To test: `docker compose stop backend`, sell, then `docker compose start backend`.

## Decisions

- Server is one PC in the shop; tablets reach it over Wi-Fi.
- All six modules are in the app. Same process and look as the web system.
- Expired products: warn only, the cashier confirms.
- Barcodes: slashes are ignored when scanning and searching.
- Printing goes through the tablet's system print dialog (Android). iPad printing is deferred.
- The web pages in `backend/` still work and stay until the app replaces them.
