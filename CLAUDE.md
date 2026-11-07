# Shop: Order Management System

## Stack
- Laravel 13, PHP 8.3+, Filament 5
- Livewire starter kit, Pest
- SQLite (MySQL optional)

## Commands
- Dev: composer run dev
- Tests: php artisan test
- Reset: php artisan migrate:fresh --seed
- Format: vendor/bin/pint

## Conventions
- Money: decimal(10,2), never float
- Order status is a PHP enum
- Every model gets a factory
- Filament 5 APIs only (Schemas, Filament\Actions)
- Admin prices use money('PHP')
- Customers are User records. Never add a customers table.
- An order’s total is calculated from its items in the Order model.


## Don’t
- Edit migrations that already ran
- Touch Fortify/auth files unless asked
- Add packages without asking
- refresh database in test; use in-memory SQLite instead



# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

`AGENTS.md` holds the Laravel Boost guidelines (Boost MCP tools, `.ai/rules` lookup, Pint, PHPUnit, skills). Follow it in addition to this file.

## Stack

Laravel 13 / PHP 8.3, Livewire 4 + Flux UI (Livewire starter kit), Fortify auth (with passkeys), Filament 5 admin panel, Blaze, Tailwind 4, Vite via `vite-plus` (`vp`). PHPUnit 12 (not Pest). SQLite, with an in-memory DB for tests.

## Commands

- `composer setup` — install, create `.env`, generate key, migrate, build assets
- `composer dev` — runs `php artisan dev` (app + Vite + supporting processes)
- `npm run build` / `npm run dev` — frontend (`vp build` / `vp dev`)
- `composer test` — clears config, runs Pint check, PHPStan (level 7, Larastan), then `php artisan test`
- `php artisan test --compact tests/Feature/SomeTest.php` or `--filter=testName` — single test
- `composer lint` (`pint --parallel`) fixes style; `composer lint:check` only checks. Before finishing, run `vendor/bin/pint --dirty --format agent`
- `composer types:check` — PHPStan only

## Architecture

Two surfaces share one `User` model and database:

- **Storefront** (`routes/web.php`): `ProductController` (browse/detail) and `CartController`. The cart lives in the **session** (`cart` key: `product_id => quantity`), not the DB, and stock is checked against `Product::stock` when adding. Views are in `resources/views/products`, `cart`, and `components/product-card`. Prices display in pesos.
- **Admin** (`/admin`, Filament panel in `app/Providers/Filament/AdminPanelProvider.php`): resources for Categories, Orders, Products are auto-discovered from `app/Filament/Resources`, each split into `Pages/`, `Schemas/`, `Tables/` subfolders. `app/Filament/Filters/DateRangeFilter.php` is a shared filter. `App\Enums\OrderStatus` implements Filament's `HasLabel`/`HasColor`.

Domain models: `Category`, `Product`, `Order`, `OrderItem` (plus `User`, `Team`, `Membership`, `TeamInvitation`).

### Teams

Starter-kit multi-tenancy: every user has a personal team; team-scoped routes use a `{current_team}` slug prefix guarded by `EnsureTeamMembership` (e.g. `{current_team}/dashboard`). `/dashboard` redirects to the user's current team's dashboard. Team logic lives in `app/Actions/Teams`, `app/Concerns/HasTeams.php`, `app/Enums/TeamRole|TeamPermission`, and `TeamPolicy`. Storefront routes (`/products`, `/cart`) are **not** team-scoped.

### Frontend

Livewire pages/components are Blade views under `resources/views/pages` (auth, settings, teams) and `components/⚡*.blade.php` (single-file Livewire components); layouts in `resources/views/layouts`. `settings.php` routes are required at the bottom of `web.php`. Use `route()` named routes for links.
