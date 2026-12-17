# RescueBite Progress

Last updated: 18 December 2026

## How To Use This File

- Read this file and `AGENTS.md` before starting a new RescueBite task.
- Treat the application code, migrations, and database as the source of truth. This file is a concise handoff map.
- Before editing, inspect the files related to the requested feature and summarize the current route -> controller -> model/service -> Blade flow.
- After a verified feature change, update the relevant sections below. Include completed work, changed system flow, database changes, and follow-up tasks.
- Do not mark a feature complete if it is only a UI demonstration or if verification failed.
- Keep updates high-signal: record major feature status, business decisions, risks, and follow-up work. Do not record ordinary variable renames, small CSS changes, or copied code.
- Never use `php artisan migrate:fresh`, `php artisan db:wipe`, or another database-reset command unless the user explicitly requests it.

## Project Purpose

RescueBite is a Laravel and MySQL food-waste reduction platform. Vendors list discounted surplus food, consumers reserve and collect it with a verification code, and admins manage accounts and review waste-reduction reports.

## Current System Design

- Roles: `consumer`, `vendor`, and `admin`.
- Public registration creates consumer accounts only.
- An admin grants vendor access and creates one `vendor_outlet` for one vendor user.
- A food listing belongs to one vendor outlet.
- A reservation belongs to one consumer and one food listing.
- Food images are uploaded to local public storage and saved in `food_listings.image_path`.
- UNITEN is a nearby-community focus in the UI only. It has no special backend access rule.

## Main Data Tables

| Table | Purpose |
| --- | --- |
| `users` | Breeze user accounts, role, and blocked status. |
| `vendor_outlets` | One outlet managed by one vendor user, including outlet name, location, opening time, and closing time. |
| `food_listings` | Vendor surplus food, prices, quantity, pickup window, food expiry, image, and status. |
| `reservations` | Consumer reservation, verification code, reservation status, and claimed time. |

## Implemented Features

### Guest And Authentication

- Guest home page, login, registration, and Laravel Breeze authentication are in place.
- Role middleware separates consumer, vendor, and admin routes.

### Consumer

- Browse active food listings with outlet, category, and Eat Today filters.
- Consumer dashboard uses real Eloquent pagination with 16 listings per page.
- Outlet filter shows a limited number of buttons and places further outlets in a More Outlets menu.
- Reservation confirmation page creates a reservation with a unique verification code.
- My Rescues separates active rescues, rescue history, and recently expired reservations.
- Pickup windows show full date and time so consumers can distinguish today from future pickup dates.

### Vendor

- Vendor dashboard shows inventory, reservations, claimed count, and paginated food listings.
- Vendors can create, edit, delete, and preview local images for their own listings.
- Vendors can submit up to 10 surplus listings at once through Add More.
- Each submitted listing is validated independently for prices, pickup window, food expiry, image type, and outlet operating hours.
- Vendor ownership is enforced by the authenticated user's `vendorOutlet` relationship and the listing's `vendor_outlet_id`.
- Vendors can claim a reservation using its manual verification code.

### Admin

- Admin dashboard provides platform summary data.
- Admin Users page can grant and revoke vendor access, update outlet opening and closing hours, and block or unblock accounts.
- Admin Reports page supports report viewing, printing, CSV export, and test report data through `AdminReportTestDataSeeder`.

### Background Expiry

- `FoodListingExpiryService` and `food-listings:expire` expire active listings whose pickup deadline has passed.
- The command is scheduled in `routes/console.php`; local or production scheduling must be running for automatic expiry.
- Archived listings and their unclaimed reservations are also processed by the expiry command.

### Phase 1 Reliability

- Users and food listings use soft deletion to preserve reservation relationships and listing images. Deleting a vendor account also archives its listings; the outlet remains for history and reports. The `2026_12_18_000001` migration adds `deleted_at` to both tables.
- Vendors cannot delete a listing with an unclaimed reservation before its pickup deadline. Deletion and reservation creation lock the listing to prevent conflicting operations. After the deadline, deletion is allowed even if the expiry scheduler has not updated the reservation status.
- Vendor account deletion also checks for unclaimed reservations before their pickup deadline, including reservations on archived listings; the vendor stays signed in when deletion is blocked.
- Reservation creation locks the listing in a transaction, checks availability again, and decrements stock with the reservation. Zero-quantity listings are excluded from browsing and reservation.
- Pickup-code claims require a deadline later than the claim time. Expired reservation reports use the listing pickup deadline, including archived listings.
- Focused feature tests cover history, final stock, late claims, expiry and report dates. They pass with the SQLite extension enabled for the test process. The standalone `tests/Manual/mysql_reservation_concurrency.php` check passed against a separate MySQL database: two overlapping attempts produced one reservation and zero remaining quantity. The created database `rescuebite_concurrency_c9e8f3fafdc9b13b` was retained.
- For the FYP demo, run `php artisan schedule:work`. `php artisan schedule:list` shows the every-minute expiry schedule; `php artisan food-listings:expire` runs it once manually. But owner mentioned to NOT write this without informing owner first.

## Important Files And Flow

| Area | Main Flow |
| --- | --- |
| Routes | `routes/web.php` maps named routes and middleware to controllers. |
| Consumer browsing and reservations | `ConsumerController` -> `ReservationService` -> consumer Blade views. |
| Vendor listings | `VendorController` -> `FoodListingService` -> vendor Blade views. |
| Listing expiry | `ExpireFoodListings` command -> `FoodListingExpiryService`. |
| Admin reports | `AdminReportController` -> admin report Blade views and CSV/print actions. |
| Admin summary | `AdminController` -> `AdminSummaryService` -> admin dashboard. |

## Database Migrations Already Created

- User role and blocked status.
- Vendor outlets.
- Food listings.
- Reservations.
- Local listing image path.
- Pickup start time.
- Outlet opening and closing times.
- Optional food expiry date and time.

Create a new migration for future schema changes. Do not edit an already-run migration.

## Test Data

- `DatabaseSeeder` contains convenient base accounts.
- `AdminReportTestDataSeeder` creates repeatable report-focused data without resetting the database.
- Run report test data with:

```powershell
php artisan db:seed --class=AdminReportTestDataSeeder
```

## Known Risks And Decisions

- Vendor outlet authentication already uses the logged-in account and outlet ID, not outlet name or location. Duplicate visible restaurant names are possible and may need an admin business-verification decision later.
- Manual verification code entry is the current pickup method. QR pickup verification is a planned FYP enhancement after the core reliability work is complete.
- The `verified` middleware is used on role routes while `MustVerifyEmail` is currently commented out in `User.php`. Email-verification configuration is deferred because the current FYP uses self-registered and test accounts.
- The expiry scheduler requires `php artisan schedule:work` locally or a production cron/scheduler.
- Before deployment, set `APP_DEBUG=false`.

## FYP Priority Roadmap

### Priority 1: Core Reliability And Accurate Reports

- Core reliability implementation and focused checks, including an isolated MySQL concurrency check, are complete. The scheduler may be left stopped during the demonstration at the owner's preference; expiry statuses and reports may then be out of date.

### Priority 2: FYP Differentiators

- Design and implement QR pickup verification while keeping manual code entry as a fallback.
- Discuss and select an appropriate AI or ML waste-analysis feature after Priority 1 data is accurate.
- Implement the selected AI or ML feature using the available listing, reservation, claimed, and expired data.
- Add a warning message and double confirmation before blocking a user.
- Add simple predictive waste analytics, such as high-waste item, vendor, category, and day-of-week trends.

### Priority 3: Useful Workflow Improvements

- Design and implement consumer reservation cancellation conditions before adding Cancel Reservation.
- Add consumer food and outlet search.
- Add a useful vendor incoming-reservations view.

### Future Enhancements Or Out Of Scope

- Decide whether email verification should be enabled for real public accounts.
- Multiple staff accounts for one outlet.
- Three-warning missed-pickup system and vendor unpaid-pickup reporting.
- Admin business verification for duplicate restaurant names and locations.
- Replace guest-home sample meal cards with real active listings.
- Replace online background images with local project assets.

### Testing And Demo Polish

- Add feature tests for reservations, expiry, code verification, role access, and vendor listing ownership.
- Add concise study comments where controller flows are difficult to trace.
