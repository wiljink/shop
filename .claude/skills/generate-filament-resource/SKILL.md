---
name: generate-filament-resource
description: Generate a Filament resource for an Eloquent model in this project, with form, infolist, table, filters, actions and tests. Use when asked to create, scaffold or add an admin resource, list page or CRUD in Filament.
---

# Generate a Filament Resource

## Before you start

- Confirm the Filament version with `composer show filament/filament` and use that version's APIs.
- Check the model exists and its class name is singular (`Product`, not `Products`). The generator guesses the model from the resource name, so pass `--model-namespace` or fix `$model` afterwards.
- Read the table's migration so the form fields and columns match the real columns.

## Steps

1. Generate the resource with view page and separate schema classes:

   ```bash
   php artisan make:filament-resource Product --view --generate --no-interaction
   ```

2. Fix the generated resource:
   - `$model` points at the real model class.
   - `$recordTitleAttribute` is a real column (usually `name`).
3. Fill in `Schemas/<Name>Form.php`: required fields, `numeric()`/`integer()` and `minValue()` on numbers, `relationship()` selects with `searchable()->preload()`.
4. Fill in `Schemas/<Name>Infolist.php` with the same fields as `TextEntry`/`ImageEntry`.
5. Fill in `Tables/<Name>Table.php`:
   - Columns: `searchable()` and `sortable()` where useful, dates `toggleable(isToggledHiddenByDefault: true)`.
   - Filters: `SelectFilter` for relations and enums, a date-range filter for timestamps (reuse `App\Filament\Filters\DateRangeFilter`).
   - Actions: `ViewAction`, `EditAction`, `DeleteAction`.
6. Protect deletes: if other rows reference the record through a restricting foreign key, add a `->before()` hook that sends a notification and calls `$action->halt()`. Do this for both the row and bulk delete actions.
7. Add relation managers for `hasMany` relations (`make:filament-relation-manager`), and register them in `getRelations()`.

## Verify

- Write feature tests with `Livewire::test()` for: the list page rendering records, each filter, the view page, saving the edit form, validation errors, and delete (including the blocked case).
- Call `Filament::setCurrentPanel('admin')` and `actingAs()` a user in `setUp()`.
- Run `vendor/bin/pint --dirty --format agent`, then `php artisan test --compact tests/Feature/Filament`.

## Gotchas

- Run `php artisan view:clear` if compiled views throw "Access is denied" on Windows. Antivirus or the Search Indexer locks the files.
- `php artisan tinker` with a file argument opens an interactive session and hangs. Use `--execute` with `< /dev/null` instead.
- Uploaded images live on the `public` disk. Run `php artisan storage:link` once, and keep `APP_URL` matching the URL you browse.
