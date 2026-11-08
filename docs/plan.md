# Order Status History: Contract

Records who changed an order's status, from what, to what, and when. This file is the contract the three agents build against. Nobody starts until it is approved.

## Findings that shape the design

- `Order::moveTo(OrderStatus $status)` is the only place that fires `OrderStatusChanged`. Today it takes no actor, so "who" is not captured.
- Two code paths set status **without** `moveTo`, so they would leave holes in the history:
  - `CheckoutController` creates orders with `'status' => OrderStatus::Pending`.
  - `PayMongoWebhookController` sets `'status' => OrderStatus::Paid` directly (line 29).
- Admin status buttons all go through `OrderStatusActions` -> `moveTo()`, so one change in `moveTo` covers them.
- `OrderStatus` is a PHP enum. Customers are `User` records (no customers table).

## Table: `order_status_histories`

New migration (never edit existing ones): `database/migrations/2026_11_08_110000_create_order_status_histories_table.php`

| Column | Type | Notes |
|---|---|---|
| `id` | bigIncrements | |
| `order_id` | foreignId | `constrained()->cascadeOnDelete()` |
| `from_status` | string, **nullable** | `OrderStatus` value. `null` = order creation |
| `to_status` | string | `OrderStatus` value |
| `changed_by` | foreignId, **nullable** | `constrained('users')->nullOnDelete()`. `null` = system (webhook, console, seeder) or deleted user |
| `created_at` | timestamp | the "when". **No `updated_at`**: rows are append-only |

Index: `(order_id, created_at)`.

No `note` column. YAGNI until asked for.

## Model: `App\Models\OrderStatusHistory`

- `const UPDATED_AT = null;`
- `$fillable`: `order_id`, `from_status`, `to_status`, `changed_by`
- casts: `from_status` and `to_status` => `OrderStatus::class`, `created_at` => `datetime`
- `order(): BelongsTo<Order>`
- `changedBy(): BelongsTo<User>` (foreign key `changed_by`)
- Factory: `Database\Factories\OrderStatusHistoryFactory` (default `Pending -> Paid`, random user). States: `initial()` (from null, to Pending), `bySystem()` (changed_by null).

## Method names on existing classes

**`App\Models\Order`**
- `statusHistories(): HasMany<OrderStatusHistory>` ordered `latest('created_at')->latest('id')`
- `moveTo(OrderStatus $status, ?User $by = null): void`
  - Same transition rules and exception as now.
  - `$by` defaults to `Auth::user()`, so the admin buttons need no change and webhook/console calls record `null`.
  - The status update and the history insert run in one `DB::transaction`.
  - `OrderStatusChanged` still dispatches after the transaction, with the same constructor.
- `booted()`: a `created` hook inserts the initial row (`from_status` null, `to_status` = the order's status, `changed_by` = `Auth::user()?->id`).

**`App\Models\User`**
- `statusChanges(): HasMany<OrderStatusHistory>` (foreign key `changed_by`). Optional, one line.

**`PayMongoWebhookController`**
- Replace the direct `'status' => Paid` write with `$order->moveTo(OrderStatus::Paid)`, keeping `paid_at`. If the order is not `Pending` (e.g. a duplicate webhook), skip quietly instead of throwing. Preserve the current idempotent behaviour.

`OrderStatusChanged`, `SendOrderStatusUpdatedNotification` and `OrderStatusActions` are **unchanged**.

## Admin UI

- `App\Filament\Resources\Orders\RelationManagers\StatusHistoriesRelationManager` on relationship `statusHistories`, registered in `OrderResource::getRelations()`.
- Read-only table, newest first, columns:
  - **When**: `created_at`, `dateTime()`
  - **From**: `from_status`, badge, placeholder "Created"
  - **To**: `to_status`, badge
  - **Changed by**: `changedBy.name`, placeholder "System"
- No create, edit or delete actions.
- Filament 5 APIs only (`Filament\Actions`, Schemas).
- Money is not involved in this feature.

## Ownership (each agent edits only its own paths)

| Agent | Owns | Must not touch |
|---|---|---|
| **Backend** | `database/migrations/` (the one new file), `database/factories/OrderStatusHistoryFactory.php`, `app/Models/` (`OrderStatusHistory`, `Order`, `User`), `app/Http/Controllers/PayMongoWebhookController.php` | `app/Filament/`, `tests/`, existing migrations, Fortify/auth files |
| **Admin** | `app/Filament/Resources/Orders/RelationManagers/` (new), `app/Filament/Resources/Orders/OrderResource.php` (`getRelations` only) | `app/Models/`, `database/`, `tests/` |
| **Test** | `tests/Feature/OrderStatusHistoryTest.php`, `tests/Feature/Filament/OrderStatusHistoriesRelationManagerTest.php`, and the webhook assertions in `tests/Feature/PayMongoPaymentTest.php` | `app/`, `database/` |

Order of work: Backend first (models and migration). Admin and Test can then run in parallel against the names above.

## Tests to write (Test agent)

1. `moveTo` writes one row with the correct `from_status`, `to_status` and `changed_by` (acting user).
2. An invalid transition throws and writes **no** row and leaves the status unchanged.
3. Creating an order writes an initial row (`null -> pending`).
4. The PayMongo webhook writes a `Pending -> Paid` row with `changed_by` null. A duplicate webhook writes no second row.
5. Deleting the acting user keeps the row with `changed_by` null. Deleting the order cascades the rows.
6. The relation manager lists rows newest first, shows "System" and "Created" placeholders, and exposes no create, edit or delete actions.

## Decisions I need from you

1. **Test conventions conflict.** `CLAUDE.md` says "refresh database in test; use in-memory SQLite instead", but the existing `OrderStatusTransitionTest` uses `RefreshDatabase`. My default is to follow the rule: in-memory SQLite (`phpunit.xml` is already set up for it) and no `RefreshDatabase` in new tests. Say so if you'd rather copy the existing tests.
2. **Backfill.** Existing orders have no history. My default is to leave them empty and not backfill. A backfill would need a data migration with a made-up actor and timestamp.
3. **Permissions.** Filament Shield is installed. My default is that the relation manager is visible to anyone who can view the order. A separate `OrderStatusHistory` policy and permission is the alternative.

## Verification (before done)

`php artisan test --compact`, then `vendor/bin/pint --dirty --format agent`.
