# ReShop — Laravel Trade-In/Buyback API

## Project Context

This is a learning project to get hands-on with Laravel by building a simplified trade-in/buyback platform modeled after Reusely.com's domain (device trade-ins, pricing, inspections, payouts).

## Tech Stack

- Laravel (latest)
- SQLite for local dev
- Redis + Laravel Horizon for queues
- Laravel Sanctum for API auth
- Laravel Pennant for feature flags
- PHPUnit for testing

## Domain Model

```
Customer → submits → TradeIn → receives → Offer → ships device → Inspection → Payout
```

### Entities & Relationships

**DeviceCatalog** (reference table)
- id, brand, model, category (enum: phone/laptop/tablet), base_price
- hasMany TradeIn

**Customer**
- id, name, email, password, payout_method (enum: bank_transfer/store_credit/paypal)
- hasMany TradeIn
- Auth via Sanctum

**TradeIn** (core transaction)
- id, customer_id (FK), device_catalog_id (FK)
- condition_self_reported (enum: excellent/good/fair/poor)
- status (enum with state machine — see below)
- offered_price (decimal, calculated at creation)
- final_price (decimal, may differ after inspection)
- idempotency_key (string, unique)
- timestamps

**Payout**
- id, trade_in_id (FK), amount (decimal), method (enum), status (enum: pending/processing/completed/failed)
- processed_at (nullable timestamp)

**Shipment**
- id, trade_in_id (FK), tracking_number, carrier, status (enum: label_created/in_transit/delivered)
- timestamps

### Trade-In State Machine

Valid statuses: quote_pending, quoted, accepted, shipped, received, inspecting, graded, payout_pending, paid, completed, rejected, expired, disputed

Valid transitions:
- quote_pending → quoted
- quoted → accepted, expired
- accepted → shipped
- shipped → received
- received → inspecting
- inspecting → graded, rejected
- graded → payout_pending, disputed
- payout_pending → paid
- paid → completed
- disputed → graded (re-grade), rejected

Invalid transitions should throw `App\Exceptions\InvalidTradeInTransitionException`.

## Project Structure

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DeviceCatalogController.php
│   │   ├── TradeInController.php
│   │   └── PayoutController.php
│   ├── Middleware/
│   │   └── IdempotencyMiddleware.php
│   ├── Requests/
│   │   ├── CreateTradeInRequest.php
│   │   └── UpdateTradeInStatusRequest.php
│   └── Resources/
│       ├── DeviceCatalogResource.php
│       ├── TradeInResource.php
│       └── PayoutResource.php
├── Models/
│   ├── DeviceCatalog.php
│   ├── TradeIn.php
│   ├── Customer.php
│   ├── Payout.php
│   └── Shipment.php
├── Services/
│   └── PricingService.php
├── Events/
│   └── TradeInStatusChanged.php
├── Listeners/
│   ├── SendStatusNotification.php
│   └── DispatchPayoutIfReady.php
├── Jobs/
│   └── ProcessPayout.php
├── Mail/
│   └── TradeInStatusUpdate.php
├── Exceptions/
│   └── InvalidTradeInTransitionException.php
└── Console/
    └── Commands/
        └── ExpireStaleOffers.php
```

## Key Implementation Details

### Pricing Service
`App\Services\PricingService::calculate(DeviceCatalog $device, string $condition): float`
- Formula: `base_price * condition_multiplier`
- Multipliers: excellent=0.85, good=0.70, fair=0.50, poor=0.30
- Register as a singleton in AppServiceProvider

### Idempotency Middleware
- Reads `X-Idempotency-Key` header on POST/PATCH requests
- Check cache (Redis preferred, database fallback) for existing key
- If found: return cached response without executing the request
- If not found: execute request, cache response with 30-second TTL
- Apply to trade-in creation and payout endpoints

### Queue Jobs
- `ProcessPayout`: dispatched when trade-in status becomes `payout_pending`. Simulates processing (sleep 3s), then marks payout as completed. Implements `failed()` method for error handling. Max 3 retries.

### Events & Listeners
- `TradeInStatusChanged` event: fired inside `TradeIn::transitionTo()` method
- `SendStatusNotification` listener: queued, sends Mailable to customer
- `DispatchPayoutIfReady` listener: checks if new status is `payout_pending`, dispatches ProcessPayout job

### Scheduled Command
- `ExpireStaleOffers`: runs hourly via scheduler, finds trade-ins in `quoted` status older than 48 hours, transitions to `expired`

### Feature Flag (Laravel Pennant)
- `instant-payout`: when enabled, payouts skip `processing` status and complete immediately
- Use in ProcessPayout job to branch logic

### API Routes

```
POST   /api/register              → AuthController@register
POST   /api/login                 → AuthController@login

GET    /api/devices               → DeviceCatalogController@index
GET    /api/devices/{id}          → DeviceCatalogController@show

POST   /api/trade-ins             → TradeInController@store        (idempotency middleware)
GET    /api/trade-ins             → TradeInController@index        (customer's trade-ins)
GET    /api/trade-ins/{id}        → TradeInController@show
PATCH  /api/trade-ins/{id}/status → TradeInController@updateStatus

GET    /api/trade-ins/{id}/payout → PayoutController@show
```

All routes except register/login require Sanctum auth.

## Build Phases

### Phase 1 — Foundation
Migrations, models with relationships, seeders (20-30 devices), DeviceCatalog resource controller, basic TradeIn CRUD, API Resources for JSON responses.

### Phase 2 — Business Logic
PricingService, TradeIn state machine with transitionTo(), IdempotencyMiddleware, CreateTradeInRequest form request validation.

### Phase 3 — Async & Queues
Redis + Horizon setup, ProcessPayout job, TradeInStatusChanged event + listeners, ExpireStaleOffers scheduled command.

### Phase 4 — Polish
Sanctum auth, Laravel Pennant feature flag for instant-payout, PHPUnit tests for state machine, idempotency, pricing, and payout job.

## Database Seeder Data

Seed with realistic device data, for example:
- iPhone 15 Pro Max, phone, base_price: 800
- iPhone 14, phone, base_price: 500
- Samsung Galaxy S24 Ultra, phone, base_price: 750
- MacBook Pro 14" M3, laptop, base_price: 1200
- iPad Air M2, tablet, base_price: 400
- Google Pixel 8 Pro, phone, base_price: 450
- Samsung Galaxy Tab S9, tablet, base_price: 350
- ThinkPad X1 Carbon Gen 11, laptop, base_price: 600
(etc, 20-30 entries)
