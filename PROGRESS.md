# RescueBite Progress

Last updated: 20 December 2026

## Use This File

- Read this file and `AGENTS.md` before starting work. The code, migrations, and database remain the source of truth.
- Inspect the relevant route -> controller -> model/service -> Blade flow before editing.
- Update this file only after verified feature work. Keep it to decisions, feature status, risks, and next work.
- Never reset the database with `migrate:fresh`, `db:wipe`, or similar commands unless the user explicitly requests it.

## System Design

- Laravel and MySQL food-waste platform with `consumer`, `vendor`, and `admin` roles.
- Public registration creates consumer accounts. An admin grants vendor access and assigns one `vendor_outlet` to one vendor user.
- `food_listings` belong to vendor outlets; `reservations` belong to consumers and food listings.
- Food images use local public storage paths in `food_listings.image_path`.
- UNITEN is a UI/community focus only; it has no special backend access rule.

## Main Tables

| Table | Purpose |
| --- | --- |
| `users` | Breeze accounts, role, blocked status, and soft deletion. |
| `vendor_outlets` | Vendor outlet name, location, and operating hours. |
| `food_listings` | Surplus details, prices, pickup dates, image, status, and soft deletion. |
| `reservations` | Consumer reservation, verification code, status, and claimed time. |

## Completed Features

- Breeze login, consumer registration, role middleware, and guest home page.
- Consumer browsing: active listings, food/outlet search, outlet/category/Eat Today filters, 16-per-page pagination, reservation confirmation, and My Rescues active/history/recently-expired lists.
- Consumers can reserve multiple portions under one pickup code and see the quantity in My Rescues. Cancellation before the pickup deadline returns the reserved quantity to an active, non-archived listing. The reservation quantity migration defaults existing records to one; report portion totals use the quantity.
- Vendor: create up to 10 listings at once, edit/delete owned listings, local image preview, manual pickup-code verification, and latest-first Active/Reserved/Claimed/Expired dashboard lists.
- QR pickup: active consumer reservations generate a QR from the existing `verify_code`; the vendor camera scanner fills the existing manual code field before the normal server-side claim is submitted. Local QRCode.js and html5-qrcode files are used, with no database change.
- Admin: platform summary, vendor access and outlet hours, user block confirmation, reports, print/CSV export, and `AdminReportTestDataSeeder`.
- Background expiry: `food-listings:expire` uses `FoodListingExpiryService` to expire listings and unclaimed reservations after a pickup deadline.

## Core Reliability Completed

- Users and food listings use soft deletion, preserving history and reservation relationships.
- Reservation creation and listing deletion lock records to prevent conflicting stock changes.
- Listings and vendor accounts cannot be deleted while they have an unclaimed reservation before its pickup deadline.
- Reservation creation checks availability in a transaction and prevents zero stock from appearing to consumers.
- Manual claim verification checks outlet ownership, reservation status, and pickup deadline on the server.
- Reports use pickup deadlines for expired reservation dates, including archived listings.
- Focused tests require SQLite enabled in the PHP test environment. A separate manual MySQL concurrency check is at `tests/Manual/mysql_reservation_concurrency.php`.

## Important Flows

| Area | Main Flow |
| --- | --- |
| Consumer browse/reserve | `routes/web.php` -> `ConsumerController` -> `ReservationService` -> consumer Blade views |
| Vendor listings/pickup | `routes/web.php` -> `VendorController` -> `FoodListingService` -> vendor Blade views |
| QR pickup | Active consumer reservation -> QR containing `verify_code` -> vendor scanner -> existing `VendorController::verifyCode()` |
| Listing expiry | `ExpireFoodListings` command -> `FoodListingExpiryService` |
| Admin reports | `AdminReportController` -> report/CSV/print Blade views |
| User blocking | `AdminUserController` -> confirmation Blade -> `toggleUserBlock()` |

## Operational Notes

- The scheduler runs general listing and reservation expiry by default. Set `SCHEDULE_FOOD_LISTING_EXPIRY=false` locally and verify `php artisan schedule:list` before starting it to preserve past-deadline demo listing statuses; automatic expiry and its report updates will be paused.
- `routes/console.php` schedules expiry every minute when enabled; `php artisan food-listings:expire` runs it manually regardless of the schedule setting.
- Role routes use `verified` middleware, but `MustVerifyEmail` remains disabled for the current FYP test-account setup.
- Set `APP_DEBUG=false` before deployment.
- `DatabaseSeeder` supplies base accounts. Run `php artisan db:seed --class=AdminReportTestDataSeeder` for repeatable report data without resetting the database.

## Current Priorities

### Priority 2: FYP Differentiators

- Unsold-risk ML in progress: snapshot -> recorded outcome -> Rubix tree -> chronological evaluation -> private model -> Admin Reports. See `MLDOC.md` for flow and commands. Admin Reports supports a clearly labelled, unsaved experimental preview using the evaluated tree; normal saving checks still apply. Saved trees store their evaluation counts. Older saved trees load without counts; the complete Admin training-to-prediction flow passes an isolated integration test. Predictions concern unreserved quantity at the pickup deadline, not collection or exact quantity. Admin outlet filter applies to predictions, report date filters do not; both actions preserve report filters.
- Evaluation remains poor: the inspected 19-listing test has a matching-input ceiling of 11/19, equal to baseline; training reports this blocker explicitly. Item names are mostly unseen and outlet is constant in that test; an older-history comparison did not justify adding either. Use an independent future test for final performance; do not request another artificial batch.
- At completion, record the user's teaching preference in `AGENTS.md` and explain the ML data and flow. Then revisit the November report seeder with the user: it can change stock and contaminate ML outcomes; preserve demo data.
- After the ML flow is complete, improve the preview UI: concise user-friendly text, placement and alignment, and clearer prediction labels.
- Future: predictive waste analytics by item, vendor, category, and day.

### Priority 3: Workflow Improvements

- Consider a vendor incoming-reservations view.

### Future Or Out Of Scope

- Multiple staff users per outlet.
- Three-warning missed-pickup system and vendor unpaid-pickup reporting.
- Admin business verification for duplicate outlet names/locations.
- Email verification for real public accounts.
- Replace sample cards and remote background images with local production assets.
