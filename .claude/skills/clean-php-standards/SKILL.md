---
name: clean-php-standards
description: Engineering standards for PHP/Laravel code in this project - SOLID, DRY, KISS, YAGNI, modern PHP syntax, clean maintainable code, no deprecated APIs, security first, error handling, docs-first reuse, and uniform UI/UX (details in references). Use when writing, refactoring, or reviewing any PHP - models, enums, actions, services, controllers, Filament resources, Livewire components, Blade views, tests.
---

# Clean PHP Standards

Read the project's `CLAUDE.md` and `AGENTS.md` first. On any conflict, **project conventions outrank this skill's defaults**. When rules pull against each other, **security and user experience win**, then the simplest code that is correct.

## Engineering standards

- **SOLID:** one reason to change per class (models hold data, relationships, casts, rules about themselves; orchestration lives in Actions/Services; HTTP in controllers; UI wiring in Filament/Livewire classes). Extend with new classes or enum cases, not growing `if/switch` chains - prefer `match` on enums. Honor contracts in subclasses. Keep interfaces small. Depend on contracts and inject through the constructor; no `new` on collaborators or `app()` deep in domain code.
- **DRY:** extract duplicated *knowledge*, not look-alike lines. Third occurrence is the signal; two snippets that may diverge can stay separate.
- **KISS:** early returns over nesting; built-ins and Eloquent/Collection methods over hand-rolled loops; a plain method over a pattern.
- **YAGNI:** build only what the task needs - no speculative parameters, config, or single-implementation interfaces. Never add packages without asking.
- **Clean and maintainable:** intention-revealing names, short single-purpose methods, no magic numbers/strings (enums, constants, config), comments explain *why* only, no dead or commented-out code, no `dd()`/`dump()`. Keep PHPDoc only for what native types cannot express (`list<Foo>`, `@return BelongsTo<User, $this>`). Match surrounding style.
- **Every behavior change gets a test.** Money is `decimal(10,2)`, never float. Order status is the `OrderStatus` enum. Every model has a factory.

## Modern PHP syntax

- `declare(strict_types=1);`, full parameter/return/property types, constructor promotion, `readonly`, backed enums with methods, `match`, named arguments where they clarify, first-class callables (`$this->foo(...)`), `never`, `new` in initializers, nullsafe `?->`, `str_contains`/`str_starts_with`/`str_ends_with`.
- **Target the project's PHP version** (`composer.json` `require.php` and `php -v`). Use PHP 8.5 features only when minimum and runtime support them: pipe operator `|>`, `clone($obj, [...])`, `#[\NoDiscard]`, `array_first()`/`array_last()`, `final` promoted properties. This repo is on PHP 8.3+, so write the 8.3 equivalent and say so; never emit syntax the runtime cannot parse.

## No deprecated APIs

Never use anything deprecated in the PHP version, Laravel 13, Livewire 4, Filament 5, or Flux in use. Verify against current docs (Laravel Boost `search-docs`), not memory. Avoid: dynamic properties, implicit nullable params (`Foo $x = null`), `${var}` interpolation, `utf8_encode/decode`, non-canonical casts (`(boolean)`, `(integer)`, `(double)`), backtick operator, `__sleep/__wakeup`, `null` as array key, `strftime`. Filament 5 APIs only (`Filament\Schemas`, `Filament\Actions`).

## Docs-first, build-last

1. Use the framework's built-in capability and its official docs.
2. Reuse what is already in `vendor/` or the codebase (shared classes such as `DateRangeFilter`, `OrderStatusActions`).
3. Build from scratch only as a last resort, and say why.

## Error handling

- Never swallow exceptions; fail loudly with actionable messages. Catch only where you can handle the error. Prefer exceptions over `false`/`null` for failures.
- Validate at boundaries; separate expected failures (validation, domain rules) from unexpected ones; never show stack traces or internals to users.
- Wrap multi-step writes in `DB::transaction()`. Make retry-prone paths (payments, webhooks, create-if-missing) idempotent via keys or upserts.

## Security first

Validate and authorize every entry point (Form Requests, policies/gates); explicit `$fillable` and `validated()` data; bound queries only; escaped Blade output; secrets via `config()` never `env()` outside config; no secrets or payment data in logs; verify webhook signatures; scope queries to the authenticated user/team. Full checklist: [references/security.md](references/security.md).

## UI/UX

Any screen, form, table, action, or message must look and behave like the rest of the app: reuse Flux UI / Filament 5 patterns, design tokens, peso formatting, enum-driven badges, and consistent wording; handle loading/empty/error states; confirm destructive actions; stay accessible and responsive. Full rules: [references/ui-ux.md](references/ui-ux.md).

## Before you finish

1. Re-read the diff against this skill; remove anything the task did not require.
2. Run `vendor/bin/pint --dirty --format agent` and the affected tests; report failures by name.
3. For UI changes, view the result in light/dark and at narrow width, or say you could not.
4. Call out any rule you could not satisfy and why.
