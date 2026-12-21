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
- Admin, vendor, and consumer pagination shows nearby page numbers plus first and last pages, with gaps indicated by an ellipsis.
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
- `DatabaseSeeder` supplies base accounts. Do not rerun `AdminReportTestDataSeeder` on demo/ML data without review: it can decrement existing listing quantities.

## Current Priorities

### Priority 2: FYP Differentiators

- Unsold-risk ML prototype implemented; reliable model validation remains open: snapshot -> recorded outcome -> Rubix tree -> chronological evaluation -> private model -> Admin Reports. See `MLDOC.md` for flow and commands. Admin Reports supports a labelled experimental preview using the evaluated tree; tests verify it does not replace saved models. Normal saving checks still apply. Saved trees store their evaluation counts. Older saved trees load without counts; the complete Admin training-to-prediction flow passes an isolated integration test. Predictions concern unreserved quantity at the pickup deadline, not collection or exact quantity. Admin outlet filter applies to predictions, report date filters do not; both actions preserve report filters.
- Evaluation remains poor: last check scored 11/20, equal to baseline and the matching-input ceiling. The read-only audit found no detected deadline or quantity reconciliation errors; 92 of 96 snapshots were created on one day. In the 74 older training examples, 67 had 1–5 minutes from creation to pickup deadline. Reservation statuses do not prove collection. Older-history comparisons of tree heights 2–4 and adding creation-to-deadline time showed no consistent improvement; use an independent future test and do not request another artificial batch.
- Admin can freeze one separate tree and evaluate eligible completed snapshots created after its cutoff, using the frozen baseline. On 22 Dec 2026 it scored 19/37 versus baseline 21/37; these repeatedly inspected results do not establish reliable accuracy. No automatic approval or model replacement; keep feature extraction unchanged.
- November report seeder can change listing stock and contaminate ML outcomes; discuss a safe approach before changing demo data.
- Preview text, result cards, and prediction labels were simplified; review the layout with the user.
- Future: predictive waste analytics by item, vendor, category, and day.

### Priority 3: Workflow Improvements

- Consider a vendor incoming-reservations view.

### Future Or Out Of Scope

- Multiple staff users per outlet.
- Three-warning missed-pickup system and vendor unpaid-pickup reporting.
- Admin business verification for duplicate outlet names/locations.
- Email verification for real public accounts.
- Replace sample cards and remote background images with local production assets.
