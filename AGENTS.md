# RescueBite Development Rules

## Project Approach

- Build RescueBite as a standard Laravel and MySQL application.
- Keep each change small, focused, and limited to files directly related to the requested feature.
- Explain each completed change concisely: what changed, why it is needed, and how the main variables or files connect.
- Preserve all existing user-written comments. Do not delete or rewrite them unless the user explicitly asks.
- Use clear, descriptive names for variables, methods, routes, models, migrations, tables, Blade files, and CSS classes.
- Avoid vague names such as `$data`, `test`, or `temp`.

## Laravel Structure

- Keep `routes/web.php` for route definitions, middleware, route names, and controller mappings only.
- Put `return view(...)`, queries, validation, and request handling in controllers.
- Use standard Laravel folders:
  - Controllers: `app/Http/Controllers`
  - Models: `app/Models`
  - Middleware: `app/Http/Middleware`
  - Migrations: `database/migrations` (ensure to only use normal up and down functions)
  - Seeders: `database/seeders`
  - Views: `resources/views`
  - Public CSS: `public/css`
- Use Blade layouts with `@extends`, `@section`, and `@yield` for page structure.
- Use `@include` only for meaningful repeated Blade UI or behavior. Do not create partials for a few lines used once.
- Keep Laravel Breeze authentication, its existing routes, and existing `<x-component>` behavior working unless there is a clear reason to change it.

## Code Style

- Write normal, beginner-friendly PHP, Blade, HTML, CSS, and JavaScript.
- Prefer readable `if`, `else`, `foreach`, arrays, normal Eloquent queries, and explicit controller methods.
- Do not use ternary operators in project code.
- Do not add `@php` blocks to RescueBite Blade views.
- Use standard model properties such as `protected $fillable`, `protected $hidden`, and `protected $casts`; do not use PHP attribute syntax such as `#[Fillable(...)]`.
- Use conventional Laravel relation methods with clear names, for example `vendorOutlet()`, `foodListings()`, and `reservations()`.
- Use a `Service` class when repeated business logic or a multi-step workflow appears in more than one controller or action.
- Use `Helpers.php` only for small reusable non-business utilities such as formatting. Do not create a helper or service only to move a few lines of code.
- Do not add unnecessary files, abstractions, packages, or advanced patterns.
- Implement changes step by step (according to its relevent functions and files), do not do all in one prompt
- After implementation, ensure to provide brief summary of the changes you've made

## Learning-Friendly Coding Style

- Write code as if the project owner is learning Laravel while reading every changed file.
- Before editing, briefly state which files will change and the purpose of the change.
- Make one feature or closely related function work at a time. Do not combine unrelated improvements in one change.
- Prefer clear multi-line code over clever short code. Use meaningful intermediate variables when they make the logic easier to follow.
- Explain controller logic by following the real path: route in `web.php` -> controller method -> model or service -> Blade view.
- Add a short, plain-English comment above a controller method when it would help explain what the method does and which page or route calls it.
- Keep comments accurate, but never delete or rewrite user-written comments without permission.
- Use simple validation rules, `if` statements, `foreach` loops, normal Eloquent queries, and direct Blade conditions that a beginner can trace.
- Avoid compact, advanced, or unfamiliar syntax when an ordinary Laravel approach is clearer.
- Reuse code only when there is meaningful repetition: use a clearly named Service for repeated business rules and `@include` for repeated Blade sections. Do not create files only to hold a few lines.
- When building a UI action such as pagination, filtering, editing, or deleting, connect it to real backend logic instead of creating a frontend-only demonstration.
- For test data, prefer a named Laravel seeder over large pasted Tinker commands. Keep test seeders clearly labelled, repeatable, and limited to test records.
- After each change, explain what changed, why it is needed, and how the key variables, route, controller, and view connect. Mention checks that were run and any check that could not be run.
- Teach in small, connected steps using exact code locations and concrete example values; distinguish project variables from library methods and explain the non-obvious parts.
- Clearly distinguish the pickup deadline (`expiry_time`) from food expiry (`food_expiry_at`), and reservations from completed collection.
- Keep test implementation details in the background unless requested; do not make test-only steps the focus of the user's learning. Give specific, manageable user actions when needed.

## Database And Backend

- Implement backend and database logic when a UI feature needs real functionality; do not leave misleading frontend-only behavior such as fake pagination or fake search.
- Use singular model names and plural, lowercase snake_case table names, for example `FoodListing` and `food_listings`.
- Use migrations with `up()` to create or change schema and `down()` to reverse the exact change.
- Never edit a migration that has already run in the local database. Create a new migration for later schema changes.
- Use seeders for repeatable test users and test data.
- Validate every form request in the controller before saving data.
- Protect role-specific routes with `auth`, `verified`, and the appropriate role middleware.
- Verify a vendor owns a food listing before allowing that vendor to update or delete it.
- Never run `php artisan migrate:fresh`, `php artisan db:wipe`, or another database-reset command. Preserve all existing database values unless the user explicitly requests a specific destructive operation.

## RescueBite Business Rules

- Roles are `consumer`, `vendor`, and `admin`.
- Public registration creates consumer accounts only. Vendor access is granted by an admin after approving the vendor and assigning one vendor outlet.
- The system is open to the public. UNITEN is a nearby/community UI focus only; do not add UNITEN-specific backend columns, variables, priorities, or access rules unless the user explicitly requests them.
- Current design: one vendor user account manages one `vendor_outlet`.
- Revisit the data structure only if the user later requests multiple staff accounts for one outlet.
- Food listings belong to a vendor outlet; reservations belong to one consumer and one food listing.
- Uploaded food images are stored as local public-storage paths in `image_path`, not external image URLs.
- QR-based pickup-code scanning is a future improvement. Manual verification remains the current fallback until the consumer reservation flow is complete.

## Verification

- After relevant changes, run focused checks such as PHP syntax checks, `php artisan view:cache`, route checks, migration status, and `git diff --check`.
- Do not run destructive database commands such as `migrate:fresh` unless the user explicitly requests them.

## Progress Handoff

- Read `PROGRESS.md` before starting work so the current system state, known risks, and remaining tasks are understood.
- Before editing, inspect the real files relevant to the requested feature and briefly summarize the existing route -> controller -> model/service -> Blade flow. `PROGRESS.md` is a handoff map, not a replacement for checking the current code.
- After completing and verifying a feature, update `PROGRESS.md` with the completed work, affected flow or files, database changes, and any newly found follow-up work.
- Keep `PROGRESS.md` concise and factual. Record important system decisions, feature status, risks, and to-do work; do not add ordinary variable renames, small CSS changes, or detailed code copies.
- Do not mark work as complete when its checks failed or when the implementation is only a UI placeholder.
