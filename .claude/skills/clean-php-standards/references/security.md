# Security checklist (PHP / Laravel)

- **Validate and authorize at the boundary.** Form Requests or `Validator` for input; policies/gates for every action on a record. Never trust request, session, cookie, header, or webhook data.
- **Mass assignment:** explicit `$fillable`; never `$guarded = []`; never `Model::create($request->all())`. Use `$request->validated()`.
- **SQL:** Eloquent or query builder with bindings. No concatenated or interpolated user input; no `DB::raw`/`whereRaw` with unbound input.
- **Output:** Blade `{{ }}` by default; `{!! !!}` only for sanitized content you can justify.
- **Secrets and config:** `config()` not `env()` outside config files; never hard-code or log secrets, tokens, or card/payment data; no internals in user-facing errors.
- **Passwords and tokens:** `Hash::make`/`Hash::check`, `random_bytes`/`Str::random`/`Str::uuid`; never `md5`/`sha1`/`rand`/`mt_rand` for security; compare secrets with `hash_equals`.
- **Webhooks and external calls:** verify signatures before acting, keep handlers idempotent, set HTTP timeouts, handle failures explicitly (PayMongo webhook included).
- **State changes:** CSRF on web forms; POST/PUT/PATCH/DELETE for mutations; rate-limit auth and public endpoints; `DB::transaction()` for multi-step writes.
- **Files and uploads:** validate type and size; store outside the public path unless intended; never trust client filenames.
- **Least privilege:** scope queries to the authenticated user/team; expose only needed fields (API Resources or explicit selects); no IDOR - always check ownership.
- **Dependencies:** no new packages without asking; do not add code from untrusted sources.
