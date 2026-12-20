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
- Consumers can cancel their own reserved pickup before its deadline from Active Rescues. The transaction locks the listing and reservation, keeps a cancelled history record, and returns one portion only to an active, non-archived listing. No database migration was needed.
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

- Select and implement one feasible AI or ML waste-analysis feature using listing and reservation data.
- Unsold-risk work in progress: creation snapshots and training eligibility tracking are implemented; outcome commands record eligible snapshots after pickup deadlines. Scheduled outcome recording is configured but requires the Laravel scheduler. Rubix ML 3.3.0, guarded decision-tree training, chronological holdout evaluation, prediction, private storage, and an initial evaluation-gated model workflow service are present; `php artisan food-listings:evaluate-risk-model` displays evaluation results and test outcome counts, and `php artisan food-listings:train-risk-model` saves a model when initial checks pass. Admin predictions remain unfinished. Evaluation and predictions have only been checked with synthetic test examples; the initial checks do not establish real-world accuracy.
- `php artisan food-listings:demonstrate-risk-evaluation` evaluates generated examples in memory only. Its results do not measure performance on actual listings and it does not change report data.
- Admin Reports shows predictions for eligible active listings or a model-unavailable message with global eligible outcome counts. Model loading errors are reported and do not prevent the report page from loading. The outlet filter applies; historical date filters do not. An isolated integration test verifies a synthetic saved tree through the report and outlet filter; the flow still needs evaluation with sufficient real training data.
- When unsold-risk work is complete, document the user's step-by-step teaching preference in `AGENTS.md` and explain the implemented ML flow, training data, and how predictions work to the user.
- Add predictive analytics for waste by item, vendor, category, and day of week.

### Priority 3: Workflow Improvements

- Consider a vendor incoming-reservations view.

### Future Or Out Of Scope

- Multiple staff users per outlet.
- Three-warning missed-pickup system and vendor unpaid-pickup reporting.
- Admin business verification for duplicate outlet names/locations.
- Email verification for real public accounts.
- Replace sample cards and remote background images with local production assets.
