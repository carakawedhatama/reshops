# ReShop

A Laravel-based JSON API for a device trade-in / buyback service. Customers submit devices, receive a quote, ship the device, and get paid out — all driven by a state machine, with async processing for notifications and payouts.

Modeled loosely after [Reusely](https://reusely.com), [Gazelle](https://www.gazelle.com), and Apple Trade In.

---

## What it does

1. A customer registers and gets an API token (Sanctum).
2. They browse the device catalog and request a price quote for a specific device + condition.
3. They submit a trade-in. The server calculates the offered price from the device's `base_price` and the condition multiplier — clients can't set the price themselves.
4. The trade-in walks through a state machine: `quote_pending → quoted → accepted → shipped → received → inspecting → graded → payout_pending → paid → completed`. Side branches: `expired`, `rejected`, `disputed → graded` (re-grade loop).
5. Each transition fires an event. Listeners send the customer an email and, on `payout_pending`, queue a payout job that simulates a payment-provider call.
6. Stale `quoted` offers older than 48 hours are expired automatically by an hourly scheduled command.

---

## Stack

- **Laravel 12** on **PHP 8.2+**
- **SQLite** (local), trivially swappable for MySQL/Postgres
- **Laravel Sanctum** for bearer-token API auth
- **Laravel Pennant** for feature flags (`instant-payout`)
- **Database queue driver** for jobs (swap to Redis + Horizon for production)
- **PHPUnit 11** for tests

---

## Quick start

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
```

Run the app — three terminals, or use `composer dev`:

```bash
# terminal 1: HTTP server
php artisan serve

# terminal 2: queue worker (for emails + payouts)
php artisan queue:work

# terminal 3 (optional): scheduler tick
php artisan schedule:work
```

The API is at `http://127.0.0.1:8000/api`.

A seeded test account exists:

```
email:    test@example.com
password: password
```

---

## API reference

All endpoints under `/api`. All except `/register` and `/login` require `Authorization: Bearer <token>`.

| Method | Path | Description |
|---|---|---|
| `POST` | `/register` | Create a customer, receive a token |
| `POST` | `/login` | Exchange credentials for a token |
| `POST` | `/logout` | Revoke the current token |
| `GET` | `/devices` | List devices (filter: `?category=phone&brand=Apple`) |
| `GET` | `/devices/{id}` | Show a device |
| `GET` | `/devices/{id}/quote?condition=good` | Preview the price for a device + condition |
| `POST` | `/trade-ins` | Submit a trade-in (idempotency-aware) |
| `GET` | `/trade-ins` | List the caller's trade-ins |
| `GET` | `/trade-ins/{id}` | Show one (own only — 403 otherwise) |
| `PATCH` | `/trade-ins/{id}/status` | Transition the trade-in's status |
| `GET` | `/trade-ins/{id}/payout` | Show the payout once the trade-in reaches `payout_pending` |

### Authentication

```bash
# register
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"name":"Alice","email":"alice@example.com","password":"password123","payout_method":"paypal"}'

# response → { "customer": { ... }, "token": "1|abc..." }
```

Send the token on every subsequent request:

```bash
-H "Authorization: Bearer 1|abc..."
```

### Submitting a trade-in

```bash
curl -X POST http://127.0.0.1:8000/api/trade-ins \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -H "X-Idempotency-Key: $(uuidgen)" \
  -d '{"device_catalog_id": 1, "condition_self_reported": "good"}'
```

`offered_price` is calculated server-side. Any `offered_price` sent in the body is ignored.

### Idempotency

Pass `X-Idempotency-Key` on `POST /trade-ins` to make retries safe. Repeating the same request within 30 seconds returns the cached response with header `X-Idempotent-Replay: true` — no duplicate row is created.

### Pricing formula

```
offered_price = base_price × condition_multiplier
```

| Condition | Multiplier |
|---|---|
| `excellent` | 0.85 |
| `good` | 0.70 |
| `fair` | 0.50 |
| `poor` | 0.30 |

Preview with `GET /api/devices/{id}/quote?condition=good` before submitting.

### State machine

```
quote_pending → quoted ─┬─→ accepted → shipped → received → inspecting ─┬─→ graded ─┬─→ payout_pending → paid → completed
                        └─→ expired                                      └─→ rejected └─→ disputed ─┬─→ graded (re-grade)
                                                                                                    └─→ rejected
```

Invalid transitions return HTTP 422 with the exact error:

```json
{
  "message": "Invalid trade-in transition: accepted → paid",
  "from": "accepted",
  "to": "paid"
}
```

---

## Architecture

```
HTTP request
    ↓
[ auth:sanctum ] → [ idempotency ] → Controller → FormRequest validation
                                          ↓
                                     PricingService / TradeIn::transitionTo()
                                          ↓
                                  TradeInStatusChanged event
                                  ┌───────┴───────┐
                                  ↓               ↓
                       SendStatusNotification   DispatchPayoutIfReady
                              (queued)                (sync)
                                  ↓                   ↓
                          Mailable → log         Payout row created
                                                      ↓
                                              ProcessPayout job (queued)
                                                      ↓
                                              status: completed
```

Key directories:

```
app/
├── Http/
│   ├── Controllers/      AuthController, DeviceCatalogController, TradeInController, PayoutController
│   ├── Requests/         CreateTradeInRequest, UpdateTradeInStatusRequest
│   ├── Resources/        DeviceCatalogResource, TradeInResource, PayoutResource
│   └── Middleware/       IdempotencyMiddleware
├── Models/               Customer, DeviceCatalog, TradeIn, Payout, Shipment
├── Services/             PricingService
├── Events/               TradeInStatusChanged
├── Listeners/            SendStatusNotification, DispatchPayoutIfReady
├── Jobs/                 ProcessPayout
├── Mail/                 TradeInStatusUpdate
├── Console/Commands/     ExpireStaleOffers
└── Exceptions/           InvalidTradeInTransitionException
```

### Feature flags

Pennant defines `instant-payout` in `AppServiceProvider::boot()`. When active, `ProcessPayout` skips the simulated 3-second processing wait and completes immediately. Toggle via tinker:

```bash
php artisan tinker --execute="Laravel\Pennant\Feature::activate('instant-payout');"
php artisan tinker --execute="Laravel\Pennant\Feature::deactivate('instant-payout');"
```

### Scheduled jobs

`ExpireStaleOffers` runs hourly, transitions `quoted` trade-ins older than 48 hours to `expired`. List the schedule with:

```bash
php artisan schedule:list
```

---

## Testing

```bash
php artisan test
```

The suite is fast (sub-5s) and uses an in-memory SQLite database. Coverage spans:

- `PricingService` — all four multipliers + unknown-condition rejection
- State machine — valid/invalid transitions, terminal-state invariants, event dispatch
- Idempotency middleware — replay returns cached response + no duplicate row; absent key creates distinct rows
- `ProcessPayout` job — happy path, instant-payout flag, `failed()` handler, dispatch deduplication

---

## Production notes

This repo is a learning project; some things you'd want before running it for real:

- **Switch the queue to Redis + Horizon.** Install with `composer require laravel/horizon && php artisan horizon:install`, set `QUEUE_CONNECTION=redis`, run `php artisan horizon` instead of `queue:work`.
- **Rate-limit `/register` and `/login`** — Laravel's `throttle:5,1` middleware is enough.
- **Replace `ProcessPayout::sleep(3)` with a real payment-provider integration.** Pass an idempotency key to the provider, handle timeouts, store the provider's transaction ID.
- **Add email verification and password reset** — Sanctum gives you tokens but not the surrounding identity lifecycle.
- **Add API versioning** (`/api/v1/...`) so you can evolve the contract without breaking clients.
- **Generate OpenAPI docs** (e.g. via Scribe) for the public surface.
- **Wire CI** to run `php artisan test` on every push.

---

## License

MIT.
