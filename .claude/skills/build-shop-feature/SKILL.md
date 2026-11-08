---
name: build-shop-feature
description: Build the business rules and logic of a shop feature (migration, model, factory, enum, controller) following this project's conventions. Use when adding or changing orders, products, payments, stock, coupons, shipments, or any domain rule in the shop's backend.
---

# Build a shop feature (backend)

Business rules live in the model layer and the database. Controllers stay thin. Read `CLAUDE.md` and `AGENTS.md` first; this skill adds the order of work.

## Process

1. **Read the contract.** If `docs/plan.md` (or the task) names tables, columns and method names, use them exactly. Do not rename.
2. **Read before writing.** Open the sibling model, its factory, and the controller that uses it. Match their style and reuse existing methods (for example `Order::moveTo`, `OrderStatus::canMoveTo`, `Order::recalculateTotals`) instead of duplicating logic.
3. **Schema.** Add a **new** migration. Never edit a migration that already ran.
   - Money is `decimal(10,2)`, never float.
   - Foreign keys: choose `cascadeOnDelete` or `nullOnDelete` deliberately.
   - No `customers` table: customers are `User` records.
4. **Model.** Fillable, `casts()`, typed relations with generics docblocks, and the rule itself as a named method on the model (for example an order's total is calculated from its items in the `Order` model). Statuses are PHP enums with their transition rules on the enum.
5. **Factory.** Every model gets a factory, with states for the interesting cases.
6. **Controller.** Validate, authorize, call the model method, return. No business rules in controllers.
7. **Concurrency and atomicity.** A rule that reads state and then writes must not trust a stale in-memory model: use a conditional update (`where status = $from`) or a transaction with a lock, and keep related writes in one `DB::transaction`. Side effects (events, notifications) happen after the commit.
8. **Every path.** Search `app/` for other code that writes the same column or table directly (`grep` for the column name) and route it through the new rule.
9. **Verify.** Run from PowerShell (Bash `php` is 8.3 and fails the platform check): `php artisan test --compact`, then `vendor/bin/pint --dirty --format agent`. Tests use in-memory SQLite, never the real database.
10. **Report** files changed, test results honestly (including failures), and anything another agent (admin UI, tests) needs to know. Do not commit.

## Don't

- Edit migrations that already ran.
- Touch Fortify/auth files unless asked.
- Add packages without asking.
- Use floats for money.
- Put business rules in controllers or Filament classes.
