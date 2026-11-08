---
name: clean-php-standards
description: Coding standards for all PHP/Laravel code written or changed in this project. Use whenever writing, refactoring, or reviewing PHP code (models, enums, actions, services, controllers, Filament resources, Livewire components, tests). Enforces SOLID, DRY, KISS, YAGNI, modern PHP syntax, clean maintainable code, no deprecated APIs, security first, and a uniform UI/UX.
---

# Clean PHP Standards

Apply every rule below to any PHP you write or change. When rules pull against each other, prefer the simplest code that is secure and correct.

## 1. SOLID

- **S - Single responsibility:** one reason to change per class. Models hold data, relationships, casts and domain rules about themselves; orchestration goes in Actions/Services; HTTP concerns stay in controllers; UI wiring stays in Filament/Livewire classes.
- **O - Open/closed:** extend through new classes, enums, or strategies instead of editing growing `if/elseif` or `switch` chains. Prefer `match` on enums so adding a case forces the compiler/static analysis to flag every place that needs handling.
- **L - Liskov:** subclasses and interface implementations must honor the parent's contract (same types, no stricter preconditions, no surprise exceptions).
- **I - Interface segregation:** small, focused interfaces. Do not make a class implement methods it does not need.
- **D - Dependency inversion:** type-hint interfaces/contracts and inject via the constructor (Laravel's container). No `new` on collaborators inside business logic, no service-locator calls (`app()`, facades) deep in domain code when injection is possible.

## 2. DRY, KISS, YAGNI

- **DRY:** extract duplicated *knowledge*, not merely similar-looking lines. Third occurrence is the signal to extract; two similar snippets that may diverge can stay separate.
- **KISS:** pick the simplest construct that works: early returns over nesting, built-in functions and Eloquent/Collection methods over hand-rolled loops, a plain method over a pattern.
- **YAGNI:** build only what the current task needs. No speculative parameters, config options, interfaces with a single implementation "for later", or unused abstractions. Do not add packages without asking (project rule).

## 3. Modern PHP syntax

- Start every file with `declare(strict_types=1);` unless the surrounding project files consistently omit it.
- Use: typed properties, parameter/return types and union types everywhere, constructor property promotion, `readonly` properties/classes for value objects, native `enum`s (backed, with methods), `match`, named arguments where they clarify, first-class callable syntax (`$this->foo(...)`), `never`, `new` in initializers, nullsafe `?->`, `str_contains`/`str_starts_with`/`str_ends_with`.
- **Target the project's PHP version.** Check `composer.json` (`require.php`) and `php -v` first. Use PHP 8.5 features only when the project's minimum and runtime support them:
  - the pipe operator `|>` for left-to-right function chains,
  - `clone($object, [...])` ("clone with") for immutable withers,
  - `#[\NoDiscard]` on functions whose result must be used,
  - `array_first()` / `array_last()`,
  - closures and first-class callables in constant expressions,
  - `final` on promoted properties.
  If the project is still on an older version (this repo's `composer.json` says PHP 8.3+), write the equivalent for that version and say so in your summary; never emit syntax the runtime cannot parse.

## 4. Clean, maintainable code

- Intention-revealing names; methods do one thing and stay short; no magic numbers or strings (use enums, class constants, or config).
- Comments explain *why*, never *what*. Keep PHPDoc for generics and shapes native types cannot express (`list<Foo>`, `array<string, mixed>`, `@return BelongsTo<User, $this>`).
- No dead code, commented-out code, or unused imports. No `dd()`, `dump()` or debug leftovers.
- Prefer exceptions with clear messages over returning `false`/`null` for failures; catch only where you can handle the error.
- Follow existing project conventions (see CLAUDE.md): money as `decimal(10,2)` never float, order status as the `OrderStatus` enum, every model has a factory, Filament 5 APIs only, factories/tests over ad-hoc scripts.
- Every behavior change comes with a test. Run `vendor/bin/pint --dirty --format agent` and the relevant tests before finishing.

## 5. No deprecated APIs

- Do not use anything deprecated in the PHP version in use, Laravel 13, Livewire 4, Filament 5 or Flux. When unsure, check the framework docs (Laravel Boost `search-docs`) or run the code with deprecation warnings visible; do not rely on memory of older versions.
- Known PHP traps to avoid: dynamic properties on classes, implicit nullable parameter types (`Foo $x = null`), `${var}` string interpolation, `utf8_encode`/`utf8_decode`, non-canonical casts like `(boolean)`/`(integer)`/`(double)`, the backtick shell operator, `__sleep`/`__wakeup` (use `__serialize`/`__unserialize`), `null` as an array key, `strftime`/`date_sunrise`.
- Filament: Filament 5 APIs only (`Filament\Schemas`, `Filament\Actions`). Do not use v3/v4-era namespaces that moved or were removed.

## 6. Security first

- **Validate and authorize everything at the boundary.** Use Form Requests or `Validator`, and policies/gates for every action on a record. Never trust request, session, cookie, header, or webhook payload data.
- **Mass assignment:** explicit `$fillable`; never `$guarded = []`, never `Model::create($request->all())`; use `$request->validated()`.
- **SQL:** Eloquent or the query builder with bindings. Never concatenate or interpolate user input into SQL; no `DB::raw`/`whereRaw` with unbound input.
- **Output:** Blade `{{ }}` escaping by default; `{!! !!}` only for content you have sanitized and can justify.
- **Secrets and config:** read via `config()`, never `env()` outside config files; never hard-code or log secrets, tokens, or card/payment data. Do not leak internals in error messages shown to users.
- **Passwords and tokens:** `Hash::make`, `Hash::check`, `random_bytes`/`Str::random`/`Str::uuid`; never `md5`/`sha1`/`rand`/`mt_rand` for security purposes. Compare secrets with `hash_equals`.
- **Webhooks and external calls:** verify signatures before acting, keep handlers idempotent, set HTTP timeouts, and handle failures explicitly.
- **State changes:** CSRF on web forms (Laravel default), `POST/PUT/PATCH/DELETE` for mutations, rate-limit auth and public endpoints, wrap multi-step writes in `DB::transaction()`.
- **Files and uploads:** validate type and size, store outside the public path unless intended, never trust client filenames.
- **Least privilege:** scope queries to the authenticated user/team; avoid exposing IDs or fields the caller should not see (use API Resources / explicit selects).

## 7. Uniform UI/UX

Any screen, form, table, action, or message you add must look and behave like the rest of the app. Before building UI, open one or two existing screens of the same kind and copy their patterns.

- **Reuse, don't reinvent:** storefront and Livewire pages use Flux UI components (`<flux:*>`) and the existing Blade components (e.g. `components/product-card`) with Tailwind 4 utilities. Admin uses Filament 5 resources split into `Pages/`, `Schemas/`, `Tables/`. Never mix in a second component library or hand-rolled widgets that duplicate an existing component. Extract a shared component or class (such as `OrderStatusActions`, `DateRangeFilter`) when a pattern appears a second time.
- **One visual language:** use Tailwind theme tokens and the existing spacing, typography, radius, and color scale; no ad-hoc hex colors, inline styles, or one-off pixel values. Support dark mode wherever the surrounding screens do.
- **Consistent formatting:** money is shown in pesos (`₱`, admin `->money('PHP')`), dates with the same format as neighboring screens, statuses as colored badges driven by the enum's `HasColor`/`HasLabel`, never hard-coded per view.
- **Consistent wording:** sentence case labels, the same verb for the same action everywhere (Mark as paid, Ship, Cancel), and one tone for notifications, empty states, and validation messages. Reuse existing translation keys or phrases before inventing new ones.
- **Consistent interaction:** destructive or irreversible actions always require confirmation; primary action in the same position and style; success/failure feedback through the same mechanism (Filament `Notification` in admin, session flash/Flux toast on the storefront); show loading, empty, and error states the way existing screens do.
- **Accessibility and responsiveness:** semantic HTML, labels tied to inputs, visible focus states, sufficient contrast, keyboard-operable controls, and layouts that work from phone width up. Do not rely on color alone to convey status (keep the text label).
- **Verify visually:** for non-trivial UI changes run the app (`composer dev`) and look at the result in light and dark mode and at a narrow width, or say that you could not.

## Before you finish

1. Re-read the diff against sections 1-7; remove anything not required by the task (YAGNI).
2. Run `vendor/bin/pint --dirty --format agent` and the affected tests; report any failure by name.
3. In your summary, call out any rule you could not satisfy and why (for example, a PHP 8.5 feature skipped because of the project's PHP version).
